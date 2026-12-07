<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sugestão de compra por produto, a partir do estoque e do ritmo de venda.
 *
 * - Ritmo = vendas ÷ dias em que o produto TINHA estoque (dia zerado não conta, senão o
 *   produto que faltou parece vender pouco). O estoque de cada dia é reconstruído de trás
 *   para frente: estoque de hoje − entradas (compras, ajustes +) + saídas (vendas, ajustes −).
 * - Dois ritmos: recente (14 dias) e normal (60 dias). Curva A usa o maior dos dois;
 *   B e C usam o normal, com selo "em pico" quando o recente passa 1,5× o normal.
 * - Curva ABC pelo faturamento dos últimos 90 dias (A = até 80%, B = até 95%, C = resto).
 * - Sugestão = ritmo × (prazo + folga da curva) − estoque − a caminho (pedidos de compra abertos).
 * - data_ref no passado simula "o que a tela mostraria naquele dia" (teste do modelo).
 */
class SugestaoCompra
{
    const JANELA = 90;
    const RECENTE = 14;
    const NORMAL = 60;
    const HISTORICO = 365; // até quanto tempo antes da janela procurar venda de produto zerado

    public static function config(array $over = []): array
    {
        $c = (array) config('lux.compras', []);
        $base = [
            'prazo' => (int) ($c['prazo'] ?? 15),
            'folga' => ['A' => (int) ($c['folga_a'] ?? 20), 'B' => (int) ($c['folga_b'] ?? 10), 'C' => (int) ($c['folga_c'] ?? 5)],
            'alerta' => ['A' => (int) ($c['alerta_a'] ?? 20), 'B' => (int) ($c['alerta_b'] ?? 15), 'C' => 0],
        ];
        foreach (['prazo'] as $k) {
            if (isset($over[$k]) && $over[$k] !== '') {
                $base[$k] = max(0, (int) $over[$k]);
            }
        }
        foreach (['A', 'B', 'C'] as $cv) {
            if (isset($over['folga_' . strtolower($cv)]) && $over['folga_' . strtolower($cv)] !== '') {
                $base['folga'][$cv] = max(0, (int) $over['folga_' . strtolower($cv)]);
            }
        }
        return $base;
    }

