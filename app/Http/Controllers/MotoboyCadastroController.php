<?php

namespace App\Http\Controllers;

use App\Models\FinConta;
use App\Models\Entregador;
use App\Models\EntregadorAcerto;
use App\Models\RotaEntrega;
use App\Models\RotaEntregaItem;
use App\Services\AcertoMotoboy;
use App\Services\Financeiro;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Vendas › Motoboys: cadastro e acertos do frete (repasse semanal ou no dia + extras). SQL 39. */
class MotoboyCadastroController extends Controller
{
    private function exigir(): void
    {
        if (!AcertoMotoboy::ativo()) {
            abort(redirect('/')->with('flash_erro', 'Rode o SQL 39 (motoboys e acertos) para usar esta tela.'));
        }
    }

    private function exigeAdm(): void
    {
        $u = session('user_logged');
        if (!($u['adm'] ?? false) && empty($u['super'])) {
            abort(403, 'Somente administradores pagam o acerto do motoboy.');
        }
    }

    public function index(Request $request)
    {
        $this->exigir();
        $emp = (int) $request->empresa_id;
        $motoboys = Entregador::where('empresa_id', $emp)->orderByDesc('ativo')->orderBy('nome')->get();
        // pagos direto em Contas a pagar também fecham o acerto
        EntregadorAcerto::where('empresa_id', $emp)->where('status', 'aberto')->get()->each(fn ($a) => AcertoMotoboy::verificarPago($a));
        $abertos = EntregadorAcerto::with('motoboy')->where('empresa_id', $emp)->where('status', 'aberto')->orderBy('vencimento')->get();
        $rotasLivres = AcertoMotoboy::rotasLivres($emp);
        $pagos = EntregadorAcerto::with('motoboy')->where('empresa_id', $emp)->where('status', 'pago')->orderByDesc('pago_em')->limit(30)->get();
        $saldos = $motoboys->mapWithKeys(fn ($mb) => [$mb->id => AcertoMotoboy::saldo($emp, (int) $mb->id)]);
        $restantes = $abertos->mapWithKeys(fn ($a) => [$a->id => AcertoMotoboy::restante($a)]);
        return view('entregadores.index', compact('motoboys', 'abertos', 'pagos', 'rotasLivres', 'saldos', 'restantes'));
    }

    public function salvar(Request $request)
    {
        $this->exigir();
        $request->validate([
            'id' => 'nullable|integer',
            'nome' => 'required|string|max:120',
            'telefone' => 'nullable|string|max:30',
            'acerto' => 'required|in:semanal,diario',
        ]);
        $m = $request->id ? Entregador::where('empresa_id', $request->empresa_id)->findOrFail((int) $request->id) : new Entregador(['empresa_id' => $request->empresa_id]);
        $m->fill(['nome' => trim($request->nome), 'telefone' => $request->telefone, 'acerto' => $request->acerto, 'ativo' => $request->has('ativo') ? $request->boolean('ativo') : true]);
        $m->save();
        return back()->with('flash_sucesso', 'Motoboy salvo.');
    }

    /** Novo acerto à mão: motoboy, rotas e vencimento. */
    public function novo(Request $request)
    {
        $this->exigir();
        $request->validate(['entregador_id' => 'required|integer', 'vencimento' => 'required|date', 'rotas' => 'required|array|min:1'],
            ['rotas.required' => 'Marque as rotas que entram neste acerto.']);
        $mb = Entregador::where('empresa_id', $request->empresa_id)->findOrFail((int) $request->entregador_id);
        try {
            $a = AcertoMotoboy::criarManual((int) $request->empresa_id, $mb, array_map('intval', (array) $request->rotas), $request->vencimento);
        } catch (\InvalidArgumentException $e) {
            return back()->with('flash_erro', $e->getMessage());
        }
        return redirect()->route('entregadores.acerto', $a->id)->with('flash_sucesso', 'Acerto criado: R$ ' . __moeda($a->total()) . ' para ' . $mb->nome . '.');
    }

    public function excluir(Request $request, $id)
    {
        $this->exigir();
        $a = EntregadorAcerto::where('empresa_id', $request->empresa_id)->findOrFail((int) $id);
        try {
            AcertoMotoboy::excluir($a);
        } catch (\InvalidArgumentException $e) {
            return back()->with('flash_erro', $e->getMessage());
        }
        return redirect()->route('entregadores.index')->with('flash_sucesso', 'Acerto excluído. As contas a pagar dele foram apagadas e as rotas ficaram livres.');
    }

    public function adicionarRota(Request $request, $id)
    {
        $this->exigir();
        $a = EntregadorAcerto::where('empresa_id', $request->empresa_id)->findOrFail((int) $id);
        $r = RotaEntrega::where('empresa_id', $request->empresa_id)->findOrFail((int) $request->rota_id);
        try {
            AcertoMotoboy::adicionarRota($a, $r);
        } catch (\InvalidArgumentException $e) {
            return back()->with('flash_erro', $e->getMessage());
        }
        return back()->with('flash_sucesso', 'Rota #' . $r->id . ' adicionada ao acerto.');
    }

