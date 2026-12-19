<?php

namespace App\Services\Storefront\Themes;

use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Pagination\AbstractPaginator;

class TechGalaxyThemeService
{
    public function getManifest(): array
    {
        $path = base_path('themes/tech-galaxy/theme.json');
        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    }

    public function getDefaultSettings(): array
    {
        return [
            'eyebrow' => 'NEXT-GEN HARDWARE · FLAGSHIP STORE',
            'hero_headline' => 'THE FUTURE, WITHIN REACH.',
            'hero_subheadline' => 'Discover the technology that moves you forward.',
            'hero_cta_primary' => 'Explore Technology',
            'hero_cta_secondary' => 'Shop Bestsellers',
            'hero_image' => '',
            'story_kicker' => 'ENGINEERED FOR PRECISION',
            'story_heading' => 'Every contour built to perform.',
            'story_point_1_title' => 'Tactile Industrial Finish',
            'story_point_1_body' => 'Balanced proportions and crisp materials tuned for effortless everyday handling.',
            'story_point_2_title' => 'Calibrated Performance',
            'story_point_2_body' => 'Thoughtful architecture built to stay fast, cool, and dependable under load.',
            'story_point_3_title' => 'All-Day Readiness',
            'story_point_3_body' => 'Designed to move cleanly from desk setups to late-night commutes.',
            'deals_heading' => 'Selected Offers',
            'final_headline' => 'YOUR NEXT UPGRADE STARTS HERE.',
            'accent_color' => '#8B5CF6',
            'default_mode' => 'dark',
            'animation_intensity' => 'cinematic',
        ];
    }

