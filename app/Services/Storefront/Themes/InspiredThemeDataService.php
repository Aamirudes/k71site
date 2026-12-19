<?php

namespace App\Services\Storefront\Themes;

use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Pagination\AbstractPaginator;

/**
 * Pure data adapter for K71 Marketplace themes inspired by flagship studio/e-commerce designs.
 * Contains zero visual/template logic so every theme renders a completely independent UI.
 */
class InspiredThemeDataService
{
    public function build(
        string $themeId,
        ?Vendor $vendor,
        array $config = [],
        mixed $realProducts = null,
        mixed $vendorCategories = null,
        bool $forceDemo = false,
        array $defaults = [],
        array $demoItems = []
    ): array {
        $rawCustom = $config['theme_settings'][$themeId] ?? $config[$themeId] ?? [];
        if (!is_array($rawCustom)) {
            $rawCustom = [];
        }
        $settings = array_merge($defaults, array_filter($rawCustom, fn ($v) => $v !== null && $v !== ''));

        $realList = ($realProducts instanceof AbstractPaginator
            ? $realProducts->getCollection()
            : collect($realProducts ?? []))->values();

        $useDemo = $forceDemo || $realList->isEmpty();
        $catalog = [];

        if ($useDemo) {
            foreach ($demoItems as $idx => $s) {
                $price = (int) ($s['price'] ?? 199900);
                $cmp = (int) ($s['compare'] ?? 0);
                $hasSale = $cmp > $price;
                $disc = $hasSale ? (int) round((($cmp - $price) / $cmp) * 100) : 0;
                $catalog[] = [
                    'id' => $themeId . '-' . ($idx + 1),
                    'numeric_id' => null,
                    'variant_id' => null,
                    'is_demo' => true,
                    'title' => (string) ($s['title'] ?? 'Featured Product'),
                    'category' => (string) ($s['cat'] ?? 'Collection'),
                    'category_slug' => (string) ($s['slug'] ?? 'collection'),
                    'price_paise' => $price,
                    'price_formatted' => '₹' . number_format($price / 100, 0),
                    'compare_formatted' => $hasSale ? '₹' . number_format($cmp / 100, 0) : '',
                    'discount_pct' => $disc,
                    'has_sale' => $hasSale,
                    'image' => '',
                    'tone' => (string) ($s['tone'] ?? '#222222'),
                    'url' => '#catalog',
                    'in_stock' => true,
                    'sku' => strtoupper($themeId) . '-0' . ($idx + 1),
                    'description' => (string) ($s['desc'] ?? 'Carefully crafted and ready to ship from our studio.'),
                ];
            }
        } else {
            $tones = ['#1E293B', '#334155', '#475569', '#292524', '#3F3F46', '#1F2937', '#27272A', '#312E81'];
            foreach ($realList as $idx => $product) {
                /** @var Product $product */
                $variants = $product->variants ?? collect();
                $firstAvail = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
                $paise = (int) (($firstAvail && $firstAvail->price_override > 0) ? $firstAvail->price_override : $product->base_price);
                $cmpPaise = (int) ($product->compare_at_price ?? 0);
                $hasSale = $cmpPaise > $paise;
                $disc = $hasSale ? (int) round((($cmpPaise - $paise) / $cmpPaise) * 100) : 0;

                $imgPath = $product->images?->first()?->path ?? null;
                $imgUrl = '';
                if ($imgPath) {
                    $imgUrl = (str_starts_with($imgPath, 'http') || str_starts_with($imgPath, '/'))
                        ? $imgPath
                        : '/storage/' . ltrim($imgPath, '/');
                }

                $url = $vendor
                    ? route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $product->slug])
                    : '#catalog';

                $catalog[] = [
                    'id' => (string) $product->id,
                    'numeric_id' => $product->id,
                    'variant_id' => $firstAvail?->id,
                    'is_demo' => false,
                    'title' => (string) $product->title,
                    'category' => (string) ($product->category?->name ?? 'Collection'),
                    'category_slug' => (string) ($product->category?->slug ?? 'all'),
                    'price_paise' => $paise,
                    'price_formatted' => '₹' . number_format($paise / 100, 0),
                    'compare_formatted' => $hasSale ? '₹' . number_format($cmpPaise / 100, 0) : '',
                    'discount_pct' => $disc,
                    'has_sale' => $hasSale,
                    'image' => $imgUrl,
                    'tone' => $tones[$idx % count($tones)],
                    'url' => $url,
                    'in_stock' => $variants->isEmpty() ? true : ($firstAvail ? ((int) ($firstAvail->stock ?? 0) > 0) : false),
                    'sku' => (string) ($product->sku ?? ('SKU-' . $product->id)),
                    'description' => (string) ($product->description ?? ''),
                ];
            }
        }

        $categories = [];
        $realCats = collect($vendorCategories ?? [])->filter(fn ($c) => is_object($c) && !empty($c->name))->values();
        if ($realCats->isNotEmpty()) {
            foreach ($realCats->take(8) as $idx => $cat) {
                $match = collect($catalog)->first(fn ($p) => strtolower($p['category_slug']) === strtolower((string) $cat->slug) && !empty($p['image']));
                $categories[] = [
                    'name' => (string) $cat->name,
                    'slug' => (string) $cat->slug,
                    'image' => $match['image'] ?? ($catalog[$idx % max(1, count($catalog))]['image'] ?? ''),
                    'tone' => $catalog[$idx % max(1, count($catalog))]['tone'] ?? '#333333',
                ];
            }
        } else {
            $seen = [];
            foreach ($catalog as $p) {
                if (isset($seen[$p['category_slug']])) continue;
                $seen[$p['category_slug']] = true;
                $categories[] = [
                    'name' => $p['category'],
                    'slug' => $p['category_slug'],
                    'image' => $p['image'],
                    'tone' => $p['tone'],
                ];
                if (count($categories) >= 6) break;
            }
        }

        $bagCount = 0;
        if (auth()->check()) {
            $bagCount = (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity');
        } elseif (session()->has('guest_cart')) {
            $bagCount = (int) collect(session('guest_cart', []))->sum('quantity');
        }

        return [
            'settings' => $settings,
            'catalog' => $catalog,
            'categories' => $categories,
            'brand_name' => $vendor?->store_name ?: ($vendor?->name ?: ucfirst($themeId) . ' Store'),
            'store_url' => $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '#top',
            'bag_count' => $bagCount,
            'is_demo' => $useDemo,
        ];
    }

    public function buildProductPayload(Vendor $vendor, Product $product, string $themeId, array $config = []): array
    {
        $imgs = $product->images?->map(fn ($i) => (str_starts_with($i->path, 'http') || str_starts_with($i->path, '/')) ? $i->path : asset('storage/' . ltrim($i->path, '/')))->values()->all() ?? [];
        $variants = $product->variants ?? collect();
        $first = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
        $paise = (int) (($first && $first->price_override > 0) ? $first->price_override : $product->base_price);
        $cmp = (int) ($product->compare_at_price ?? 0);
        $hasSale = $cmp > $paise;
        $disc = $hasSale ? (int) round((($cmp - $paise) / $cmp) * 100) : 0;

        $bagCount = auth()->check()
            ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
            : (int) collect(session('guest_cart', []))->sum('quantity');

        return [
            'brand_name' => $vendor->store_name ?: ($vendor->name ?: ucfirst($themeId)),
            'store_url' => route('storefront.show', ['slug' => $vendor->slug]),
            'imgs' => $imgs,
            'variants' => $variants,
            'first_variant' => $first,
            'price_paise' => $paise,
            'price_formatted' => '₹' . number_format($paise / 100, 0),
            'compare_formatted' => $hasSale ? '₹' . number_format($cmp / 100, 0) : '',
            'has_sale' => $hasSale,
            'discount_pct' => $disc,
            'bag_count' => $bagCount,
            'settings' => is_array($config['theme_settings'][$themeId] ?? null) ? $config['theme_settings'][$themeId] : [],
        ];
    }
}
