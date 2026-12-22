<?php

namespace App\Services;

use App\Models\ContaPagar;
use App\Models\Entregador;
use App\Models\EntregadorAcerto;
use App\Models\RotaEntrega;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Acerto do motoboy (SQL 39) — sem lançar nada à mão:
 *   - rota finalizada entra no acerto do motoboy dela: semanal = sábado a sexta (vence no sábado seguinte),
 *     diário = o próprio dia (motoboy avulso, recebe no dia);
 *   - o acerto mantém duas contas a pagar: repasse dos fretes (NÃO é despesa: o cliente pagou o frete)
 *     e extras do motoboy (2ª caixa, entrega que deu errado… — É despesa, entra no fechamento);
 *   - pagou as contas (aqui ou em Contas a pagar)? o acerto fica pago e as rotas marcadas como pagas ao motoboy.
 */
class AcertoMotoboy
{
    public static function ativo(): bool
    {
        static $ok = null;
        return $ok ??= Schema::hasTable('entregador_acertos') && Schema::hasColumn('rotas_entrega', 'acerto_id');
    }

    /** Período do acerto para a data da rota. */
    public static function periodo(string $tipo, Carbon $dia): array
    {
        $dia = $dia->copy()->startOfDay();
        if ($tipo === 'diario') {
            return [$dia, $dia->copy(), $dia->copy()];
        }
        // semana de sábado (6) a sexta
        $inicio = $dia->copy()->subDays(($dia->dayOfWeek - Carbon::SATURDAY + 7) % 7);
        $fim = $inicio->copy()->addDays(6);
        return [$inicio, $fim, $fim->copy()->addDay()];
    }

    /** Coloca (ou mantém) a rota no acerto certo e recalcula. Chame ao finalizar a rota. */
    public static function sincronizarRota(RotaEntrega $rota): ?EntregadorAcerto
    {
        if (!self::ativo()) {
            return null;
        }
        return DB::transaction(function () use ($rota) {
            $rota = RotaEntrega::whereKey($rota->id)->lockForUpdate()->first();
            if (!$rota) {
                return null;
            }
            $atual = $rota->acerto_id ? EntregadorAcerto::find($rota->acerto_id) : null;
            if ($atual && $atual->status === 'pago') {
                return $atual; // acerto fechado: não mexe
            }
            $motoboy = $rota->entregador_id ? Entregador::find($rota->entregador_id) : null;
            if ($rota->status !== 'finalizada' || !$motoboy || $rota->motoboy_pago) {
                if ($atual) {
                    $rota->acerto_id = null;
                    $rota->save();
                    self::recalcular($atual);
                }
                return null;
            }
            [$ini, $fim, $venc] = self::periodo($motoboy->acerto, Carbon::parse($rota->created_at));
            // já está num acerto aberto deste motoboy (automático ou feito à mão): fica nele
            $certo = ($atual && (int) $atual->entregador_id === (int) $motoboy->id) ? $atual : null;
            if (!$certo) {
                $certo = EntregadorAcerto::where('empresa_id', $rota->empresa_id)->where('entregador_id', $motoboy->id)
                    ->where('tipo', $motoboy->acerto)->whereDate('periodo_inicio', $ini)->where('status', 'aberto')->lockForUpdate()->first()
                    ?? EntregadorAcerto::create([
                        'empresa_id' => $rota->empresa_id, 'entregador_id' => $motoboy->id, 'tipo' => $motoboy->acerto,
                        'periodo_inicio' => $ini->format('Y-m-d'), 'periodo_fim' => $fim->format('Y-m-d'), 'vencimento' => $venc->format('Y-m-d'),
                        'status' => 'aberto',
                    ]);
            }
            if ((int) $rota->acerto_id !== (int) $certo->id) {
                $rota->acerto_id = $certo->id;
                $rota->save();
                if ($atual) {
                    self::recalcular($atual);
                }
            }
            return self::recalcular($certo);
        });
    }