    public function buildPayload(
        ?Vendor $vendor,
        array $config = [],
        mixed $realProducts = null,
        mixed $vendorCategories = null,
        mixed $vendorReviews = null,
        bool $forceDemo = false
    ): array {
        $defaults = $this->getDefaultSettings();
        $rawCustom = $config['theme_settings']['tech-galaxy'] ?? $config['tech-galaxy'] ?? [];
        if (!is_array($rawCustom)) {
            $rawCustom = [];
        }
        $settings = array_merge($defaults, array_filter($rawCustom, fn ($v) => $v !== null && $v !== ''));

        $accent = trim((string) ($settings['accent_color'] ?? '#8B5CF6'));
        $settings['accent_color'] = preg_match('/^#[0-9a-fA-F]{6}$/', $accent) ? $accent : '#8B5CF6';
        $settings['default_mode'] = in_array($settings['default_mode'] ?? 'dark', ['dark', 'light'], true)
            ? $settings['default_mode']
            : 'dark';
        $settings['animation_intensity'] = in_array($settings['animation_intensity'] ?? 'cinematic', ['cinematic', 'subtle', 'minimal'], true)
            ? $settings['animation_intensity']
            : 'cinematic';

        $realList = ($realProducts instanceof AbstractPaginator
            ? $realProducts->getCollection()
            : collect($realProducts ?? []))->values();

        $useDemo = $forceDemo || $realList->isEmpty();
        $catalog = [];

        if ($useDemo) {
            $samples = [
                ['id' => 'tg-01', 'title' => 'Aether Pro ANC Headphones', 'category' => 'Audio', 'category_slug' => 'audio', 'price' => 2499900, 'compare' => 2999900, 'desc' => 'Studio-tuned wireless acoustic flagship with precision spatial clarity and soft memory-foam cups.', 'specs' => ['Active Noise Cancellation', 'Bluetooth 5.3 Multi-point', '40h Playback']],
                ['id' => 'tg-02', 'title' => 'Helios X1 Smartphone 256GB', 'category' => 'Smartphones', 'category_slug' => 'smartphones', 'price' => 6499900, 'compare' => 7299900, 'desc' => 'Edge-to-edge OLED display with aerospace aluminum frame and low-light triple optics.', 'specs' => ['6.7" 120Hz LTPO OLED', '256GB Storage', 'Fast Charge']],
                ['id' => 'tg-03', 'title' => 'Orbit Titanium Watch Ultra', 'category' => 'Wearables', 'category_slug' => 'wearables', 'price' => 3199900, 'compare' => 0, 'desc' => 'Featherweight brushed chassis with sapphire crystal glass and continuous biometric tracking.', 'specs' => ['Sapphire Glass', 'GPS Dual-Band', 'Water Resistant']],
                ['id' => 'tg-04', 'title' => 'Vertex 14 Studio Laptop', 'category' => 'Laptops', 'category_slug' => 'laptops', 'price' => 11999900, 'compare' => 13499900, 'desc' => 'CNC-milled ultraportable workstation engineered for creative rendering and silent thermal flow.', 'specs' => ['14" Mini-LED Display', '16GB Unified Memory', '1TB NVMe SSD']],
                ['id' => 'tg-05', 'title' => 'Pulse Mechanical Deck 75%', 'category' => 'Accessories', 'category_slug' => 'accessories', 'price' => 899900, 'compare' => 1149900, 'desc' => 'Gasket-mounted aluminum wireless keyboard with crisp tactile switches and rotary dial.', 'specs' => ['Tri-Mode Wireless', 'Hot-Swappable PCB', 'Machined Alloy']],
                ['id' => 'tg-06', 'title' => 'Lumen 4K Pocket Cinema', 'category' => 'Cameras', 'category_slug' => 'cameras', 'price' => 4299900, 'compare' => 0, 'desc' => 'Stabilized compact sensor camera crafted for crisp handheld filmmaking anywhere.', 'specs' => ['4K 60fps HDR', '3-Axis Gimbal', 'USB-C Direct']],
            ];

            foreach ($samples as $idx => $s) {
                $paise = (int) $s['price'];
                $cmp = (int) $s['compare'];
                $catalog[] = [
                    'id' => $s['id'],
                    'numeric_id' => null,
                    'is_demo' => true,
                    'title' => $s['title'],
                    'category' => $s['category'],
                    'category_slug' => $s['category_slug'],
                    'price_paise' => $paise,
                    'compare_paise' => $cmp > $paise ? $cmp : 0,
                    'price_formatted' => '₹' . number_format($paise / 100, 0),
                    'compare_formatted' => $cmp > $paise ? '₹' . number_format($cmp / 100, 0) : null,
                    'has_sale' => $cmp > $paise,
                    'discount_pct' => $cmp > $paise ? (int) round((($cmp - $paise) / $cmp) * 100) : 0,
                    'in_stock' => true,
                    'stock_count' => 12,
                    'image' => '',
                    'icon_type' => $s['category_slug'],
                    'description' => $s['desc'],
                    'specs' => $s['specs'],
                    'rating' => 0,
                    'review_count' => 0,
                    'variant_id' => null,
                    'variants' => [],
                    'url' => '#tg-discovery',
                    'sales_count' => 0,
                    'sort_index' => $idx,
                ];
            }
        } else {
            foreach ($realList as $idx => $product) {
                /** @var Product $product */
                $variants = $product->variants ?? collect();
                $firstAvail = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
                $paise = (int) (($firstAvail && $firstAvail->price_override > 0) ? $firstAvail->price_override : $product->base_price);
                $cmpPaise = (int) ($product->compare_at_price ?? 0);
                $hasSale = $cmpPaise > $paise;

                $imgPath = $product->images?->first()?->path ?? null;
                $imgUrl = '';
                if ($imgPath) {
                    $imgUrl = (str_starts_with($imgPath, 'http') || str_starts_with($imgPath, '/'))
                        ? $imgPath
                        : asset('storage/' . ltrim($imgPath, '/'));
                }

                $totalStock = $variants->isNotEmpty()
                    ? (int) $variants->sum('stock')
                    : (int) ($product->total_stock ?? 0);

                $variantOptions = $variants->map(function ($v) use ($product) {
                    $label = collect([$v->size, $v->color, $v->title])
                        ->map(fn ($x) => trim((string) $x))
                        ->filter()
                        ->unique()
                        ->implode(' / ') ?: ($v->sku ?: 'Standard');
                    $vPaise = (int) ($v->price_override > 0 ? $v->price_override : $product->base_price);
                    return [
                        'id' => $v->id,
                        'label' => $label,
                        'stock' => (int) ($v->stock ?? 0),
                        'price_paise' => $vPaise,
                        'price_formatted' => '₹' . number_format($vPaise / 100, 0),
                    ];
                })->values()->all();

                $rawDesc = trim(strip_tags((string) ($product->short_description ?: $product->description ?: '')));
                $catName = trim((string) ($product->category?->name ?? 'Technology'));
                $catSlug = trim((string) ($product->category?->slug ?? 'technology'));

                $catalog[] = [
                    'id' => (string) $product->id,
                    'numeric_id' => $product->id,
                    'is_demo' => false,
                    'title' => (string) $product->title,
                    'category' => $catName,
                    'category_slug' => $catSlug,
                    'price_paise' => $paise,
                    'compare_paise' => $hasSale ? $cmpPaise : 0,
                    'price_formatted' => '₹' . number_format($paise / 100, 0),
                    'compare_formatted' => $hasSale ? '₹' . number_format($cmpPaise / 100, 0) : null,
                    'has_sale' => $hasSale,
                    'discount_pct' => $hasSale ? (int) round((($cmpPaise - $paise) / $cmpPaise) * 100) : 0,
                    'in_stock' => $totalStock > 0,
                    'stock_count' => $totalStock,
                    'image' => $imgUrl,
                    'icon_type' => $catSlug,
                    'description' => $rawDesc,
                    'specs' => [],
                    'rating' => round((float) ($product->average_rating ?? 0), 1),
                    'review_count' => (int) ($product->reviews_count ?? ($product->relationLoaded('reviews') ? $product->reviews->count() : 0)),
                    'variant_id' => $firstAvail?->id,
                    'variants' => $variantOptions,
                    'url' => route('storefront.product', ['slug' => $vendor?->slug ?? '', 'productSlug' => $product->slug]),
                    'sales_count' => (int) ($product->sales_count ?? 0),
                    'sort_index' => $idx,
                ];
            }
        }

        // Build Categories from real vendor categories or catalog fallback
        $categories = [];
        $catCol = collect($vendorCategories ?? []);
        if (!$useDemo && $catCol->isNotEmpty()) {
            foreach ($catCol->take(8) as $cat) {
                $sampleUrl = '';
                if (!empty($cat->sample_image)) {
                    $sampleUrl = (str_starts_with($cat->sample_image, 'http') || str_starts_with($cat->sample_image, '/'))
                        ? $cat->sample_image
                        : asset('storage/' . ltrim($cat->sample_image, '/'));
                }
                $categories[] = [
                    'name' => (string) $cat->name,
                    'slug' => (string) $cat->slug,
                    'count' => (int) ($cat->products_count ?? 0),
                    'image' => $sampleUrl,
                    'url' => $vendor ? route('storefront.collection', ['slug' => $vendor->slug, 'categorySlug' => $cat->slug]) : '#tg-discovery',
                ];
            }
        } else {
            $seen = [];
            foreach ($catalog as $item) {
                if (isset($seen[$item['category_slug']])) {
                    $seen[$item['category_slug']]['count']++;
                    continue;
                }
                $seen[$item['category_slug']] = [
                    'name' => $item['category'],
                    'slug' => $item['category_slug'],
                    'count' => 1,
                    'image' => $item['image'],
                    'url' => '#tg-discovery',
                ];
            }
            $categories = array_values($seen);
        }

        // Genuine discounted offers only (zero fake scarcity/countdowns)
        $deals = array_values(array_filter($catalog, fn ($p) => !empty($p['has_sale'])));
        $heroProduct = $catalog[0] ?? null;
        if (!empty($settings['hero_image']) && $heroProduct) {
            $heroProduct['hero_override_image'] = $settings['hero_image'];
        }

        $reviewsList = collect($vendorReviews ?? [])->take(3)->map(function ($r) {
            return [
                'author' => trim((string) ($r->user?->name ?? 'Verified Buyer')),
                'rating' => max(1, min(5, (int) ($r->rating ?? 5))),
                'comment' => trim(strip_tags((string) ($r->comment ?? $r->body ?? ''))),
                'product_title' => trim((string) ($r->product?->title ?? '')),
            ];
        })->filter(fn ($r) => $r['comment'] !== '')->values()->all();

        // Sort featured/bestsellers by real sales_count if present, preserving catalog order otherwise
        $featured = $catalog;
        usort($featured, fn ($a, $b) => ($b['sales_count'] <=> $a['sales_count']) ?: ($a['sort_index'] <=> $b['sort_index']));

        return [
            'is_demo' => $useDemo,
            'brand_name' => $vendor?->shop_name ?: 'Tech Galaxy',
            'vendor_logo' => $vendor?->logo_url ?? null,
            'vendor_city' => $vendor?->city ?? null,
            'settings' => $settings,
            'hero_product' => $heroProduct,
            'catalog' => $catalog,
            'featured' => array_slice($featured, 0, 5),
            'deals' => array_slice($deals, 0, 3),
            'categories' => $categories,
            'reviews' => $reviewsList,
        ];
    }
}
