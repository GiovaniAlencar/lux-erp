<?php

namespace App\Http\Controllers;

use App\Helpers\EcommerceSync;
use App\Models\Venda;
use App\Models\VendaAuditoria;
use App\Services\FotosCatalogo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Conferência no tablet: fica entre a separação e a embalagem.
 * O separador separa (pedido "Em separação"); o conferente confere item a item o físico com
 * o sistema e toca em "Conferido", que marca o pedido como "Separado".
 * Pedido com "Alteração pendente" também aparece aqui, para conferir de novo.
 * A tela não mostra preço: só produto, foto, quantidade e versão do pedido.
 */
class ConferenciaController extends Controller
{
    const STATUS_CONFERIR = ['em_separacao', 'alteracao_pendente'];

    /** Lista de pedidos esperando conferência (mais antigos primeiro). */
    public function index(Request $request)
    {
        $vendas = $this->pendentes($request)
            ->with('cliente')
            ->withCount('itens')
            ->withSum('itens', 'quantidade')
            ->orderBy('created_at')
            ->get();

        return view('conferencia.index', compact('vendas'));
    }

    /** Tela de conferência de um pedido. */
    public function show(Request $request, $id)
    {
        $venda = Venda::with(['cliente', 'itens.produto.categoria'])->findOrFail($id);
        if (!__valida_objeto($venda)) {
            abort(403);
        }
        if (!$this->conferivel($venda)) {
            session()->flash('flash_erro', 'O pedido #' . $venda->id . ' não está esperando conferência.');
            return redirect()->route('conferencia.index');
        }

        $fotos = FotosCatalogo::urls($venda->itens->pluck('produto_id')->all());
        $itens = $venda->itens->map(function ($it) use ($fotos) {
            $qtd = (float) $it->quantidade;
            return [
                'id' => (int) $it->id,
                'produto_id' => (int) $it->produto_id,
                'nome' => $it->produto ? (string) $it->produto->nome : 'Produto #' . $it->produto_id,
                'categoria' => ($it->produto && $it->produto->categoria) ? (string) $it->produto->categoria->nome : '',
                'qtd' => fmod($qtd, 1.0) == 0.0 ? (int) $qtd : $qtd,
                // foto do site; se o site não tiver, a foto cadastrada no ERP
                'foto' => $fotos[(int) $it->produto_id] ?? FotosCatalogo::fotoErp($it->produto),
            ];
        })
            // mesma ordem da ficha: por categoria e nome
            ->sortBy(fn ($i) => mb_strtolower($i['categoria'] . ' ' . $i['nome']))
            ->values();

        return view('conferencia.show', [
            'venda' => $venda,
            'itens' => $itens,
            'versao' => (int) ($venda->versao_pedido ?: 1),
            'cliente' => $this->nomeCliente($venda),
        ]);
    }

    /** Usado pela tela aberta para saber se o pedido mudou (versão ou status). */
    public function estado($id)
    {
        $venda = Venda::findOrFail($id);
        if (!__valida_objeto($venda)) {
            abort(403);
        }
        return response()->json([
            'versao' => (int) ($venda->versao_pedido ?: 1),
            'status_pedido' => $venda->status_pedido,
            'conferivel' => $this->conferivel($venda),
        ]);
    }

