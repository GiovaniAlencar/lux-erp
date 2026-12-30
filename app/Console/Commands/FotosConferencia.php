<?php

namespace App\Console\Commands;

use App\Models\Venda;
use App\Services\FotosCatalogo;
use Illuminate\Console\Command;

/** Por que um produto aparece sem foto na conferência: consulta o catálogo do site sem cache, produto a produto. */
class FotosConferencia extends Command
{
    protected $signature = 'lux:fotos {pedido : número do pedido (venda)} {--limpar : esquece o cache das fotos desses produtos}';
    protected $description = 'Mostra de onde vem (ou por que falta) a foto de cada produto de um pedido na conferência';

    public function handle(): int
    {
        $v = Venda::with('itens.produto')->find((int) $this->argument('pedido'));
        if (!$v) {
            $this->error('Pedido não encontrado.');
            return 1;
        }
        $ids = $v->itens->pluck('produto_id')->map(fn ($i) => (int) $i)->unique()->values()->all();
        $diag = FotosCatalogo::diagnostico($ids);
        $txt = [
            'com_foto' => 'tem foto no site',
            'sem_foto' => 'está no site, mas SEM FOTO cadastrada no catálogo',
            'nao_veio' => 'NÃO veio do catálogo (oculto no site, sem estoque há mais de 90 dias, ou sem cadastro no catálogo)',
        ];
        $linhas = [];
        foreach ($v->itens->unique('produto_id') as $it) {
            $pid = (int) $it->produto_id;
            $d = $diag[$pid] ?? 'nao_veio';
            $linhas[] = [$pid, mb_strimwidth((string) optional($it->produto)->nome, 0, 45, '…'),
                $txt[$d] ?? $d, FotosCatalogo::fotoErp($it->produto) ? 'sim' : 'não'];
        }
        $this->table(['Produto', 'Nome', 'Catálogo do site', 'Foto no ERP'], $linhas);
        if ($this->option('limpar')) {
            FotosCatalogo::limparCache($ids);
            $this->info('Cache das fotos desses produtos limpo: a conferência busca de novo ao abrir.');
        }
        return 0;
    }
}
