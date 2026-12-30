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
        $t0 = microtime(true);
        $diag = FotosCatalogo::diagnostico($ids);
        $this->line('Catálogo respondeu em ' . number_format(microtime(true) - $t0, 1, ',', '') . ' s (a conferência espera até 15 s).');
        $t1 = microtime(true);
        $tela = FotosCatalogo::urls($ids); // o mesmo caminho da tela (usa o cache)
        $this->line('Busca da tela: ' . count($tela) . ' de ' . count($ids) . ' com foto, em ' . number_format(microtime(true) - $t1, 1, ',', '') . ' s.');
        $txt = [
            'com_foto' => 'tem foto no site',
            'sem_foto' => 'está no site, mas SEM FOTO cadastrada no catálogo',
            'nao_veio' => 'NÃO veio do catálogo (oculto no site, sem estoque há mais de 90 dias, ou sem cadastro no catálogo)',
        ];
        $linhas = [];
        foreach ($v->itens->unique('produto_id') as $it) {
            $pid = (int) $it->produto_id;
            [$d, $img] = array_pad(explode('|', $diag[$pid] ?? 'nao_veio', 2), 2, null);
            $status = '';
            if ($img) {
                try {
                    $status = (string) \Illuminate\Support\Facades\Http::timeout(8)->head($img)->status();
                } catch (\Throwable $e) {
                    $status = 'falhou';
                }
            }
            $linhas[] = [$pid, mb_strimwidth((string) optional($it->produto)->nome, 0, 40, '…'),
                $txt[$d] ?? $d, isset($tela[$pid]) ? 'sim' : 'NÃO', $status, $img ? basename($img) : ''];
        }
        $this->table(['Produto', 'Nome', 'Catálogo do site', 'Na tela', 'Imagem HTTP', 'Arquivo'], $linhas);
        if ($this->option('limpar')) {
            FotosCatalogo::limparCache($ids);
            $this->info('Cache das fotos desses produtos limpo: a conferência busca de novo ao abrir.');
        }
        return 0;
    }
}