    /** Soma fretes (entregas concluídas) e extras das rotas do acerto e acerta as duas contas a pagar. */
    public static function recalcular(EntregadorAcerto $a): EntregadorAcerto
    {
        return DB::transaction(function () use ($a) {
            $a = EntregadorAcerto::whereKey($a->id)->lockForUpdate()->first();
            $rotas = RotaEntrega::with('itens')->where('acerto_id', $a->id)->get();
            if ($a->status === 'pago') {
                return $a;
            }
            // mesma soma que a rota mostra em "Pagamento ao motoboy" (frete de todas as entregas da rota)
            $fretes = round((float) $rotas->sum(fn ($r) => $r->totalFrete()), 2);
            $extras = round((float) $rotas->sum(fn ($r) => $r->itens->sum(fn ($i) => (float) $i->motoboy_extra)), 2);
            $a->valor_fretes = $fretes;
            $a->valor_extras = $extras;
            $nome = optional($a->motoboy)->nome ?: 'Motoboy';
            $quando = $a->tipo === 'diario' ? $a->periodo_inicio->format('d/m/Y') : 'semana ' . $a->periodo_inicio->format('d/m') . ' a ' . $a->periodo_fim->format('d/m');
            $a->conta_fretes_id = self::conta($a, $a->conta_fretes_id, $fretes, 'Entregas', false, 'Repasse de fretes · ' . $nome . ' · ' . $quando);
            $a->conta_extras_id = self::conta($a, $a->conta_extras_id, $extras, 'Extras do motoboy', true, 'Extras do motoboy · ' . $nome . ' · ' . $quando);
            $a->save();
            if ($rotas->isEmpty() && !$a->conta_fretes_id && !$a->conta_extras_id) {
                $a->delete(); // acerto vazio (a rota saiu dele)
                return $a;
            }
            return self::verificarPago($a);
        });
    }

    /** Cria/atualiza/remove a conta a pagar de uma parte do acerto. Retorna o id (ou null). */
    private static function conta(EntregadorAcerto $a, ?int $id, float $valor, string $categoria, bool $despesa, string $ref): ?int
    {
        $c = $id ? ContaPagar::where('empresa_id', $a->empresa_id)->find($id) : null;
        if ($c && ((int) $c->status === 1 || (float) $c->valor_pago > 0)) {
            return $c->id; // já teve pagamento: não muda mais o valor
        }
        if ($valor <= 0) {
            if ($c) {
                $c->delete();
            }
            return null;
        }
        $dados = [
            'empresa_id' => $a->empresa_id,
            'categoria_id' => Financeiro::categoriaPagar($a->empresa_id, $categoria),
            'fornecedor_id' => 0,
            'referencia' => mb_substr($ref, 0, 255),
            'valor_integral' => $valor,
            'data_vencimento' => $a->vencimento->format('Y-m-d'),
            'data_pagamento' => $a->vencimento->format('Y-m-d'),
            'tipo_pagamento' => null,
            'filial_id' => null,
        ];
        if (Schema::hasColumn('conta_pagars', 'despesa')) {
            $dados['despesa'] = $despesa ? 1 : 0;
        }
        if ($c) {
            $c->fill($dados)->save();
            return $c->id;
        }
        return ContaPagar::create($dados + ['valor_pago' => 0, 'status' => 0])->id;
    }

    /** As contas do acerto foram pagas (aqui ou em Contas a pagar)? fecha o acerto e marca as rotas. */
    public static function verificarPago(EntregadorAcerto $a): EntregadorAcerto
    {
        if ($a->status === 'pago') {
            return $a;
        }
        $ids = array_filter([$a->conta_fretes_id, $a->conta_extras_id]);
        if (!$ids) {
            return $a;
        }
        $abertas = ContaPagar::whereIn('id', $ids)->where('status', '!=', 1)->count();
        if ($abertas === 0) {
            $a->status = 'pago';
            $a->pago_em = now();
            $a->save();
            RotaEntrega::where('acerto_id', $a->id)->update(['motoboy_pago' => 1, 'motoboy_pago_em' => now(), 'motoboy_pago_usuario_id' => get_id_user() ?: null]);
        }
        return $a;
    }

    /** Rotas que podem entrar num acerto feito à mão: finalizadas, não pagas e fora de outro acerto. */
    public static function rotasLivres(int $empresaId)
    {
        return RotaEntrega::with('itens')->where('empresa_id', $empresaId)->where('status', 'finalizada')->whereNull('acerto_id')
            ->where(fn ($q) => $q->whereNull('motoboy_pago')->orWhere('motoboy_pago', 0))
            ->where('created_at', '>=', now()->subDays(60))->orderByDesc('id')->get();
    }