    /** @return array{linhas: array, ref: string, cfg: array} */
    public static function calcular(int $empresaId, array $cfg, ?string $dataRef = null): array
    {
        $hoje = Carbon::today();
        $ref = $dataRef ? Carbon::parse($dataRef)->startOfDay() : $hoje->copy();
        if ($ref->gt($hoje)) {
            $ref = $hoje->copy();
        }
        $ini = $ref->copy()->subDays(self::JANELA - 1);
        $iniS = $ini->format('Y-m-d');
        $simulando = !$ref->equalTo($hoje);

        // ---------- movimentos por produto e dia (do início da janela até hoje) ----------
        $venda = [];      // [pid][dia] = qtd
        $fat = [];        // [pid] = faturamento na janela (até ref)
        $entrada = [];    // [pid][dia] = +qtd (compras e ajustes +) / −qtd (ajustes −)
        $dataVenda = 'COALESCE(v.data_registro, v.created_at)';
        $refFim = $ref->format('Y-m-d') . ' 23:59:59';

        $somarVenda = function ($rows) use (&$venda, &$fat, $refFim) {
            foreach ($rows as $r) {
                $pid = (int) $r->produto_id;
                $venda[$pid][$r->dia] = ($venda[$pid][$r->dia] ?? 0) + (float) $r->q;
                if ($r->dia . ' 00:00:00' <= $refFim) {
                    $fat[$pid] = ($fat[$pid] ?? 0) + (float) $r->f;
                }
            }
        };
        $somarVenda(DB::table('item_vendas as i')->join('vendas as v', 'v.id', '=', 'i.venda_id')
            ->where('v.empresa_id', $empresaId)
            ->whereRaw("$dataVenda >= ?", [$iniS . ' 00:00:00'])
            ->where(fn ($q) => $q->whereNull('v.estado_emissao')->orWhere('v.estado_emissao', '!=', 'cancelado'))
            ->when(Schema::hasColumn('vendas', 'status_pedido'), fn ($q) => $q->where(fn ($w) => $w->whereNull('v.status_pedido')->orWhere('v.status_pedido', '!=', 'cancelada')))
            ->groupBy('i.produto_id', DB::raw("DATE($dataVenda)"))
            ->get([DB::raw('i.produto_id'), DB::raw("DATE($dataVenda) as dia"), DB::raw('SUM(i.quantidade) as q'), DB::raw('SUM(i.quantidade * i.valor) as f')]));
        if (Schema::hasTable('item_venda_caixas')) {
            $somarVenda(DB::table('item_venda_caixas as i')->join('venda_caixas as v', 'v.id', '=', 'i.venda_caixa_id')
                ->where('v.empresa_id', $empresaId)
                ->whereRaw("$dataVenda >= ?", [$iniS . ' 00:00:00'])
                ->where(fn ($q) => $q->whereNull('v.estado_emissao')->orWhere('v.estado_emissao', '!=', 'cancelado'))
                ->where(fn ($q) => $q->whereNull('v.rascunho')->orWhere('v.rascunho', 0))
                ->groupBy('i.produto_id', DB::raw("DATE($dataVenda)"))
                ->get([DB::raw('i.produto_id'), DB::raw("DATE($dataVenda) as dia"), DB::raw('SUM(i.quantidade) as q'), DB::raw('SUM(i.quantidade * i.valor) as f')]));
        }
        foreach (DB::table('item_compras as i')->join('compras as c', 'c.id', '=', 'i.compra_id')
            ->where('c.empresa_id', $empresaId)->where('c.created_at', '>=', $iniS . ' 00:00:00')
            ->groupBy('i.produto_id', DB::raw('DATE(c.created_at)'))
            ->get([DB::raw('i.produto_id'), DB::raw('DATE(c.created_at) as dia'), DB::raw('SUM(i.quantidade) as q')]) as $r) {
            $entrada[(int) $r->produto_id][$r->dia] = ($entrada[(int) $r->produto_id][$r->dia] ?? 0) + (float) $r->q;
        }
        if (Schema::hasColumn('alteracao_estoques', 'acao')) {
            // ajustes que não vêm de venda/compra: acerto de estoque e cadastro/edição do produto
            foreach (DB::table('alteracao_estoques')->where('empresa_id', $empresaId)
                ->whereIn('acao', ['ajuste_manual', 'grade_cadastro', 'grade_atualizacao'])
                ->where('created_at', '>=', $iniS . ' 00:00:00')
                ->get(['produto_id', 'tipo', 'quantidade', 'estoque_anterior', 'estoque_novo', DB::raw('DATE(created_at) as dia')]) as $r) {
                $q = ($r->estoque_novo !== null && $r->estoque_anterior !== null)
                    ? (float) $r->estoque_novo - (float) $r->estoque_anterior
                    : (float) $r->quantidade * ((string) $r->tipo === '1' ? 1 : -1);
                $entrada[(int) $r->produto_id][$r->dia] = ($entrada[(int) $r->produto_id][$r->dia] ?? 0) + $q;
            }
        }

        // ---------- estoque atual, a caminho, produtos ----------
        $estoque = [];
        foreach (DB::table('estoques as e')->join('produtos as p', 'p.id', '=', 'e.produto_id')
            ->where('p.empresa_id', $empresaId)->groupBy('e.produto_id')
            ->get(['e.produto_id', DB::raw('SUM(e.quantidade) as q')]) as $r) {
            $estoque[(int) $r->produto_id] = (float) $r->q;
        }
        $caminho = [];
        if (!$simulando && Schema::hasTable('compra_pedidos')) {
            foreach (DB::table('compra_pedido_itens as i')->join('compra_pedidos as p', 'p.id', '=', 'i.pedido_id')
                ->where('p.empresa_id', $empresaId)->whereIn('p.status', ['rascunho', 'pedido'])->whereNotNull('i.produto_id')
                ->groupBy('i.produto_id')
                ->get(['i.produto_id', DB::raw('SUM(GREATEST(i.quantidade - COALESCE(i.qtd_recebida, 0), 0)) as q')]) as $r) {
                $caminho[(int) $r->produto_id] = (float) $r->q;
            }
        }
        // "Avise-me" do site: clientes esperando o produto voltar (ainda não avisados)
        $avise = [];
        if (Schema::hasTable('ecommerce_avisos_reposicao')) {
            foreach (DB::table('ecommerce_avisos_reposicao as a')->join('produtos as p', 'p.id', '=', 'a.produto_id')
                ->where('p.empresa_id', $empresaId)->whereNull('a.avisado_em')
                ->groupBy('a.produto_id')
                ->get(['a.produto_id', DB::raw('COUNT(*) as n'), DB::raw('MIN(a.created_at) as desde')]) as $r) {
                $avise[(int) $r->produto_id] = ['n' => (int) $r->n, 'desde' => $r->desde];
            }
        }
        // ---------- zerados há tempo ----------
        // Sem venda e sem estoque na janela (ex.: em falta no mercado), mas que venderam nos 12 meses antes.
        // O ritmo vem dos 60 dias que terminam na última venda (≈ o último período em que tinha estoque).
        $hist = [];
        $iniHist = $ini->copy()->subDays(self::HISTORICO)->format('Y-m-d');
        $histVenda = [];
        $somarHist = function ($rows) use (&$histVenda) {
            foreach ($rows as $r) {
                $h = &$histVenda[(int) $r->produto_id][$r->dia];
                $h = ['q' => ($h['q'] ?? 0) + (float) $r->q, 'f' => ($h['f'] ?? 0) + (float) $r->f];
                unset($h);
            }
        };
        $somarHist(DB::table('item_vendas as i')->join('vendas as v', 'v.id', '=', 'i.venda_id')
            ->where('v.empresa_id', $empresaId)
            ->whereRaw("$dataVenda >= ? AND $dataVenda < ?", [$iniHist . ' 00:00:00', $iniS . ' 00:00:00'])
            ->where(fn ($q) => $q->whereNull('v.estado_emissao')->orWhere('v.estado_emissao', '!=', 'cancelado'))
            ->when(Schema::hasColumn('vendas', 'status_pedido'), fn ($q) => $q->where(fn ($w) => $w->whereNull('v.status_pedido')->orWhere('v.status_pedido', '!=', 'cancelada')))
            ->groupBy('i.produto_id', DB::raw("DATE($dataVenda)"))
            ->get([DB::raw('i.produto_id'), DB::raw("DATE($dataVenda) as dia"), DB::raw('SUM(i.quantidade) as q'), DB::raw('SUM(i.quantidade * i.valor) as f')]));
        if (Schema::hasTable('item_venda_caixas')) {
            $somarHist(DB::table('item_venda_caixas as i')->join('venda_caixas as v', 'v.id', '=', 'i.venda_caixa_id')
                ->where('v.empresa_id', $empresaId)
                ->whereRaw("$dataVenda >= ? AND $dataVenda < ?", [$iniHist . ' 00:00:00', $iniS . ' 00:00:00'])
                ->where(fn ($q) => $q->whereNull('v.estado_emissao')->orWhere('v.estado_emissao', '!=', 'cancelado'))
                ->where(fn ($q) => $q->whereNull('v.rascunho')->orWhere('v.rascunho', 0))
                ->groupBy('i.produto_id', DB::raw("DATE($dataVenda)"))
                ->get([DB::raw('i.produto_id'), DB::raw("DATE($dataVenda) as dia"), DB::raw('SUM(i.quantidade) as q'), DB::raw('SUM(i.quantidade * i.valor) as f')]));
        }
        foreach ($histVenda as $pid => $porDia) {
            if (isset($venda[$pid]) || isset($entrada[$pid]) || ($estoque[$pid] ?? 0) > 0) {
                continue; // teve movimento na janela: entra no cálculo normal
            }
            krsort($porDia);
            $ultima = array_key_first($porDia);
            $corte = Carbon::parse($ultima)->subDays(self::NORMAL - 1)->format('Y-m-d');
            $q = 0;
            $f = 0;
            $primeira = $ultima;
            foreach ($porDia as $dia => $x) {
                if ($dia < $corte) {
                    break;
                }
                $q += $x['q'];
                $f += $x['f'];
                $primeira = $dia;
            }
            // dias entre a primeira e a última venda do período (mín. 14, para não inflar quem vendeu pouco)
            $span = min(self::NORMAL, max(14, Carbon::parse($primeira)->diffInDays(Carbon::parse($ultima)) + 1));
            if ($q <= 0) {
                continue;
            }
            $hist[$pid] = ['ritmo' => $q / $span, 'q' => $q, 'ultima' => $ultima, 'fat90' => $f / $span * self::JANELA];
        }

        $ids = array_unique(array_merge(array_keys($venda), array_keys(array_filter($estoque, fn ($q) => $q > 0)), array_keys($caminho), array_keys($avise), array_keys($hist)));
        if (!$ids) {
            return ['linhas' => [], 'ref' => $ref->format('Y-m-d'), 'cfg' => $cfg, 'simulando' => $simulando];
        }
        $produtos = [];
        foreach (array_chunk($ids, 1000) as $lote) {
            foreach (DB::table('produtos as p')->leftJoin('marcas as m', 'm.id', '=', 'p.marca_id')->leftJoin('categorias as c', 'c.id', '=', 'p.categoria_id')
                ->where('p.empresa_id', $empresaId)->whereIn('p.id', $lote)
                ->when(Schema::hasColumn('produtos', 'inativo'), fn ($q) => $q->where(fn ($w) => $w->whereNull('p.inativo')->orWhere('p.inativo', 0)))
                ->get(['p.id', 'p.nome', 'p.valor_compra', 'p.marca_id', 'm.nome as marca', 'p.categoria_id', 'c.nome as categoria']) as $p) {
                $produtos[(int) $p->id] = $p;
            }
        }

        // ---------- curva ABC (faturamento na janela) ----------
        $fatAtivos = array_intersect_key($fat, $produtos);
        arsort($fatAtivos);
        $totalFat = array_sum($fatAtivos);
        $curva = [];
        $acum = 0;
        foreach ($fatAtivos as $pid => $f) {
            $acum += $f;
            $curva[$pid] = $totalFat > 0 && ($acum - $f) / $totalFat < 0.80 ? 'A' : ($totalFat > 0 && ($acum - $f) / $totalFat < 0.95 ? 'B' : 'C');
        }

        // corte de faturamento das curvas, para encaixar os zerados há tempo pelo faturamento que teriam
        $corteA = $corteB = INF;
        foreach ($fatAtivos as $pid => $f) {
            if ($curva[$pid] === 'A') {
                $corteA = min($corteA, $f);
            } elseif ($curva[$pid] === 'B') {
                $corteB = min($corteB, $f);
            }
        }
        $corteB = min($corteB, $corteA);

        // ---------- por produto ----------
        $refS = $ref->format('Y-m-d');
        $dias = [];
        for ($d = $hoje->copy(); $d->gte($ini); $d->subDay()) {
            $dias[] = $d->format('Y-m-d');
        }
        $linhas = [];
        foreach ($produtos as $pid => $p) {
            // reconstrói o estoque de trás para frente; guarda o estoque no início e fim de cada dia
            $s = (float) ($estoque[$pid] ?? 0);
            $estoqueRef = null;
            $comEstoque = [];
            foreach ($dias as $dia) {
                $fim = $s;
                $v = (float) ($venda[$pid][$dia] ?? 0);
                $e = (float) ($entrada[$pid][$dia] ?? 0);
                $s = $s + $v - $e; // estoque no início do dia
                if ($dia === $refS) {
                    $estoqueRef = max(0, $fim);
                }
                if ($dia <= $refS) {
                    $comEstoque[$dia] = ($s > 0.0001 || $v > 0 || $e > 0);
                }
            }
            $ritmo = function (int $janela) use ($pid, $venda, $comEstoque, $ref) {
                $vend = 0;
                $diasCom = 0;
                for ($i = 0; $i < $janela; $i++) {
                    $dia = $ref->copy()->subDays($i)->format('Y-m-d');
                    if (!empty($comEstoque[$dia])) {
                        $diasCom++;
                        $vend += (float) ($venda[$pid][$dia] ?? 0);
                    }
                }
                return [$diasCom > 0 ? $vend / max($diasCom, 3) : 0.0, $vend, $diasCom];
            };
            [$rRec, $vRec, $dRec] = $ritmo(self::RECENTE);
            [$rNor, $vNor, $dNor] = $ritmo(self::NORMAL);
            $cv = $curva[$pid] ?? 'C';
            $pico = $rNor > 0 ? $rRec > 1.5 * $rNor : $rRec > 0;
            $ritmoUsado = $cv === 'A' ? max($rRec, $rNor) : $rNor;
            $zl = $hist[$pid] ?? null; // zerado há tempo
            if ($zl) {
                $cv = $zl['fat90'] >= $corteA ? 'A' : ($zl['fat90'] >= $corteB ? 'B' : 'C');
                $rRec = 0.0;
                $rNor = $ritmoUsado = $zl['ritmo'];
                $pico = false;
            }
            $est = (float) ($estoqueRef ?? 0);
            $cam = (float) ($caminho[$pid] ?? 0);
            $alvoDias = $cfg['prazo'] + $cfg['folga'][$cv];
            $sug = max(0, (int) ceil($ritmoUsado * $alvoDias - $est - $cam - 0.0001));
            $sugPico = max(0, (int) ceil($rRec * $alvoDias - $est - $cam - 0.0001));
            // quem tem cliente no avise-me: compra pelo menos o suficiente para atender quem está esperando
            $nAvise = $avise[$pid]['n'] ?? 0;
            if ($nAvise > 0) {
                $sug = max($sug, (int) ceil($nAvise - $est - $cam));
                $sugPico = max($sugPico, $sug);
            }
            $diasAcaba = $ritmoUsado > 0 ? $est / $ritmoUsado : null;
            $alerta = !$zl && $cfg['alerta'][$cv] > 0 && $diasAcaba !== null && $diasAcaba < $cfg['alerta'][$cv];
            $linhas[] = [
                'id' => $pid, 'nome' => (string) $p->nome, 'marca' => (string) ($p->marca ?? ''), 'marca_id' => (int) $p->marca_id,
                'categoria' => (string) ($p->categoria ?? ''), 'categoria_id' => (int) $p->categoria_id,
                'curva' => $cv, 'estoque' => $est, 'caminho' => $cam,
                'ritmo_recente' => round($rRec, 2), 'ritmo_normal' => round($rNor, 2), 'ritmo' => round($ritmoUsado, 2),
                'vendido_60' => $vNor, 'dias_com_estoque_60' => $dNor, 'pico' => $pico && $rRec > 0,
                'dias_acaba' => $diasAcaba !== null ? round($diasAcaba, 1) : null,
                'acaba_em' => $diasAcaba !== null ? $ref->copy()->addDays((int) floor($diasAcaba))->format('d/m') : null,
                'cobertura' => $ritmoUsado > 0 ? round(($est + $cam) / $ritmoUsado, 1) : null,
                'alvo_dias' => $alvoDias, 'sugestao' => $sug, 'sugestao_pico' => $sugPico, 'alerta' => $alerta,
                'custo' => (float) $p->valor_compra,
                'avise' => $avise[$pid]['n'] ?? 0,
                'avise_desde' => isset($avise[$pid]) ? Carbon::parse($avise[$pid]['desde'])->format('d/m') : null,
                'zerado_longo' => (bool) $zl,
                'zerado_desde' => $zl ? Carbon::parse($zl['ultima'])->format('d/m/y') : null,
            ];
        }
        return ['linhas' => $linhas, 'ref' => $refS, 'cfg' => $cfg, 'simulando' => $simulando];
    }

