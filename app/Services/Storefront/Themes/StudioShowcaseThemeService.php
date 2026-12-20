<?php

namespace App\Services\Storefront\Themes;

use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Pagination\AbstractPaginator;

class StudioShowcaseThemeService
{
    public function buildPayload(
        string $themeId,
        ?Vendor $vendor,
        array $config = [],
        mixed $realProducts = null,
        mixed $vendorCategories = null,
        bool $forceDemo = false
    ): array {
        $manifestPath = base_path("themes/{$themeId}/theme.json");
        $manifest = is_file($manifestPath) ? (json_decode((string) file_get_contents($manifestPath), true) ?: []) : [];
        $tokens = $manifest['design_tokens'] ?? [];
        $demoItems = $manifest['demo_items'] ?? [];

        $defaults = [
            'eyebrow' => (string) ($manifest['eyebrow'] ?? 'FLAGSHIP 3D SHOWROOM'),
            'hero_headline' => (string) ($manifest['hero_headline'] ?? strtoupper($manifest['name'] ?? $themeId)),
            'hero_subtitle' => (string) ($manifest['tagline'] ?? ''),
            'hero_cta' => (string) ($manifest['hero_cta'] ?? 'EXPLORE COLLECTION'),
            'hero_image' => '',
            'accent_color' => (string) ($tokens['accent'] ?? '#D4AF37'),
            'animation_intensity' => 'cinematic',
        ];

        $rawCustom = $config['theme_settings'][$themeId] ?? $config[$themeId] ?? [];
        if (!is_array($rawCustom)) $rawCustom = [];
        $settings = array_merge($defaults, array_filter($rawCustom, fn ($v) => $v !== null && $v !== ''));
        $settings['accent_color'] = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($settings['accent_color'] ?? ''))
            ? strtoupper($settings['accent_color'])
            : ($tokens['accent'] ?? '#D4AF37');

        $realList = ($realProducts instanceof AbstractPaginator
            ? $realProducts->getCollection()
            : collect($realProducts ?? []))->values();

        $useDemo = $forceDemo || $realList->isEmpty();
        $catalog = [];

        if ($useDemo) {
            foreach ($demoItems as $idx => $s) {
                $price = (int) ($s['price'] ?? 299900);
                $cmp = (int) ($s['compare'] ?? 0);
                $hasSale = $cmp > $price;
                $catalog[] = [
                    'id' => "{$themeId}-{$idx}",
                    'numeric_id' => null,
                    'variant_id' => null,
                    'is_demo' => true,
                    'title' => (string) ($s['title'] ?? 'Signature Piece'),
                    'category' => (string) ($s['cat'] ?? 'Featured'),
                    'price_formatted' => '₹' . number_format($price / 100, 0),
                    'compare_formatted' => $hasSale ? '₹' . number_format($cmp / 100, 0) : '',
                    'has_sale' => $hasSale,
                    'discount_pct' => $hasSale ? (int) round((($cmp - $price) / $cmp) * 100) : 0,
                    'image' => '',
                    'url' => '#k3d-catalog',
                    'in_stock' => true,
                ];
            }
        } else {
            foreach ($realList as $product) {
                /** @var Product $product */
                $variants = $product->variants ?? collect();
                $firstAvail = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
                $paise = (int) (($firstAvail && $firstAvail->price_override > 0) ? $firstAvail->price_override : $product->base_price);
                $cmpPaise = (int) ($product->compare_at_price ?? 0);
                $hasSale = $cmpPaise > $paise;
                $imgPath = $product->images?->first()?->path ?? null;
                $imgUrl = $imgPath
                    ? ((str_starts_with($imgPath, 'http') || str_starts_with($imgPath, '/')) ? $imgPath : '/storage/' . ltrim($imgPath, '/'))
                    : '';
                $inStock = $variants->isNotEmpty()
                    ? $variants->sum('stock') > 0
                    : ((int) ($product->total_stock ?? 0) > 0 || $product->total_stock === null);

                $catalog[] = [
                    'id' => (string) $product->id,
                    'numeric_id' => $product->id,
                    'variant_id' => $firstAvail?->id,
                    'is_demo' => false,
                    'title' => (string) $product->title,
                    'category' => (string) ($product->category?->name ?? 'Collection'),
                    'price_formatted' => '₹' . number_format($paise / 100, 0),
                    'compare_formatted' => $hasSale ? '₹' . number_format($cmpPaise / 100, 0) : '',
                    'has_sale' => $hasSale,
                    'discount_pct' => $hasSale ? (int) round((($cmpPaise - $paise) / $cmpPaise) * 100) : 0,
                    'image' => $imgUrl,
                    'url' => $vendor
                        ? route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $product->slug])
                        : '#k3d-catalog',
                    'in_stock' => $inStock,
                ];
            }
        }

        return [
            'manifest' => $manifest,
            'tokens' => $tokens,
            'settings' => $settings,
            'catalog' => $catalog,
            'is_demo' => $useDemo,
        ];
    }
}
