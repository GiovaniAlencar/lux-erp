<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Fotos dos produtos (as mesmas do site), buscadas na API do catálogo pelo id do ERP.
 * Guarda em cache: foto achada por 12 h, produto sem foto por 1 h.
 * Configuração no .env: LUX_CATALOGO_API_URL e LUX_CATALOGO_API_KEY (a mesma chave do site).
 * Sem configuração, devolve vazio e a tela mostra um ícone no lugar da foto.
 */
class FotosCatalogo
{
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
                $r = Http::timeout(6)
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
                        Cache::put("lux_foto_produto_$id", '', now()->addHour());
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('FotosCatalogo: ' . $e->getMessage());
            }
        }
        return $out;
    }
}
