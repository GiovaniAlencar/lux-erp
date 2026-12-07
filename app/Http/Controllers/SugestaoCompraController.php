<?php

namespace App\Http\Controllers;

use App\Models\CompraPedido;
use App\Models\CompraPedidoItem;
use App\Models\Fornecedor;
use App\Services\PedidoCompra;
use App\Services\SugestaoCompra;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Compras › Sugestão de compra: o que comprar, por marca/categoria, pelo estoque e ritmo de venda.
 * O fornecedor só é escolhido ao gerar o pedido (a mesma marca pode vir de vários).
 */
class SugestaoCompraController extends Controller
{
    private function exigeAdm(): void
    {
        $u = session('user_logged');
        if (!($u['adm'] ?? false) && empty($u['super'])) {
            abort(403, 'Somente administradores veem a sugestão de compra.');
        }
    }

    public function index(Request $request)
    {
        $this->exigeAdm();
        $empresaId = (int) $request->empresa_id;
        $cfg = SugestaoCompra::config($request->only(['prazo', 'folga_a', 'folga_b', 'folga_c']));
        $dataRef = $request->filled('data_ref') ? (string) $request->data_ref : null;
        $r = SugestaoCompra::calcular($empresaId, $cfg, $dataRef);
        $todas = collect($r['linhas']);

        // filtros
        $marcaId = (int) $request->get('marca_id', 0);
        $categoriaId = (int) $request->get('categoria_id', 0);
        $curvaF = (string) $request->get('curva', '');
        $busca = mb_strtolower(trim((string) $request->get('q', '')));
        $mostrar = (string) $request->get('mostrar', 'comprar'); // comprar | todos
        $linhas = $todas
            ->when($marcaId, fn ($c) => $c->where('marca_id', $marcaId))
            ->when($categoriaId, fn ($c) => $c->where('categoria_id', $categoriaId))
            ->when(in_array($curvaF, ['A', 'B', 'C'], true), fn ($c) => $c->where('curva', $curvaF))
            ->when($busca !== '', fn ($c) => $c->filter(fn ($l) => str_contains(mb_strtolower($l['nome'] . ' ' . $l['marca']), $busca)))
            ->when($mostrar === 'avise', fn ($c) => $c->filter(fn ($l) => $l['avise'] > 0))
            ->when($mostrar === 'zerados', fn ($c) => $c->filter(fn ($l) => $l['zerado_longo']))
            // zerados há tempo ficam no filtro próprio (alguns saíram de linha), a não ser que tenha gente no avise-me
            ->when($mostrar === 'comprar', fn ($c) => $c->filter(fn ($l) => $l['avise'] > 0 || (!$l['zerado_longo'] && ($l['sugestao'] > 0 || $l['alerta']))))
            // prioridade: curva A acabando, depois quem tem cliente esperando no "avise-me", depois curva e dias
            ->sortBy(fn ($l) => [$l['alerta'] ? 0 : 1, -$l['avise'], ['A' => 0, 'B' => 1, 'C' => 2][$l['curva']], $l['dias_acaba'] ?? 99999])
            ->values();

        $alertasA = $todas->where('curva', 'A')->where('alerta', true)->count();
        $aviseTotal = $todas->where('avise', '>', 0);
        $zeradosLongo = $todas->where('zerado_longo', true)->count();
        $fornecedoresUlt = SugestaoCompra::ultimosFornecedores($empresaId, $linhas->pluck('id')->all());
        $marcas = $todas->where('marca_id', '>', 0)->unique('marca_id')->sortBy('marca')->pluck('marca', 'marca_id');
        $categorias = $todas->where('categoria_id', '>', 0)->unique('categoria_id')->sortBy('categoria')->pluck('categoria', 'categoria_id');
        $fornecedores = Fornecedor::where('empresa_id', $empresaId)->orderBy('razao_social')->get(['id', 'razao_social']);

        return view('compras.sugestao', [
            'linhas' => $linhas, 'r' => $r, 'cfg' => $cfg, 'alertasA' => $alertasA,
            'zeradosLongo' => $zeradosLongo,
            'aviseProdutos' => $aviseTotal->count(), 'aviseClientes' => $aviseTotal->sum('avise'),
            'fornecedoresUlt' => $fornecedoresUlt, 'marcas' => $marcas, 'categorias' => $categorias,
            'fornecedores' => $fornecedores, 'pedidosAtivo' => PedidoCompra::ativo(),
            'f' => ['marca_id' => $marcaId, 'categoria_id' => $categoriaId, 'curva' => $curvaF, 'q' => $request->get('q', ''), 'mostrar' => $mostrar],
        ]);
    }

