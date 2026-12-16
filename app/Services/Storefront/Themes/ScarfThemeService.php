<?php

namespace App\Services\Storefront\Themes;

use App\Models\Product;
use App\Models\Vendor;

class ScarfThemeService
{
    public function getManifest(): array
    {
        $path = base_path('themes/scarf/theme.json');
        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    }

    public function getDefaultSettings(): array
    {
        return [
            'trust_text' => 'Trusted by 750,000+ customers',
            'hero_title_line_1' => 'Elegance In Every',
            'hero_title_line_2' => 'Step. Aesthetics',
            'hero_cta_label' => 'Shop Now',
            'hero_shoe_image' => '/themes/odaline/demo/products/loafer.webp',
            'ribbon_items' => [
                'RETURNS EXTENDED TO 30 DAYS',
                'SAFE SHOPPING — DIRECT UPI & COD',
                'FAST PACKING AND SHIPPING',
                '100% AUTHENTIC FOOTWEAR CRAFT',
            ],
            'promo_heading' => 'Big Promotion Grab Your Vouchers!',
            'promo_subtext' => 'Up to 10% Off everything code. Limited time only. Excludes selected lines.',
            'promo_code' => 'STEP10',
            'accent_color' => '#F95B0F',
            'help_hours' => 'Customer support team from: 9am to 8pm daily.',
        ];
    }

    public function buildPayload(
        ?Vendor $vendor,
        array $config = [],
        mixed $realProducts = null,
        bool $forceDemo = false
    ): array {
        $defaults = $this->getDefaultSettings();
        $rawCustom = $config['theme_settings']['scarf'] ?? $config['scarf'] ?? [];
        if (!is_array($rawCustom)) {
            $rawCustom = [];
        }
        $settings = array_merge($defaults, array_filter($rawCustom, fn ($v) => $v !== null && $v !== ''));

        $realList = ($realProducts instanceof \Illuminate\Pagination\AbstractPaginator
            ? $realProducts->getCollection()
            : collect($realProducts ?? []))->values();
        $useDemo = $forceDemo || $realList->isEmpty();

        $catalog = [];
        if ($useDemo) {
            $samples = [
                ['id' => 'sc-01', 'title' => 'Black Sneakers | Classic Low Court Soul', 'price' => 129900, 'compare' => 249900, 'image' => '/themes/odaline/demo/products/loafer.webp', 'sizes' => ['UK 07', 'UK 08', 'UK 09', 'UK 10']],
                ['id' => 'sc-02', 'title' => 'Triple Stealth Runner | Cushion Sole', 'price' => 99900, 'compare' => 249900, 'image' => '/themes/odaline/demo/products/boots.webp', 'sizes' => ['UK 07', 'UK 08', 'UK 09', 'UK 10']],
                ['id' => 'sc-03', 'title' => 'Croco Leather Chelsea Boot | Calf Finish', 'price' => 195000, 'compare' => 300000, 'image' => '/themes/odaline/demo/products/boots.webp', 'sizes' => ['UK 08', 'UK 09', 'UK 10', 'UK 11']],
                ['id' => 'sc-04', 'title' => 'Cognac Square Loafer | Studio Edition', 'price' => 179900, 'compare' => 269900, 'image' => '/themes/odaline/demo/products/loafer.webp', 'sizes' => ['UK 07', 'UK 08', 'UK 09', 'UK 10']],
            ];
            foreach ($samples as $s) {
                $catalog[] = [
                    'id' => $s['id'],
                    'numeric_id' => null,
                    'variant_id' => null,
                    'is_demo' => true,
                    'title' => $s['title'],
                    'price_formatted' => '₹' . number_format($s['price'] / 100, 2),
                    'compare_formatted' => '₹' . number_format($s['compare'] / 100, 2),
                    'has_sale' => true,
                    'image' => $s['image'],
                    'sizes' => $s['sizes'],
                    'variants' => [],
                    'rating' => 4.8,
                    'url' => '#scarf-popular',
                ];
            }
        } else {
            foreach ($realList as $product) {
                /** @var Product $product */
                $variants = $product->variants ?? collect();
                $firstAvail = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
                $paise = (int) (($firstAvail && $firstAvail->price_override > 0) ? $firstAvail->price_override : $product->base_price);
                $cmpPaise = (int) ($product->compare_at_price ?? 0);
                if ($cmpPaise <= $paise) {
                    $cmpPaise = 0;
                }

                $imgPath = $product->images?->first()?->path ?? null;
                $imgUrl = $imgPath
                    ? (str_starts_with($imgPath, 'http') || str_starts_with($imgPath, '/') ? $imgPath : asset('storage/' . $imgPath))
                    : '/themes/odaline/demo/products/boots.webp';

                $sizes = $variants->map(fn ($v) => trim((string) ($v->size ?: $v->title ?: '')))->filter()->unique()->values()->all();
                if (empty($sizes)) {
                    $sizes = ['UK 07', 'UK 08', 'UK 09', 'UK 10'];
                }

                $variantOptions = $variants->map(fn ($v) => [
                    'id' => $v->id,
                    'label' => trim((string) ($v->size ?: $v->title ?: 'Standard')),
                    'stock' => (int) ($v->stock ?? 0),
                ])->values()->all();

                $catalog[] = [
                    'id' => (string) $product->id,
                    'numeric_id' => $product->id,
                    'variant_id' => $firstAvail?->id,
                    'is_demo' => false,
                    'title' => (string) $product->title,
                    'price_formatted' => '₹' . number_format($paise / 100, 2),
                    'compare_formatted' => $cmpPaise > 0 ? '₹' . number_format($cmpPaise / 100, 2) : null,
                    'has_sale' => $cmpPaise > $paise,
                    'image' => $imgUrl,
                    'sizes' => array_slice($sizes, 0, 6),
                    'variants' => $variantOptions,
                    'rating' => round((float) ($product->average_rating ?: 4.9), 1),
                    'url' => route('storefront.product', ['slug' => $vendor?->slug ?? '', 'productSlug' => $product->slug]),
                ];
            }
        }

        // Auto-select hero shoe image from first real product if vendor didn't override hero_shoe_image
        if (!$useDemo && empty($rawCustom['hero_shoe_image']) && !empty($catalog[0]['image'])) {
            $settings['hero_shoe_image'] = $catalog[0]['image'];
        }

        return [
            'is_demo' => $useDemo,
            'brand_name' => $vendor?->shop_name ?: 'Scarf',
            'settings' => $settings,
            'products' => $catalog,
            'popular_pick' => $catalog[0] ?? null,
        ];
    }
}