    /** Tudo certo: pedido vira "Separado" (pronto para embalar). */
    public function conferir(Request $request, $id)
    {
        $request->validate(['versao' => 'required|integer']);

        $resultado = DB::transaction(function () use ($request, $id) {
            $venda = Venda::with('itens')->lockForUpdate()->findOrFail($id);
            if (!__valida_objeto($venda)) {
                abort(403);
            }
            if (!$this->conferivel($venda)) {
                return [409, 'Este pedido não está mais esperando conferência (status: ' . $venda->status_pedido . ').'];
            }
            $versao = (int) ($venda->versao_pedido ?: 1);
            if ((int) $request->versao !== $versao) {
                return [409, 'O pedido foi alterado enquanto você conferia (agora é a versão ' . $versao . '). Recarregue e confira de novo.'];
            }
            $antes = $venda->status_pedido;
            $venda->status_pedido = 'separado';
            $venda->save();

            $unidades = (float) $venda->itens->sum('quantidade');
            $this->auditoria($request, $venda->id, 'conferencia_ok',
                'Conferido no tablet (versão ' . $versao . '): ' . $venda->itens->count() . ' itens, ' . rtrim(rtrim(number_format($unidades, 3, ',', ''), '0'), ',') . ' un.',
                [
                    'versao_pedido' => $versao,
                    'status_pedido_antes' => $antes,
                    'status_pedido' => 'separado',
                    'itens' => $venda->itens->map(fn ($i) => ['produto_id' => (int) $i->produto_id, 'qtd' => (float) $i->quantidade])->all(),
                ]
            );
            return [200, $venda];
        });

        [$codigo, $dado] = $resultado;
        if ($codigo !== 200) {
            return response()->json(['message' => $dado], $codigo);
        }
        EcommerceSync::syncFromVenda($dado);

        return response()->json(['ok' => true, 'message' => 'Pedido #' . $dado->id . ' conferido. Pode embalar.']);
    }

    /** Achou diferença: registra no histórico do pedido e mantém para conferir de novo. */
    public function divergencia(Request $request, $id)
    {
        $request->validate([
            'versao' => 'required|integer',
            'observacao' => 'nullable|string|max:500',
            'pendentes' => 'nullable|array|max:200',
            'pendentes.*' => 'string|max:200',
        ]);
        $venda = Venda::findOrFail($id);
        if (!__valida_objeto($venda)) {
            abort(403);
        }
        $obs = trim((string) $request->observacao);
        $pendentes = array_values((array) $request->pendentes);
        if ($obs === '' && !$pendentes) {
            return response()->json(['message' => 'Escreva o que está diferente.'], 422);
        }
        $this->auditoria($request, $venda->id, 'conferencia_divergencia',
            'Divergência na conferência (versão ' . (int) $request->versao . '): ' . ($obs !== '' ? $obs : 'itens não conferidos'),
            ['versao_pedido' => (int) $request->versao, 'nao_conferidos' => $pendentes, 'observacao' => $obs]
        );

        return response()->json(['ok' => true, 'message' => 'Divergência registrada no pedido #' . $venda->id . '. Ele continua na lista para conferir de novo.']);
    }

    // ---------------------------------------------------------------

    private function pendentes(Request $request)
    {
        return Venda::where('empresa_id', $request->empresa_id)
            ->whereIn('status_pedido', self::STATUS_CONFERIR)
            ->where(fn ($q) => $q->whereNull('estado_emissao')->orWhere('estado_emissao', '!=', 'cancelado'))
            ->where(fn ($q) => $q->whereNull('fechada_caixa')->orWhere('fechada_caixa', 0));
    }

    private function conferivel(Venda $v): bool
    {
        return in_array($v->status_pedido, self::STATUS_CONFERIR, true)
            && !$v->fechada_caixa
            && $v->estado_emissao !== 'cancelado';
    }

    private function nomeCliente(Venda $v): string
    {
        if (!$v->cliente) {
            return '';
        }
        $f = trim((string) $v->cliente->nome_fantasia);
        return $f !== '' ? $f : (string) $v->cliente->razao_social;
    }

    private function auditoria(Request $request, int $vendaId, string $acao, string $descricao, array $meta): void
    {
        VendaAuditoria::create([
            'empresa_id' => $request->empresa_id,
            'venda_id' => $vendaId,
            'usuario_id' => get_id_user(),
            'acao' => $acao,
            'descricao' => mb_substr($descricao, 0, 512),
            'meta' => $meta,
        ]);
    }
}
