<?php

namespace App\Services\Storefront\Themes;

use App\Models\Product;
use App\Models\Vendor;

class AuroraThemeService
{
    public function getManifest(): array
    {
        $path = base_path('themes/aurora/theme.json');
        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    }

    public function getDemoData(): array
    {
        $path = base_path('themes/aurora/demo-data.json');
        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: ['products' => []]) : ['products' => []];
    }

    public function getDefaultSettings(): array
    {
        return [
            'announcement_bar' => 'COMPLIMENTARY EXPRESS SHIPPING ON ORDERS OVER ₹2,999',
            'hero_kicker' => 'AUTUMN / WINTER CAPSULE',
            'hero_title_line_1' => 'Tailored silhouettes',
            'hero_title_line_2' => 'for everyday ease.',
            'hero_subtitle' => 'Breathable natural linens, double-faced wool outerwear, and clean wardrobe staples crafted to live in.',
            'primary_cta_label' => 'Shop New Arrivals',
            'hero_bg_image' => '/themes/odaline/demo/looks/look-01.webp',
            'hero_overlay_opacity' => 28,
            'accent_color' => '#5E4B3C',
            'editorial_heading' => 'Cut from unbleached mill fabrics for movement and permanence.',
            'editorial_body' => 'Every garment begins with natural fibre weight, clean seam finishing, and a silhouette designed to pair effortlessly across the wardrobe.',
        ];
    }

    public function buildPayload(
        ?Vendor $vendor,
        array $config = [],
        mixed $realProducts = null,
        bool $forceDemo = false
    ): array {
        $demo = $this->getDemoData();
        $defaults = $this->getDefaultSettings();
        $rawCustom = $config['theme_settings']['aurora'] ?? $config['aurora'] ?? [];
        if (!is_array($rawCustom)) {
            $rawCustom = [];
        }
        $settings = array_merge($defaults, array_filter($rawCustom, fn ($v) => $v !== null && $v !== ''));
        $settings['hero_overlay_opacity'] = max(10, min(75, (int) ($settings['hero_overlay_opacity'] ?? 28)));

        // Never allow leftover mp4 hero URLs into Aurora v2
        if (str_ends_with(strtolower((string) $settings['hero_bg_image']), '.mp4')) {
            $settings['hero_bg_image'] = $defaults['hero_bg_image'];
        }

        $realList = ($realProducts instanceof \Illuminate\Pagination\AbstractPaginator
            ? $realProducts->getCollection()
            : collect($realProducts ?? []))->values();
        $useDemo = $forceDemo || $realList->isEmpty();

        $catalog = [];
        if ($useDemo) {
            foreach ($demo['products'] ?? [] as $p) {
                $paise = (int) ($p['price_paise'] ?? 150000);
                $cmp = (int) ($p['compare_paise'] ?? 0);
                $catalog[] = [
                    'id' => (string) $p['id'],
                    'numeric_id' => null,
                    'variant_id' => null,
                    'is_demo' => true,
                    'title' => (string) $p['title'],
                    'category' => (string) ($p['category'] ?? 'Clothing'),
                    'price_formatted' => '₹' . number_format($paise / 100, 0),
                    'compare_formatted' => $cmp > $paise ? '₹' . number_format($cmp / 100, 0) : null,
                    'image' => (string) ($p['image'] ?? '/themes/odaline/demo/products/coat.webp'),
                    'sizes' => $p['sizes'] ?? ['XS', 'S', 'M', 'L'],
                    'variants' => [],
                    'url' => '#aurora-catalog',
                ];
            }
        } else {
            foreach ($realList as $product) {
                /** @var Product $product */
                $variants = $product->variants ?? collect();
                $firstAvail = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
                $paise = (int) (($firstAvail && $firstAvail->price_override > 0) ? $firstAvail->price_override : $product->base_price);
                $cmpPaise = (int) ($product->compare_at_price ?? 0);

                $imgPath = $product->images?->first()?->path ?? null;
                $imgUrl = $imgPath
                    ? (str_starts_with($imgPath, 'http') || str_starts_with($imgPath, '/') ? $imgPath : asset('storage/' . $imgPath))
                    : '/themes/odaline/demo/products/dress.webp';

                $sizes = $variants->map(fn ($v) => trim((string) ($v->size ?: $v->title ?: '')))->filter()->unique()->values()->all();
                if (empty($sizes)) {
                    $sizes = ['S', 'M', 'L', 'XL'];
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
                    'category' => (string) ($product->category?->name ?? 'Apparel'),
                    'price_formatted' => '₹' . number_format($paise / 100, $paise % 100 === 0 ? 0 : 2),
                    'compare_formatted' => $cmpPaise > $paise ? '₹' . number_format($cmpPaise / 100, 0) : null,
                    'image' => $imgUrl,
                    'sizes' => array_slice($sizes, 0, 5),
                    'variants' => $variantOptions,
                    'url' => route('storefront.product', ['slug' => $vendor?->slug ?? '', 'productSlug' => $product->slug]),
                ];
            }
        }

        return [
            'is_demo' => $useDemo,
            'brand_name' => $vendor?->shop_name ?: ($demo['brand_name'] ?? 'AURORA ATELIER'),
            'settings' => $settings,
            'products' => $catalog,
        ];
    }
}