    /** Acerto feito à mão: o motoboy, as rotas escolhidas e o vencimento. */
    public static function criarManual(int $empresaId, Entregador $mb, array $rotaIds, string $vencimento): EntregadorAcerto
    {
        return DB::transaction(function () use ($empresaId, $mb, $rotaIds, $vencimento) {
            $rotas = RotaEntrega::where('empresa_id', $empresaId)->whereIn('id', $rotaIds)->where('status', 'finalizada')
                ->whereNull('acerto_id')->where(fn ($q) => $q->whereNull('motoboy_pago')->orWhere('motoboy_pago', 0))->lockForUpdate()->get();
            if ($rotas->isEmpty()) {
                throw new \InvalidArgumentException('Escolha pelo menos uma rota finalizada que ainda não foi paga.');
            }
            $a = EntregadorAcerto::create([
                'empresa_id' => $empresaId, 'entregador_id' => $mb->id, 'tipo' => $mb->acerto,
                'periodo_inicio' => $rotas->min('created_at')->format('Y-m-d'),
                'periodo_fim' => $rotas->max('created_at')->format('Y-m-d'),
                'vencimento' => $vencimento, 'status' => 'aberto',
            ]);
            foreach ($rotas as $r) {
                $r->entregador_id = $mb->id;
                $r->motoboy_nome = $mb->nome;
                $r->acerto_id = $a->id;
                $r->save();
            }
            return self::recalcular($a);
        });
    }

    /** Põe ou tira uma rota de um acerto aberto (o período acompanha as rotas). */
    public static function adicionarRota(EntregadorAcerto $a, RotaEntrega $r): EntregadorAcerto
    {
        if ($a->status !== 'aberto' || $r->acerto_id || $r->motoboy_pago || $r->status !== 'finalizada') {
            throw new \InvalidArgumentException('Esta rota não pode entrar neste acerto.');
        }
        $r->entregador_id = $a->entregador_id;
        $r->motoboy_nome = optional($a->motoboy)->nome ?: $r->motoboy_nome;
        $r->acerto_id = $a->id;
        $r->save();
        self::ajustarPeriodo($a);
        return self::recalcular($a);
    }

    public static function removerRota(EntregadorAcerto $a, RotaEntrega $r): EntregadorAcerto
    {
        if ($a->status !== 'aberto' || (int) $r->acerto_id !== (int) $a->id) {
            throw new \InvalidArgumentException('Esta rota não está neste acerto aberto.');
        }
        $r->acerto_id = null;
        $r->save();
        self::ajustarPeriodo($a);
        return self::recalcular($a);
    }

    private static function ajustarPeriodo(EntregadorAcerto $a): void
    {
        $datas = RotaEntrega::where('acerto_id', $a->id)->pluck('created_at');
        if ($datas->isNotEmpty() && $a->tipo === 'diario') {
            return;
        }
        if ($datas->isNotEmpty()) {
            $ini = Carbon::parse($datas->min())->startOfDay();
            $fim = Carbon::parse($datas->max())->startOfDay();
            if ($ini->lt($a->periodo_inicio)) {
                $a->periodo_inicio = $ini;
            }
            if ($fim->gt($a->periodo_fim)) {
                $a->periodo_fim = $fim;
            }
            $a->save();
        }
    }

    /** Exclui um acerto ainda não pago: apaga as contas a pagar dele e solta as rotas. */
    public static function excluir(EntregadorAcerto $a): void
    {
        DB::transaction(function () use ($a) {
            $a = EntregadorAcerto::whereKey($a->id)->lockForUpdate()->firstOrFail();
            $contas = ContaPagar::whereIn('id', array_filter([$a->conta_fretes_id, $a->conta_extras_id]))->get();
            if ($a->status === 'pago' || $contas->contains(fn ($c) => (int) $c->status === 1 || (float) $c->valor_pago > 0)) {
                throw new \InvalidArgumentException('Este acerto já teve pagamento. Estorne o pagamento em Contas a pagar antes de excluir.');
            }
            foreach ($contas as $c) {
                $c->delete();
            }
            RotaEntrega::where('acerto_id', $a->id)->update(['acerto_id' => null]);
            $a->delete();
        });
    }

    // ======================= pagamento em partes, desconto e saldo (SQL 42) =======================

    public const CONTA_SALDO = 'Saldo dos motoboys (acertos)';

    public static function pagamentosAtivo(): bool
    {
        static $ok = null;
        return $ok ??= Schema::hasTable('entregador_acerto_pagamentos') && Schema::hasTable('entregador_saldo_movimentos');
    }

