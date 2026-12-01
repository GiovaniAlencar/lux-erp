<?php

namespace App\Console\Commands;

use App\Services\FechamentoMes;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Grava o custo do estoque do fim do mês no fechamento (fechamentos_mes.entradas.estoque_custo),
 * para o fechamento feito dias depois usar o estoque do dia 30/31 e não o do dia em que for aberto.
 * Agendado no último dia do mês às 23:55. Não sobrescreve valor digitado à mão nem mês já fechado.
 * Rodar à mão: php artisan lux:foto-estoque  (ou --mes=2026-11 --forcar para regravar)
 */
class FotoEstoqueMes extends Command
{
    protected $signature = 'lux:foto-estoque {--mes=} {--forcar}';
    protected $description = 'Grava o custo do estoque do fim do mês no fechamento';

    public function handle()
    {
        if (!Schema::hasTable('fechamentos_mes')) {
            return self::SUCCESS;
        }
        $mes = $this->option('mes') ?: now()->format('Y-m');
        $empresas = DB::table('produtos')->distinct()->pluck('empresa_id')->filter();
        foreach ($empresas as $empresaId) {
            $empresaId = (int) $empresaId;
            $reg = DB::table('fechamentos_mes')->where('empresa_id', $empresaId)->where('mes', $mes)->first();
            if ($reg && $reg->status === 'fechado') {
                continue;
            }
            $entradas = $reg && $reg->entradas ? (json_decode($reg->entradas, true) ?: []) : $this->entradasNovas($empresaId, $mes);
            if (!empty($entradas['estoque_custo']) && !$this->option('forcar')) {
                continue; // já tem valor (gravado antes ou digitado)
            }
            $valor = FechamentoMes::custoEstoque($empresaId);
            $entradas['estoque_custo'] = $valor;
            $entradas['estoque_auto_em'] = now()->format('Y-m-d H:i:s');
            DB::table('fechamentos_mes')->updateOrInsert(
                ['empresa_id' => $empresaId, 'mes' => $mes],
                ['entradas' => json_encode($entradas, JSON_UNESCAPED_UNICODE), 'updated_at' => now()] + ($reg ? [] : ['status' => 'aberto', 'created_at' => now()])
            );
            $this->info("Empresa $empresaId, $mes: estoque R$ " . number_format($valor, 2, ',', '.'));
        }
        return self::SUCCESS;
    }

    /** Mês ainda sem registro: copia os sócios do último fechamento (como a tela faz). */
    private function entradasNovas(int $empresaId, string $mes): array
    {
        $ultimo = DB::table('fechamentos_mes')->where('empresa_id', $empresaId)->where('mes', '<', $mes)->orderByDesc('mes')->value('entradas');
        $socios = $ultimo ? array_map(fn ($s) => ['nome' => $s['nome'], 'pct' => $s['pct'], 'retiradas' => []], (json_decode($ultimo, true)['socios'] ?? [])) : [];
        return ['socios' => $socios, 'reinvestimento' => 0, 'extras' => []];
    }
}