    /** Cria um rascunho de pedido de compra com os itens marcados e abre para revisar. */
    public function gerarPedido(Request $request)
    {
        $this->exigeAdm();
        if (!PedidoCompra::ativo()) {
            return back()->with('flash_erro', 'Rode o SQL 33 (pedidos de compra) para gerar pedidos.');
        }
        $request->validate([
            'fornecedor_id' => 'nullable|integer',
            'fornecedor_nome' => 'nullable|string|max:150',
            'moeda' => 'required|in:BRL,USD',
            'itens' => 'required|array|min:1',
            'itens.*.produto_id' => 'required|integer',
            'itens.*.qtd' => 'nullable|numeric|min:0',
            'itens.*.marcado' => 'nullable',
        ], ['itens.required' => 'Marque pelo menos um produto.']);
        $empresaId = (int) $request->empresa_id;
        $fornId = (int) $request->fornecedor_id ?: null;
        if ($fornId && !Fornecedor::where('empresa_id', $empresaId)->whereKey($fornId)->exists()) {
            $fornId = null;
        }
        $itens = collect($request->itens)->filter(fn ($i) => !empty($i['marcado']) && (float) ($i['qtd'] ?? 0) > 0)
            ->map(fn ($i) => ['produto_id' => (int) $i['produto_id'], 'qtd' => (float) $i['qtd']])->values();
        if ($itens->isEmpty()) {
            return back()->with('flash_erro', 'Marque pelo menos um produto com quantidade.');
        }
        // preço inicial: último preço desse fornecedor na mesma moeda (se houver); senão 0 para preencher na cotação
        $ultimos = SugestaoCompra::ultimosFornecedores($empresaId, $itens->pluck('produto_id')->all());
        $nomeForn = $fornId ? (string) Fornecedor::find($fornId)->razao_social : trim((string) $request->fornecedor_nome);

        $p = DB::transaction(function () use ($empresaId, $fornId, $request, $itens, $ultimos, $nomeForn) {
            $p = new CompraPedido([
                'empresa_id' => $empresaId, 'usuario_id' => (int) (session('user_logged')['id'] ?? 0) ?: null, 'status' => 'rascunho',
                'fornecedor_id' => $fornId, 'fornecedor_nome' => $fornId ? null : ($nomeForn ?: null),
                'moeda' => $request->moeda, 'data_pedido' => date('Y-m-d'),
                'observacao' => 'Gerado pela sugestão de compra em ' . date('d/m/Y H:i') . '.',
            ]);
            $p->total_moeda = 0;
            $p->save();
            $total = 0;
            foreach ($itens as $i) {
                $preco = 0;
                foreach ($ultimos[$i['produto_id']] ?? [] as $u) {
                    if ($u['moeda'] === $request->moeda && $nomeForn !== '' && mb_strtolower($u['fornecedor']) === mb_strtolower($nomeForn)) {
                        $preco = $u['preco'];
                        break;
                    }
                }
                CompraPedidoItem::create(['pedido_id' => $p->id, 'produto_id' => $i['produto_id'], 'quantidade' => $i['qtd'], 'preco_moeda' => $preco]);
                $total += $i['qtd'] * $preco;
            }
            $p->total_moeda = round($total * $p->fatorAgente(), 2);
            $p->save();
            return $p;
        });

        return redirect()->route('compra-pedidos.edit', $p->id)
            ->with('flash_sucesso', 'Rascunho criado com ' . $itens->count() . ' produto(s). Confira quantidades e preços (os sem preço ficaram R$ 0) e salve.');
    }
}