    /** Conta financeira (inativa) onde fica o saldo que os motoboys têm a abater. */
    public static function contaSaldo(int $empresaId): \App\Models\FinConta
    {
        return \App\Models\FinConta::firstOrCreate(
            ['empresa_id' => $empresaId, 'nome' => self::CONTA_SALDO],
            ['tipo' => 'outro', 'saldo_inicial' => 0, 'padrao' => 0, 'ativo' => 0]
        );
    }

    /** Saldo do motoboy a abater no próximo acerto (positivo = já recebeu adiantado / levou mercadoria). */
    public static function saldo(int $empresaId, int $entregadorId): float
    {
        if (!self::pagamentosAtivo()) {
            return 0.0;
        }
        return round((float) DB::table('entregador_saldo_movimentos')->where('empresa_id', $empresaId)->where('entregador_id', $entregadorId)
            ->selectRaw("COALESCE(SUM(CASE WHEN tipo = 'credito' THEN valor ELSE -valor END), 0) s")->value('s'), 2);
    }

    /** Quanto ainda falta pagar no acerto (soma do que falta nas duas contas a pagar). */
    public static function restante(EntregadorAcerto $a): float
    {
        $falta = 0.0;
        foreach (array_filter([$a->conta_fretes_id, $a->conta_extras_id]) as $id) {
            if ($t = ContaPagar::find($id)) {
                $falta += Financeiro::restante($t);
            }
        }
        return round($falta, 2);
    }