    public function removerRota(Request $request, $id, $rotaId)
    {
        $this->exigir();
        $a = EntregadorAcerto::where('empresa_id', $request->empresa_id)->findOrFail((int) $id);
        $r = RotaEntrega::where('empresa_id', $request->empresa_id)->findOrFail((int) $rotaId);
        try {
            $a = AcertoMotoboy::removerRota($a, $r);
        } catch (\InvalidArgumentException $e) {
            return back()->with('flash_erro', $e->getMessage());
        }
        return $a->exists
            ? back()->with('flash_sucesso', 'Rota #' . $r->id . ' tirada do acerto.')
            : redirect()->route('entregadores.index')->with('flash_sucesso', 'Rota tirada; o acerto ficou vazio e foi removido.');
    }

    public function acerto(Request $request, $id)
    {
        $this->exigir();
        $a = EntregadorAcerto::with(['motoboy', 'rotas.itens'])->where('empresa_id', $request->empresa_id)->findOrFail((int) $id);
        if ($a->status === 'aberto') {
            $a = AcertoMotoboy::recalcular($a);
            if (!$a->exists) {
                return redirect()->route('entregadores.index')->with('flash_erro', 'Este acerto ficou vazio e foi removido.');
            }
            $a->load(['motoboy', 'rotas.itens']);
        }
        $contas = FinConta::daEmpresa($request->empresa_id);
        $titulos = \App\Models\ContaPagar::whereIn('id', array_filter([$a->conta_fretes_id, $a->conta_extras_id]))->get()->keyBy('id');
        $rotasLivres = $a->status === 'aberto' ? AcertoMotoboy::rotasLivres((int) $request->empresa_id) : collect();
        $partes = AcertoMotoboy::pagamentosAtivo();
        $pagamentos = $partes ? DB::table('entregador_acerto_pagamentos as p')->leftJoin('fin_contas as c', 'c.id', '=', 'p.fin_conta_id')
            ->leftJoin('produtos as pr', 'pr.id', '=', 'p.produto_id')
            ->where('p.acerto_id', $a->id)->orderBy('p.id')->get(['p.*', 'c.nome as conta_nome', 'pr.nome as produto_nome']) : collect();
        $saldoMotoboy = AcertoMotoboy::saldo((int) $request->empresa_id, (int) $a->entregador_id);
        $restante = $a->status === 'aberto' ? AcertoMotoboy::restante($a) : 0.0;
        $produtos = ($partes && $a->status === 'aberto') ? DB::table('produtos')->where('empresa_id', $request->empresa_id)
            ->when(\Illuminate\Support\Facades\Schema::hasColumn('produtos', 'inativo'), fn ($q) => $q->where(fn ($w) => $w->whereNull('inativo')->orWhere('inativo', 0)))
            ->orderBy('nome')->get(['id', 'nome', 'valor_venda']) : collect();
        return view('entregadores.acerto', compact('a', 'contas', 'titulos', 'rotasLivres', 'partes', 'pagamentos', 'saldoMotoboy', 'restante', 'produtos'));
    }

    /** Extras do motoboy por entrega (2ª caixa, entrega que deu errado…). */
    public function extras(Request $request, $id)
    {
        $this->exigir();
        $a = EntregadorAcerto::where('empresa_id', $request->empresa_id)->findOrFail((int) $id);
        if ($a->status !== 'aberto') {
            return back()->with('flash_erro', 'Acerto já pago: não dá para mudar os extras.');
        }
        $rotaIds = RotaEntrega::where('acerto_id', $a->id)->pluck('id');
        DB::transaction(function () use ($request, $rotaIds) {
            foreach ((array) $request->input('extra', []) as $itemId => $e) {
                $item = RotaEntregaItem::whereIn('rota_entrega_id', $rotaIds)->find((int) $itemId);
                if (!$item) {
                    continue;
                }
                $v = Financeiro::valorBr($e['valor'] ?? '');
                $item->motoboy_extra = $v > 0 ? round($v, 2) : null;
                $item->motoboy_extra_motivo = $v > 0 ? (mb_substr(trim((string) ($e['motivo'] ?? '')), 0, 120) ?: null) : null;
                $item->save();
            }
        });
        AcertoMotoboy::recalcular($a);
        return back()->with('flash_sucesso', 'Extras salvos. As contas a pagar foram atualizadas.');
    }

