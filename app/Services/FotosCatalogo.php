<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Fotos dos produtos (as mesmas do site), buscadas na API do catálogo pelo id do ERP.
 * Guarda em cache: foto achada por 12 h, produto sem foto por 10 min.
 * Configuração no .env: LUX_CATALOGO_API_URL e LUX_CATALOGO_API_KEY (a mesma chave do site).
 * Sem configuração, devolve vazio e a tela mostra um ícone no lugar da foto.
 */
class FotosCatalogo
{
    /** Foto cadastrada no próprio ERP (uploads/products), se o arquivo existir. */
    public static function fotoErp($produto): ?string
    {
        $img = $produto ? trim((string) $produto->imagem) : '';
        if ($img === '' || !is_file(public_path('uploads/products/' . $img))) {
            return null;
        }
        return asset('uploads/products/' . $img);
    }

    /**
     * Diagnóstico sem cache: para cada id, se o catálogo devolveu o produto e se veio com foto.
     * @return array<int, string> id => 'com_foto' | 'sem_foto' | 'nao_veio' | 'erro: ...'
     */
    public static function diagnostico(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $url = (string) config('lux.catalogo_api.url');
        $key = (string) config('lux.catalogo_api.key');
        if ($url === '' || $key === '') {
            return array_fill_keys($ids, 'erro: LUX_CATALOGO_API_URL / LUX_CATALOGO_API_KEY não configurados');
        }
        $out = array_fill_keys($ids, 'nao_veio');
        foreach (array_chunk($ids, 60) as $lote) {
            try {
                $r = Http::timeout(10)->withHeaders(['X-API-Key' => $key])
                    ->get($url . '/api/products-catalog.php', ['ids' => implode(',', $lote), 'esgotados' => 1, 'limit' => 60]);
                if (!$r->ok()) {
                    foreach ($lote as $id) {
                        $out[$id] = 'erro: API respondeu ' . $r->status();
                    }
                    continue;
                }
                foreach ((array) ($r->json('products') ?? []) as $p) {
                    $pid = (int) ($p['id'] ?? 0);
                    if (isset($out[$pid])) {
                        $out[$pid] = !empty($p['image']) ? 'com_foto|' . $p['image'] : 'sem_foto';
                    }
                }
            } catch (\Throwable $e) {
                foreach ($lote as $id) {
                    $out[$id] = 'erro: ' . $e->getMessage();
                }
            }
        }
        return $out;
    }

    /** Esquece o que está guardado em cache para estes produtos (para buscar de novo na próxima abertura). */
    public static function limparCache(array $ids): void
    {
        foreach ($ids as $id) {
            Cache::forget('lux_foto_produto_' . (int) $id);
        }
    }

    /** @return array<int, string> id do produto => URL da foto */
    public static function urls(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $out = [];
        $faltam = [];
        foreach ($ids as $id) {
            $v = Cache::get("lux_foto_produto_$id");
            if ($v === null) {
                $faltam[] = $id;
            } elseif ($v !== '') {
                $out[$id] = $v;
            }
        }
        $url = (string) config('lux.catalogo_api.url');
        $key = (string) config('lux.catalogo_api.key');
        if (!$faltam || $url === '' || $key === '') {
            return $out;
        }
        foreach (array_chunk($faltam, 60) as $lote) {
            try {
                $r = Http::timeout(15)
                    ->withHeaders(['X-API-Key' => $key])
                    ->get($url . '/api/products-catalog.php', ['ids' => implode(',', $lote), 'esgotados' => 1, 'limit' => 60]);
                if (!$r->ok()) {
                    Log::warning('FotosCatalogo: API respondeu ' . $r->status());
                    continue;
                }
                $achou = [];
                foreach ((array) ($r->json('products') ?? []) as $p) {
                    $pid = (int) ($p['id'] ?? 0);
                    if ($pid && !empty($p['image'])) {
                        $achou[$pid] = (string) $p['image'];
                    }
                }
                foreach ($lote as $id) {
                    if (isset($achou[$id])) {
                        Cache::put("lux_foto_produto_$id", $achou[$id], now()->addHours(12));
                        $out[$id] = $achou[$id];
                    } else {
                        Cache::put("lux_foto_produto_$id", '', now()->addMinutes(10)); // foto nova no site aparece logo
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('FotosCatalogo: ' . $e->getMessage());
            }
        }
        return $out;
    }
}