    /**
     * Registra o pagamento do acerto em partes, numa vez só:
     *   $usarSaldo  — quanto do saldo do motoboy abater;
     *   $descontos  — [['descricao', 'valor', 'produto_id'?, 'quantidade'?]] o que o motoboy levou (sem venda);
     *   $contas     — [['conta' => FinConta, 'forma', 'valor']] PIX, dinheiro… (pode passar do total: vira saldo).
     * Ordem: saldo → descontos → dinheiro. O que sobrar depois de quitar vira saldo do motoboy.
     */
    public static function registrarPagamento(EntregadorAcerto $a, string $data, float $usarSaldo, array $descontos, array $contas): EntregadorAcerto
    {
        if (!self::pagamentosAtivo()) {
            throw new \InvalidArgumentException('Rode o SQL 42 (pagamentos do acerto) para pagar em partes.');
        }
        return DB::transaction(function () use ($a, $data, $usarSaldo, $descontos, $contas) {
            $a = self::recalcular(EntregadorAcerto::whereKey($a->id)->lockForUpdate()->firstOrFail());
            if ($a->status === 'pago') {
                throw new \InvalidArgumentException('Este acerto já está pago.');
            }
            $emp = (int) $a->empresa_id;
            $mbId = (int) $a->entregador_id;
            $nome = optional($a->motoboy)->nome ?: 'Motoboy';
            $comp = self::contaSaldo($emp);
            $uid = get_id_user() ?: null;
            $ref = 'acerto #' . $a->id . ' · ' . $nome;

            // paga as contas a pagar do acerto (fretes primeiro, depois extras); devolve [sobra, ids dos lançamentos]
            $quitar = function (float $valor, \App\Models\FinConta $conta, ?string $forma) use ($a, $data) {
                $ids = [];
                foreach (array_filter([$a->conta_fretes_id, $a->conta_extras_id]) as $tid) {
                    if ($valor <= 0.004) {
                        break;
                    }
                    $t = ContaPagar::find($tid);
                    $falta = $t ? Financeiro::restante($t) : 0;
                    if ($falta <= 0) {
                        continue;
                    }
                    $v = round(min($valor, $falta), 2);
                    $ids[] = Financeiro::pagar($t, $v, $data, $conta, ['forma_pagamento' => $forma])->id;
                    $valor = round($valor - $v, 2);
                }
                return [max(0, $valor), $ids];
            };
            $linha = fn (array $d) => DB::table('entregador_acerto_pagamentos')->insertGetId($d + [
                'empresa_id' => $emp, 'acerto_id' => $a->id, 'data' => $data, 'usuario_id' => $uid, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $saldoMov = fn (string $tipo, float $v, string $desc, int $pagId) => DB::table('entregador_saldo_movimentos')->insert([
                'empresa_id' => $emp, 'entregador_id' => $mbId, 'acerto_id' => $a->id, 'pagamento_id' => $pagId,
                'tipo' => $tipo, 'valor' => round($v, 2), 'descricao' => mb_substr($desc, 0, 255), 'usuario_id' => $uid, 'created_at' => now(),
            ]);
            $total = 0.0;

            // 1) saldo do motoboy
            $usarSaldo = round(min($usarSaldo, self::saldo($emp, $mbId), self::restante($a)), 2);
            if ($usarSaldo > 0) {
                [, $ids] = $quitar($usarSaldo, $comp, 'Saldo do motoboy');
                $pid = $linha(['tipo' => 'saldo', 'fin_conta_id' => $comp->id, 'forma' => 'Saldo', 'valor' => $usarSaldo, 'movimentos' => json_encode($ids)]);
                $saldoMov('debito', $usarSaldo, 'Abatido no ' . $ref, $pid);
                $total += $usarSaldo;
            }

            // 2) descontos (o motoboy levou mercadoria): entra na conta de saldo e quita o acerto a partir dela
            foreach ($descontos as $d) {
                $v = round((float) ($d['valor'] ?? 0), 2);
                $desc = trim((string) ($d['descricao'] ?? ''));
                if ($v <= 0) {
                    continue;
                }
                if ($desc === '') {
                    throw new \InvalidArgumentException('Escreva o que o motoboy levou em cada desconto.');
                }
                $ent = \App\Models\FinMovimento::create([
                    'empresa_id' => $emp, 'conta_id' => $comp->id, 'tipo' => 'entrada', 'valor' => $v, 'data' => $data,
                    'descricao' => mb_substr('Desconto no ' . $ref . ': ' . $desc, 0, 255), 'origem' => 'acerto_motoboy', 'usuario_id' => $uid,
                ]);
                [$sobra, $ids] = $quitar($v, $comp, 'Desconto');
                $prodId = (int) ($d['produto_id'] ?? 0) ?: null;
                $qtd = $prodId ? max(0, (float) ($d['quantidade'] ?? 1)) : null;
                $pid = $linha(['tipo' => 'desconto', 'fin_conta_id' => $comp->id, 'forma' => 'Desconto', 'valor' => $v, 'excedente' => $sobra,
                    'descricao' => mb_substr($desc, 0, 255), 'produto_id' => $prodId, 'quantidade' => $qtd, 'movimentos' => json_encode(array_merge([$ent->id], $ids))]);
                if ($sobra > 0) {
                    $saldoMov('credito', $sobra, 'Desconto maior que o ' . $ref . ' (' . $desc . ')', $pid);
                }
                if ($prodId && $qtd > 0) {
                    self::moverEstoque($emp, $prodId, -$qtd, 'Levado pelo motoboy ' . $nome . ' (' . $ref . ')', $pid);
                }
                $total += $v;
            }

            // 3) dinheiro / PIX: o que passar do acerto vai para a conta de saldo (adiantamento)
            foreach ($contas as $c) {
                $v = round((float) ($c['valor'] ?? 0), 2);
                if ($v <= 0) {
                    continue;
                }
                $conta = $c['conta'];
                $forma = $c['forma'] ?? null;
                [$sobra, $ids] = $quitar($v, $conta, $forma);
                if ($sobra > 0) {
                    $ids = array_merge($ids, self::transferirSaldo($conta, $comp, $sobra, $data, 'Adiantamento ' . $ref));
                }
                $pid = $linha(['tipo' => 'conta', 'fin_conta_id' => $conta->id, 'forma' => $forma, 'valor' => $v, 'excedente' => $sobra, 'movimentos' => json_encode($ids)]);
                if ($sobra > 0) {
                    $saldoMov('credito', $sobra, 'Pago a mais no ' . $ref, $pid);
                }
                $total += $v;
            }
            if ($total <= 0) {
                throw new \InvalidArgumentException('Informe pelo menos um valor de pagamento.');
            }
            return self::verificarPago($a->fresh());
        });
    }

    /** Transferência para a conta de saldo, devolvendo os ids dos dois lançamentos. */
    private static function transferirSaldo(\App\Models\FinConta $de, \App\Models\FinConta $para, float $valor, string $data, string $obs): array
    {
        $cod = (string) \Illuminate\Support\Str::uuid();
        $desc = mb_substr($obs . ' · ' . $de->nome . ' → ' . $para->nome, 0, 255);
        $ids = [];
        foreach ([[$de, 'saida'], [$para, 'entrada']] as [$c, $tipo]) {
            $ids[] = \App\Models\FinMovimento::create([
                'empresa_id' => $c->empresa_id, 'conta_id' => $c->id, 'tipo' => $tipo, 'valor' => round($valor, 2),
                'data' => $data, 'descricao' => $desc, 'origem' => 'transferencia', 'transferencia' => $cod, 'usuario_id' => get_id_user(),
            ])->id;
        }
        return $ids;
    }

    /** Baixa (qtd negativa) ou devolve (positiva) o produto no estoque, com registro em alteracao_estoques. */
    private static function moverEstoque(int $empresaId, int $produtoId, float $qtd, string $obs, int $pagamentoId): void
    {
        $row = \App\Models\Estoque::where('produto_id', $produtoId)->whereNull('filial_id')->first();
        $antes = $row ? (float) $row->quantidade : 0;
        $sm = new \App\Helpers\StockMove();
        $qtd < 0 ? $sm->downStock($produtoId, abs($qtd)) : $sm->pluStock($produtoId, $qtd);
        $depois = (float) (\App\Models\Estoque::where('produto_id', $produtoId)->whereNull('filial_id')->value('quantidade') ?? 0);
        \App\Models\AlteracaoEstoque::create([
            'empresa_id' => $empresaId, 'usuario_id' => get_id_user(), 'produto_id' => $produtoId, 'quantidade' => abs($qtd),
            'observacao' => mb_substr($obs, 0, 255), 'tipo' => $qtd < 0 ? '0' : '1', 'acao' => 'ajuste_manual',
            'origem' => 'acerto_motoboy', 'origem_id' => $pagamentoId, 'estoque_anterior' => $antes, 'estoque_novo' => $depois,
        ]);
    }

    public const SEM_PAGAMENTO = 'sem pagamento';

    /**
     * Finaliza o acerto sem pagar o que falta (ex.: acertado por fora, motoboy levou mercadoria).
     * As contas a pagar ficam quitadas sem saída no extrato: os extras continuam como despesa no fechamento
     * e os fretes continuam como repasse. Fica registrado como uma linha "sem pagamento" com o motivo (dá para desfazer).
     */
    public static function finalizarSemPagamento(EntregadorAcerto $a, string $data, string $motivo): EntregadorAcerto
    {
        if (!self::pagamentosAtivo()) {
            throw new \InvalidArgumentException('Rode o SQL 42 (pagamentos do acerto) para usar esta opção.');
        }
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 3) {
            throw new \InvalidArgumentException('Escreva o motivo de finalizar sem pagamento.');
        }
        return DB::transaction(function () use ($a, $data, $motivo) {
            $a = self::recalcular(EntregadorAcerto::whereKey($a->id)->lockForUpdate()->firstOrFail());
            if ($a->status === 'pago') {
                throw new \InvalidArgumentException('Este acerto já está pago.');
            }
            $falta = 0.0;
            $antes = [];
            foreach (array_filter([$a->conta_fretes_id, $a->conta_extras_id]) as $tid) {
                $t = ContaPagar::whereKey($tid)->lockForUpdate()->first();
                if (!$t || (int) $t->status === 1) {
                    continue;
                }
                $antes[$t->id] = ['valor_pago' => (float) $t->valor_pago, 'status' => (int) $t->status,
                    'tipo_pagamento' => $t->tipo_pagamento, 'data_pagamento' => $t->data_pagamento ? \Carbon\Carbon::parse($t->data_pagamento)->format('Y-m-d') : null];
                $falta += Financeiro::restante($t);
                $t->valor_pago = $t->valor_integral;
                $t->status = 1;
                $t->data_pagamento = $data;
                $t->tipo_pagamento = self::SEM_PAGAMENTO;
                $t->save();
            }
            if (!$antes) {
                throw new \InvalidArgumentException('Não há nada em aberto neste acerto.');
            }
            DB::table('entregador_acerto_pagamentos')->insert([
                'empresa_id' => $a->empresa_id, 'acerto_id' => $a->id, 'tipo' => 'sem_pagamento', 'forma' => 'Sem pagamento',
                'valor' => round($falta, 2), 'descricao' => mb_substr($motivo, 0, 255), 'data' => $data,
                'movimentos' => json_encode(['titulos' => $antes]), 'usuario_id' => get_id_user() ?: null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return self::verificarPago($a->fresh());
        });
    }

    /** Desfaz uma linha de pagamento: estorna os lançamentos, o saldo e o estoque; o acerto volta a ficar em aberto. */
    public static function desfazerPagamento(EntregadorAcerto $a, int $pagamentoId): EntregadorAcerto
    {
        return DB::transaction(function () use ($a, $pagamentoId) {
            $p = DB::table('entregador_acerto_pagamentos')->where('acerto_id', $a->id)->where('id', $pagamentoId)->lockForUpdate()->first();
            if (!$p) {
                throw new \InvalidArgumentException('Pagamento não encontrado neste acerto.');
            }
            if ($p->tipo === 'sem_pagamento') {
                // volta as contas a pagar como estavam antes de finalizar
                $antes = (array) (json_decode((string) $p->movimentos, true)['titulos'] ?? []);
                foreach ($antes as $tid => $x) {
                    if ($t = ContaPagar::find((int) $tid)) {
                        $t->valor_pago = (float) ($x['valor_pago'] ?? 0);
                        $t->status = (int) ($x['status'] ?? 0);
                        $t->tipo_pagamento = $x['tipo_pagamento'] ?? null;
                        $t->data_pagamento = $x['data_pagamento'] ?? null;
                        $t->save();
                    }
                }
                DB::table('entregador_acerto_pagamentos')->where('id', $p->id)->delete();
                $a = EntregadorAcerto::whereKey($a->id)->lockForUpdate()->first();
                if ($a->status === 'pago') {
                    $a->status = 'aberto';
                    $a->pago_em = null;
                    $a->save();
                    RotaEntrega::where('acerto_id', $a->id)->update(['motoboy_pago' => 0, 'motoboy_pago_em' => null, 'motoboy_pago_usuario_id' => null]);
                }
                return self::verificarPago($a);
            }
            // saldo gerado por este pagamento já foi usado em outro acerto? não dá para desfazer sem desfazer aquele antes
            $gerado = (float) DB::table('entregador_saldo_movimentos')->where('pagamento_id', $p->id)->where('tipo', 'credito')->sum('valor');
            if ($gerado > 0 && self::saldo((int) $a->empresa_id, (int) $a->entregador_id) + 0.004 < $gerado) {
                throw new \InvalidArgumentException('O saldo que este pagamento gerou já foi usado em outro acerto. Desfaça aquele pagamento primeiro.');
            }
            foreach ((array) json_decode((string) $p->movimentos, true) as $mid) {
                if ($m = \App\Models\FinMovimento::find((int) $mid)) {
                    Financeiro::estornar($m); // transferência: apaga os dois lados; pagamento: devolve o valor à conta a pagar
                }
            }
            DB::table('entregador_saldo_movimentos')->where('pagamento_id', $p->id)->delete();
            if ($p->produto_id && (float) $p->quantidade > 0) {
                self::moverEstoque((int) $a->empresa_id, (int) $p->produto_id, (float) $p->quantidade, 'Desfeito: desconto do acerto #' . $a->id, (int) $p->id);
            }
            DB::table('entregador_acerto_pagamentos')->where('id', $p->id)->delete();
            $a = EntregadorAcerto::whereKey($a->id)->lockForUpdate()->first();
            if ($a->status === 'pago') {
                $a->status = 'aberto';
                $a->pago_em = null;
                $a->save();
                RotaEntrega::where('acerto_id', $a->id)->update(['motoboy_pago' => 0, 'motoboy_pago_em' => null, 'motoboy_pago_usuario_id' => null]);
            }
            return self::verificarPago($a);
        });
    }

    /** Paga o acerto inteiro saindo de uma conta (uma saída por conta a pagar, cada uma com a sua categoria). */
    public static function pagar(EntregadorAcerto $a, \App\Models\FinConta $conta, string $data, ?string $forma = null): EntregadorAcerto
    {
        return DB::transaction(function () use ($a, $conta, $data, $forma) {
            $a = self::recalcular($a);
            foreach (array_filter([$a->conta_fretes_id, $a->conta_extras_id]) as $id) {
                $t = ContaPagar::find($id);
                if ($t && (int) $t->status !== 1 && ($resta = Financeiro::restante($t)) > 0) {
                    Financeiro::pagar($t, $resta, $data, $conta, ['forma_pagamento' => $forma]);
                }
            }
            return self::verificarPago($a->fresh());
        });
    }
}