    public function pagar(Request $request, $id)
    {
        $this->exigir();
        $this->exigeAdm();
        $a = EntregadorAcerto::where('empresa_id', $request->empresa_id)->findOrFail((int) $id);
        $emp = (int) $request->empresa_id;

        // forma antiga (uma conta, valor total) continua funcionando enquanto o SQL 42 não roda
        if (!AcertoMotoboy::pagamentosAtivo()) {
            $request->validate(['fin_conta_id' => 'required|integer', 'data' => 'required|date', 'forma' => 'nullable|string|max:30']);
            $conta = FinConta::where('empresa_id', $emp)->findOrFail((int) $request->fin_conta_id);
            try {
                $a = AcertoMotoboy::pagar($a, $conta, $request->data, $request->forma ?: null);
            } catch (\Throwable $e) {
                return back()->with('flash_erro', 'Não foi possível pagar: ' . $e->getMessage());
            }
            return back()->with('flash_sucesso', $a->status === 'pago'
                ? 'Acerto pago: R$ ' . __moeda($a->total()) . ' saiu de ' . $conta->nome . '. As rotas ficaram marcadas como pagas ao motoboy.'
                : 'Pagamento lançado.');
        }

        $request->validate(['data' => 'required|date', 'pag' => 'nullable|array', 'desc' => 'nullable|array', 'usar_saldo' => 'nullable|string']);
        $contas = [];
        foreach ((array) $request->input('pag', []) as $l) {
            $v = Financeiro::valorBr($l['valor'] ?? '');
            if ($v <= 0) {
                continue;
            }
            $conta = FinConta::where('empresa_id', $emp)->find((int) ($l['conta'] ?? 0));
            if (!$conta) {
                return back()->withInput()->with('flash_erro', 'Escolha de qual conta saiu cada pagamento.');
            }
            $contas[] = ['conta' => $conta, 'forma' => mb_substr((string) ($l['forma'] ?? ''), 0, 30) ?: null, 'valor' => $v];
        }
        $descontos = [];
        foreach ((array) $request->input('desc', []) as $l) {
            $v = Financeiro::valorBr($l['valor'] ?? '');
            if ($v <= 0) {
                continue;
            }
            $descontos[] = ['descricao' => $l['descricao'] ?? '', 'valor' => $v,
                'produto_id' => (int) ($l['produto_id'] ?? 0) ?: null, 'quantidade' => Financeiro::valorBr($l['quantidade'] ?? '1') ?: 1];
        }
        $usarSaldo = Financeiro::valorBr($request->input('usar_saldo', ''));
        $antes = AcertoMotoboy::saldo($emp, (int) $a->entregador_id);
        try {
            $a = AcertoMotoboy::registrarPagamento($a, (string) $request->data, $usarSaldo, $descontos, $contas);
        } catch (\Throwable $e) {
            return back()->withInput()->with('flash_erro', 'Não foi possível registrar: ' . $e->getMessage());
        }
        $depois = AcertoMotoboy::saldo($emp, (int) $a->entregador_id);
        $msg = $a->status === 'pago' ? 'Acerto quitado. As rotas ficaram marcadas como pagas ao motoboy.' : 'Pagamento registrado. Falta R$ ' . __moeda(AcertoMotoboy::restante($a)) . '.';
        if ($depois > $antes + 0.004) {
            $msg .= ' Ficou R$ ' . __moeda($depois - $antes) . ' de saldo para abater no próximo acerto.';
        }
        return back()->with('flash_sucesso', $msg);
    }

    /** Finaliza o acerto sem pagamento (com o motivo): quita as contas a pagar sem saída no extrato. */
    public function finalizarSemPagamento(Request $request, $id)
    {
        $this->exigir();
        $this->exigeAdm();
        $request->validate(['data' => 'required|date', 'motivo' => 'required|string|min:3|max:255'],
            ['motivo.required' => 'Escreva o motivo de finalizar sem pagamento.']);
        $a = EntregadorAcerto::where('empresa_id', $request->empresa_id)->findOrFail((int) $id);
        try {
            $a = AcertoMotoboy::finalizarSemPagamento($a, (string) $request->data, (string) $request->motivo);
        } catch (\Throwable $e) {
            return back()->with('flash_erro', 'Não foi possível finalizar: ' . $e->getMessage());
        }
        return back()->with('flash_sucesso', 'Acerto finalizado sem pagamento. Os extras continuam na despesa e as rotas ficaram marcadas como acertadas.');
    }

    public function desfazerPagamento(Request $request, $id, $pagamentoId)
    {
        $this->exigir();
        $this->exigeAdm();
        $a = EntregadorAcerto::where('empresa_id', $request->empresa_id)->findOrFail((int) $id);
        try {
            AcertoMotoboy::desfazerPagamento($a, (int) $pagamentoId);
        } catch (\Throwable $e) {
            return back()->with('flash_erro', 'Não foi possível desfazer: ' . $e->getMessage());
        }
        return back()->with('flash_sucesso', 'Pagamento desfeito: lançamentos estornados' . ' e o acerto voltou a mostrar o que falta.');
    }
}