    /** Últimas compras de cada produto por fornecedor (para cotar): [pid => [[fornecedor, preco, moeda, data], ...]] */
    public static function ultimosFornecedores(int $empresaId, array $ids): array
    {
        $out = [];
        if (!$ids) {
            return $out;
        }
        $nomes = \App\Models\Fornecedor::where('empresa_id', $empresaId)->pluck('razao_social', 'id')->all(); // tabela é "fornecedors"
        $add = function ($pid, $forn, $preco, $moeda, $data) use (&$out) {
            $forn = trim((string) $forn) ?: 'Sem fornecedor';
            if (!isset($out[$pid][$forn]) || $out[$pid][$forn]['data'] < $data) {
                $out[$pid][$forn] = ['fornecedor' => $forn, 'preco' => (float) $preco, 'moeda' => $moeda, 'data' => (string) $data];
            }
        };
        foreach (array_chunk($ids, 1000) as $lote) {
            foreach (DB::table('item_compras as i')->join('compras as c', 'c.id', '=', 'i.compra_id')
                ->where('c.empresa_id', $empresaId)->whereIn('i.produto_id', $lote)
                ->where('c.created_at', '>=', now()->subYear())
                ->get(['i.produto_id', 'c.fornecedor_id', 'i.valor_unitario', DB::raw('DATE(c.created_at) as data')]) as $r) {
                $add((int) $r->produto_id, $nomes[$r->fornecedor_id] ?? '', $r->valor_unitario, 'BRL', $r->data);
            }
            if (Schema::hasTable('compra_pedidos')) {
                foreach (DB::table('compra_pedido_itens as i')->join('compra_pedidos as p', 'p.id', '=', 'i.pedido_id')
                    ->where('p.empresa_id', $empresaId)->whereIn('i.produto_id', $lote)->where('p.status', '!=', 'cancelado')
                    ->get(['i.produto_id', 'p.fornecedor_id', 'p.fornecedor_nome', 'i.preco_moeda', 'p.moeda', 'p.data_pedido as data']) as $r) {
                    $add((int) $r->produto_id, $r->fornecedor_id ? ($nomes[$r->fornecedor_id] ?? '') : $r->fornecedor_nome, $r->preco_moeda, $r->moeda, (string) $r->data);
                }
            }
        }
        foreach ($out as $pid => $lista) {
            usort($lista, fn ($a, $b) => strcmp($b['data'], $a['data']));
            $out[$pid] = array_slice(array_values($lista), 0, 3);
        }
        return $out;
    }
}
