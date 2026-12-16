<?php

namespace App\Services\Storefront\Themes;

use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Support\Collection;

class OdalineLookbookService
{
    public function getManifest(): array
    {
        $path = base_path('themes/odaline/theme.json');
        if (!is_file($path)) {
            return [];
        }
        return json_decode((string) file_get_contents($path), true) ?: [];
    }

    public function getDemoData(): array
    {
        $path = base_path('themes/odaline/demo-data.json');
        if (!is_file($path)) {
            return ['looks' => [], 'products' => []];
        }
        return json_decode((string) file_get_contents($path), true) ?: ['looks' => [], 'products' => []];
    }

    public function getDefaultSettings(): array
    {
        return [
            'wordmark_override' => '',
            'collection_kicker' => 'SALT LINE',
            'season_title' => 'AUTUMN WINTER 2026',
            'season_description' => 'Salt Line: wool and linen softened by sea air, cut long and loose for the walk home along the harbour wall.',
            'journal_label' => 'JOURNAL',
            'accent_color' => '#9A845C',
            'show_prices' => true,
            'show_wishlist' => true,
            'show_buy_complete_look' => true,
            'show_film_grain' => true,
            'initial_look_index' => 3,
            'looks' => [],
        ];
    }

    /**
     * Build complete Odaline storefront payload from either real vendor data or marketplace demo data.
     */
    public function buildPayload(
        ?Vendor $vendor,
        array $config = [],
        mixed $realProducts = null,
        bool $forceDemo = false
    ): array {
        $demo = $this->getDemoData();
        $defaults = $this->getDefaultSettings();
        $rawCustom = $config['theme_settings']['odaline'] ?? $config['odaline'] ?? [];
        if (!is_array($rawCustom)) {
            $rawCustom = [];
        }
        $settings = array_merge($defaults, array_filter($rawCustom, fn ($v) => $v !== null));

        foreach (['show_prices', 'show_wishlist', 'show_buy_complete_look', 'show_film_grain'] as $boolKey) {
            $settings[$boolKey] = filter_var($settings[$boolKey] ?? true, FILTER_VALIDATE_BOOLEAN);
        }
        $settings['initial_look_index'] = max(1, min(8, (int) ($settings['initial_look_index'] ?? 3)));

        $wordmark = trim((string) ($settings['wordmark_override'] ?: ($vendor?->shop_name ?: ($demo['brand_name'] ?? 'ODALINE'))));
        $brandDisplay = mb_strtoupper($wordmark);

        // Normalize real products (handles both Eloquent Collection and LengthAwarePaginator from StorefrontController)
        $realList = ($realProducts instanceof \Illuminate\Pagination\AbstractPaginator
            ? $realProducts->getCollection()
            : collect($realProducts ?? []))->values();
        $useDemo = $forceDemo || $realList->isEmpty();

        $formattedProducts = [];
        if ($useDemo) {
            foreach ($demo['products'] ?? [] as $p) {
                $id = (string) $p['id'];
                $formattedProducts[$id] = [
                    'id' => $id,
                    'numeric_id' => null,
                    'variant_id' => null,
                    'is_demo' => true,
                    'title' => (string) $p['title'],
                    'category' => (string) ($p['category'] ?? 'Collection'),
                    'price_paise' => (int) ($p['price_paise'] ?? 1290000),
                    'price_formatted' => '₹' . number_format(((int) ($p['price_paise'] ?? 1290000)) / 100, 0),
                    'image' => (string) $p['image'],
                    'url' => '#odaline-catalog',
                    'in_stock' => true,
                    'variants' => [],
                ];
            }
        } else {
            foreach ($realList as $product) {
                /** @var Product $product */
                $variants = $product->variants ?? collect();
                $firstAvailableVariant = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
                $effectivePaise = (int) (($firstAvailableVariant && $firstAvailableVariant->price_override > 0)
                    ? $firstAvailableVariant->price_override
                    : $product->base_price);

                $imgPath = $product->images?->first()?->path ?? null;
                $imgUrl = $imgPath
                    ? (str_starts_with($imgPath, 'http') || str_starts_with($imgPath, '/') ? $imgPath : asset('storage/' . $imgPath))
                    : '/themes/odaline/demo/products/dress.webp';

                $variantOptions = $variants->map(function ($v) use ($product) {
                    $pPaise = (int) ($v->price_override > 0 ? $v->price_override : $product->base_price);
                    $labelParts = array_filter([
                        $v->size ?? null,
                        $v->color ?? null,
                        $v->title ?? null,
                    ]);
                    return [
                        'id' => $v->id,
                        'label' => !empty($labelParts) ? implode(' · ', $labelParts) : ($v->sku ?: 'Standard'),
                        'stock' => (int) ($v->stock ?? 0),
                        'price_paise' => $pPaise,
                        'price_formatted' => '₹' . number_format($pPaise / 100, $pPaise % 100 === 0 ? 0 : 2),
                    ];
                })->values()->all();

                $key = (string) $product->id;
                $formattedProducts[$key] = [
                    'id' => $key,
                    'numeric_id' => $product->id,
                    'variant_id' => $firstAvailableVariant?->id,
                    'is_demo' => false,
                    'title' => mb_strtoupper((string) $product->title),
                    'category' => (string) ($product->category?->name ?? 'Piece'),
                    'price_paise' => $effectivePaise,
                    'price_formatted' => '₹' . number_format($effectivePaise / 100, $effectivePaise % 100 === 0 ? 0 : 2),
                    'image' => $imgUrl,
                    'url' => $vendor?->slug
                        ? route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $product->slug])
                        : route('product.show', $product->slug),
                    'in_stock' => ($product->total_stock > 0) || $variants->where('stock', '>', 0)->isNotEmpty(),
                    'variants' => $variantOptions,
                ];
            }
        }

        // Build 8 runway looks (custom vendor looks override demo defaults cleanly)
        $configuredLooks = is_array($settings['looks'] ?? null) ? array_values($settings['looks']) : [];
        $demoLooks = $demo['looks'] ?? [];
        $looks = [];
        $allFormattedKeys = array_keys($formattedProducts);
        $prodCursor = 0;

        for ($i = 0; $i < 8; $i++) {
            $demoLook = $demoLooks[$i] ?? [
                'index' => $i + 1,
                'code' => 'LOOK ' . str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
                'title' => 'Runway Silhouette ' . ($i + 1),
                'caption' => $settings['season_description'],
                'model_image' => '/themes/odaline/demo/looks/look-0' . (($i % 8) + 1) . '.webp',
                'product_ids' => [],
            ];
            $override = $configuredLooks[$i] ?? [];

            $modelImg = trim((string) ($override['model_image'] ?? '')) ?: (string) $demoLook['model_image'];
            $title = trim((string) ($override['title'] ?? '')) ?: (string) $demoLook['title'];
            $caption = trim((string) ($override['caption'] ?? '')) ?: (string) $demoLook['caption'];

            $lookProductIds = [];
            if (!empty($override['product_ids']) && is_array($override['product_ids'])) {
                foreach ($override['product_ids'] as $pid) {
                    $k = (string) $pid;
                    if (isset($formattedProducts[$k])) {
                        $lookProductIds[] = $k;
                    }
                }
            }

            if (empty($lookProductIds)) {
                if ($useDemo) {
                    $lookProductIds = array_values(array_filter(
                        array_map('strval', $demoLook['product_ids'] ?? []),
                        fn ($k) => isset($formattedProducts[$k])
                    ));
                } elseif (!empty($allFormattedKeys)) {
                    // Distribute real vendor products across all 8 looks cleanly (3-4 per look)
                    $take = min(4, max(2, count($allFormattedKeys)));
                    for ($k = 0; $k < $take; $k++) {
                        $pickKey = $allFormattedKeys[($prodCursor + $k) % count($allFormattedKeys)];
                        if (!in_array($pickKey, $lookProductIds, true)) {
                            $lookProductIds[] = $pickKey;
                        }
                    }
                    $prodCursor = ($prodCursor + 2) % count($allFormattedKeys);
                }
            }

            $lookProducts = array_values(array_map(
                fn ($id) => $formattedProducts[$id],
                array_filter($lookProductIds, fn ($id) => isset($formattedProducts[$id]))
            ));

            $looks[] = [
                'index' => $i + 1,
                'code' => 'LOOK ' . str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
                'title' => $title,
                'caption' => $caption,
                'model_image' => $modelImg,
                'products' => $lookProducts,
            ];
        }

        // Default active look sits nicely at index 2 (LOOK 03, 0-based 2 -> 3rd look, just like screenshot!)
        $initialZeroIdx = min(count($looks) - 1, max(0, $settings['initial_look_index'] - 1));

        return [
            'is_demo' => $useDemo,
            'wordmark' => $brandDisplay,
            'settings' => $settings,
            'looks' => $looks,
            'products' => array_values($formattedProducts),
            'initial_index' => $initialZeroIdx,
        ];
    }
}
