<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Financeiro › Vendas × entradas: cada venda do período contra o que entrou nas contas com o número dela.
 *
 * Recebido de uma venda =
 *   entradas do extrato ligadas à venda (fin_movimentos.venda_id: comprovante anexado ou "vincular venda")
 * + comprovantes da venda que não têm entrada no extrato (dinheiro sem conta, saldo do cliente, antigos, estornados)
 * + entradas soltas do extrato que citam o número da venda na descrição (prováveis, falta vincular)
 *
 * Também lista as entradas do período sem venda (dinheiro "solto"), com atalho para vincular.
 * Só leitura (o vincular usa a rota que já existe no extrato). Só administrador.
 */
class ConciliacaoVendasController extends Controller
{
    private function exigeAdm(): void
    {
        $u = session('user_logged');
        if (!($u['adm'] ?? false) && empty($u['super'])) {
            abort(403, 'Somente administradores veem a conciliação.');
        }
        if (!Schema::hasTable('fin_movimentos') || !Schema::hasColumn('fin_movimentos', 'venda_id')) {
            abort(redirect('/')->with('flash_erro', 'Rode os SQL 26 e 28 (financeiro) para usar esta tela.'));
        }
    }

    public function index(Request $request)
    {
        $this->exigeAdm();
        $empresaId = (int) $request->empresa_id;

        // período: ?mes=2026-11 (padrão: mês passado) ou ?inicio=&fim=
        $mes = (string) $request->get('mes', now()->subMonthNoOverflow()->format('Y-m'));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes)) {
            $mes = now()->format('Y-m');
        }
        $ini = Carbon::createFromFormat('Y-m-d', $mes . '-01')->startOfDay();
        $fim = $ini->copy()->endOfMonth();
        if ($request->filled('inicio') && $request->filled('fim')) {
            try {
                $ini = Carbon::parse($request->inicio)->startOfDay();
                $fim = Carbon::parse($request->fim)->endOfDay();
            } catch (\Throwable $e) {
            }
        }
        $iniS = $ini->format('Y-m-d');
        $fimS = $fim->format('Y-m-d');
        $todas = $request->get('todas') === '1';

        // ---------- vendas do período (mesmo critério do fechamento) ----------
        $dataVenda = 'COALESCE(v.data_registro, v.created_at)';
        $frete = Schema::hasColumn('vendas', 'frete') ? ' + COALESCE(v.frete, 0)' : '';
        $vendas = DB::table('vendas as v')->leftJoin('clientes as c', 'c.id', '=', 'v.cliente_id')
            ->where('v.empresa_id', $empresaId)
            ->whereRaw("$dataVenda BETWEEN ? AND ?", [$iniS . ' 00:00:00', $fimS . ' 23:59:59'])
            ->where(fn ($q) => $q->whereNull('v.estado_emissao')->orWhere('v.estado_emissao', '!=', 'cancelado'))
            ->when(Schema::hasColumn('vendas', 'status_pedido'), fn ($q) => $q->where(fn ($w) => $w->whereNull('v.status_pedido')->orWhere('v.status_pedido', '!=', 'cancelada')))
            ->selectRaw("v.id, $dataVenda as data, v.forma_pagamento, v.status_pagamento,
                COALESCE(NULLIF(c.nome_fantasia, ''), c.razao_social) as cliente,
                ROUND(v.valor_total - COALESCE(v.desconto, 0) + COALESCE(v.acrescimo, 0)$frete, 2) as total")
            ->orderBy('v.id')->get();
        $ids = $vendas->pluck('id')->map(fn ($i) => (int) $i)->all();
        $idsSet = array_flip($ids);

        // ---------- entradas do extrato ligadas às vendas (qualquer data) ----------
        $extrato = [];
        $depois = [];
        $ultima = [];
        foreach (array_chunk($ids, 1000) as $lote) {
            foreach (DB::table('fin_movimentos')->where('empresa_id', $empresaId)->where('tipo', 'entrada')->whereIn('venda_id', $lote)
                ->get(['venda_id', 'valor', 'data']) as $m) {
                $vid = (int) $m->venda_id;
                $extrato[$vid] = ($extrato[$vid] ?? 0) + (float) $m->valor;
                if ($m->data > $fimS) {
                    $depois[$vid] = ($depois[$vid] ?? 0) + (float) $m->valor;
                }
                $ultima[$vid] = max($ultima[$vid] ?? '', (string) $m->data);
            }
        }

        // ---------- comprovantes sem entrada no extrato ----------
        $fora = [];
        $foraObs = [];
        if (Schema::hasTable('venda_comprovantes')) {
            $temMov = Schema::hasColumn('venda_comprovantes', 'fin_movimento_id');
            foreach (array_chunk($ids, 1000) as $lote) {
                foreach (DB::table('venda_comprovantes')->where('empresa_id', $empresaId)->whereIn('venda_id', $lote)
                    ->when($temMov, fn ($q) => $q->whereNull('fin_movimento_id'))
                    ->get(['venda_id', 'valor', 'conta', 'nome_original', 'observacao']) as $c) {
                    $vid = (int) $c->venda_id;
                    $fora[$vid] = ($fora[$vid] ?? 0) + (float) $c->valor;
                    $foraObs[$vid][] = trim(($c->nome_original ?: $c->conta ?: 'comprovante') . ($c->observacao ? ' · ' . $c->observacao : ''));
                }
            }
        }

        // ---------- entradas sem venda: do início do período até hoje ----------
        $soltasTodas = DB::table('fin_movimentos as m')->leftJoin('fin_contas as k', 'k.id', '=', 'm.conta_id')
            ->where('m.empresa_id', $empresaId)->where('m.tipo', 'entrada')->whereNull('m.venda_id')
            ->where('m.origem', '!=', 'transferencia')->whereNull('m.conta_receber_id')
            ->where('m.data', '>=', $iniS)
            ->orderBy('m.data')->orderBy('m.id')
            ->get(['m.id', 'm.data', 'm.valor', 'm.descricao', 'm.origem', 'k.nome as conta']);
        // número de pedido citado na descrição ("#11002", "pedido 11002", "11002")
        $pelaDescricao = [];
        $sugestao = [];
        foreach ($soltasTodas as $m) {
            if (preg_match_all('/(?<![\d.,])#?(\d{3,7})(?![\d.,])/', (string) $m->descricao, $mm)) {
                foreach ($mm[1] as $n) {
                    $n = (int) $n;
                    if (isset($idsSet[$n])) {
                        $sugestao[$m->id] = $n;
                        $pelaDescricao[$n] = ($pelaDescricao[$n] ?? 0) + (float) $m->valor;
                        break;
                    }
                }
            }
        }
        $soltas = $soltasTodas->filter(fn ($m) => $m->data <= $fimS)->values();

        // ---------- monta a conferência ----------
        $linhas = [];
        $t = ['vendido' => 0, 'extrato' => 0, 'fora' => 0, 'descricao' => 0, 'falta' => 0, 'mais' => 0, 'depois' => 0,
            'ok' => 0, 'parcial' => 0, 'sem' => 0, 'a_mais' => 0, 'provavel' => 0];
        foreach ($vendas as $v) {
            $id = (int) $v->id;
            $total = (float) $v->total;
            $ext = round($extrato[$id] ?? 0, 2);
            $fo = round($fora[$id] ?? 0, 2);
            $de = round($pelaDescricao[$id] ?? 0, 2);
            $rec = round($ext + $fo + $de, 2);
            $dif = round($total - $rec, 2);
            if (abs($dif) <= 0.01) {
                $sit = $de > 0 ? 'provavel' : 'ok';
            } elseif ($dif < 0) {
                $sit = 'a_mais';
            } else {
                $sit = $rec > 0 ? 'parcial' : 'sem';
            }
            $t['vendido'] += $total;
            $t['extrato'] += $ext;
            $t['fora'] += $fo;
            $t['descricao'] += $de;
            $t['depois'] += $depois[$id] ?? 0;
            $t[$sit]++;
            if ($dif > 0.01) {
                $t['falta'] += $dif;
            } elseif ($dif < -0.01) {
                $t['mais'] += -$dif;
            }
            if (!$todas && $sit === 'ok') {
                continue;
            }
            $linhas[] = [
                'id' => $id, 'data' => Carbon::parse($v->data)->format('d/m'), 'cliente' => (string) $v->cliente,
                'forma' => (string) $v->forma_pagamento, 'status_pagamento' => (string) $v->status_pagamento,
                'total' => $total, 'extrato' => $ext, 'fora' => $fo, 'fora_obs' => implode('; ', $foraObs[$id] ?? []),
                'descricao' => $de, 'dif' => $dif, 'situacao' => $sit,
                'depois' => round($depois[$id] ?? 0, 2), 'ultima' => isset($ultima[$id]) ? Carbon::parse($ultima[$id])->format('d/m') : null,
            ];
        }
        foreach (['vendido', 'extrato', 'fora', 'descricao', 'falta', 'mais', 'depois'] as $k) {
            $t[$k] = round($t[$k], 2);
        }
        $t['vendas'] = count($ids);
        $t['soltas'] = round((float) $soltas->sum('valor'), 2);

        return view('financeiro.conciliacao_vendas', [
            'mes' => $mes, 'ini' => $ini, 'fim' => $fim, 'todas' => $todas,
            'linhas' => $linhas, 't' => $t, 'soltas' => $soltas, 'sugestao' => $sugestao,
        ]);
    }
}
