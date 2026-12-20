<?php

namespace App\Services\Storefront\Themes;

use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Pagination\AbstractPaginator;

class AtelierMotionThemeService
{
    public function getManifest(): array
    {
        $path = base_path('themes/atelier-motion/theme.json');
        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    }

    public function getDefaultSettings(): array
    {
        return [
            'eyebrow' => 'COLLECTION 02 · IN MOTION',
            'hero_headline' => 'DRESSED IN MOTION.',
            'hero_subtitle' => 'New silhouettes. New perspectives. Your next statement.',
            'hero_cta_primary' => 'EXPLORE THE COLLECTION',
            'hero_cta_secondary' => 'DISCOVER NEW ARRIVALS',
            'hero_image' => '',
            'campaign_image' => '',
            'runway_title' => 'THE SILHOUETTE STUDY',
            'runway_caption' => 'Sculpted drape, quiet proportion, and movement captured between frames.',
            'detail_heading' => 'FORM, SURFACE, PROPORTION.',
            'detail_caption' => 'Explore visual studies from the collection where finish, cut, and balance lead every piece.',
            'style_with_heading' => 'STYLE WITH',
            'final_headline' => 'MAKE EVERY ENTRANCE YOURS.',
            'final_subtitle' => 'Explore the latest collection.',
            'final_cta' => 'SHOP THE COLLECTION',
            'accent_oxblood' => '#6E1F2A',
            'default_mode' => 'light',
            'animation_intensity' => 'cinematic',
        ];
    }

    public function buildPayload(
        ?Vendor $vendor,
        array $config = [],
        mixed $realProducts = null,
        mixed $vendorCategories = null,
        bool $forceDemo = false
    ): array {
        $defaults = $this->getDefaultSettings();
        $rawCustom = $config['theme_settings']['atelier-motion'] ?? $config['atelier-motion'] ?? [];
        if (!is_array($rawCustom)) {
            $rawCustom = [];
        }

        $settings = array_merge($defaults, array_filter($rawCustom, fn ($v) => $v !== null && $v !== ''));
        $settings['accent_oxblood'] = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($settings['accent_oxblood'] ?? ''))
            ? strtoupper($settings['accent_oxblood'])
            : '#6E1F2A';
        $settings['default_mode'] = in_array($settings['default_mode'] ?? 'light', ['light', 'dark'], true)
            ? $settings['default_mode']
            : 'light';
        $settings['animation_intensity'] = in_array($settings['animation_intensity'] ?? 'cinematic', ['cinematic', 'subtle', 'minimal'], true)
            ? $settings['animation_intensity']
            : 'cinematic';

        $realList = ($realProducts instanceof AbstractPaginator
            ? $realProducts->getCollection()
            : collect($realProducts ?? []))->values();

        $useDemo = $forceDemo || $realList->isEmpty();
        $catalog = [];
        $allSizes = [];
        $allColors = [];

        if ($useDemo) {
            $samples = [
                ['id' => 'am-01', 'title' => 'Sculpted Wool Overcoat', 'price' => 1490000, 'compare' => 1890000, 'cat' => 'Outerwear', 'slug' => 'outerwear', 'sizes' => ['XS', 'S', 'M', 'L'], 'colors' => ['Espresso', 'Ivory'], 'tone' => '#3B3028'],
                ['id' => 'am-02', 'title' => 'Bias-Cut Satin Column Dress', 'price' => 890000, 'compare' => 0, 'cat' => 'Women', 'slug' => 'women', 'sizes' => ['XS', 'S', 'M'], 'colors' => ['Oxblood', 'Ink'], 'tone' => '#6E1F2A'],
                ['id' => 'am-03', 'title' => 'Relaxed Pleated Tailored Trouser', 'price' => 560000, 'compare' => 720000, 'cat' => 'Contemporary', 'slug' => 'contemporary', 'sizes' => ['S', 'M', 'L', 'XL'], 'colors' => ['Stone', 'Black'], 'tone' => '#B7ADA2'],
                ['id' => 'am-04', 'title' => 'Architectural Draped Trench', 'price' => 1280000, 'compare' => 0, 'cat' => 'New Arrivals', 'slug' => 'new-arrivals', 'sizes' => ['S', 'M', 'L'], 'colors' => ['Sand'], 'tone' => '#9E8E7E'],
                ['id' => 'am-05', 'title' => 'Square-Toe Leather Boot', 'price' => 940000, 'compare' => 1190000, 'cat' => 'Footwear', 'slug' => 'footwear', 'sizes' => ['UK 6', 'UK 7', 'UK 8', 'UK 9'], 'colors' => ['Ink'], 'tone' => '#24201E'],
                ['id' => 'am-06', 'title' => 'Structured Atelier Tote', 'price' => 760000, 'compare' => 0, 'cat' => 'Accessories', 'slug' => 'accessories', 'sizes' => ['OS'], 'colors' => ['Oxblood', 'Espresso'], 'tone' => '#4E3932'],
                ['id' => 'am-07', 'title' => 'Cropped Bouclé Jacket', 'price' => 820000, 'compare' => 980000, 'cat' => 'Women', 'slug' => 'women', 'sizes' => ['XS', 'S', 'M', 'L'], 'colors' => ['Ivory'], 'tone' => '#D4CCC0'],
                ['id' => 'am-08', 'title' => 'Oversized Heavyweight Shirt', 'price' => 420000, 'compare' => 0, 'cat' => 'Men', 'slug' => 'men', 'sizes' => ['M', 'L', 'XL'], 'colors' => ['Chalk', 'Ink'], 'tone' => '#847E78'],
            ];

            foreach ($samples as $s) {
                foreach ($s['sizes'] as $sz) { $allSizes[$sz] = $sz; }
                foreach ($s['colors'] as $cl) { $allColors[$cl] = $cl; }
                $hasSale = $s['compare'] > $s['price'];
                $catalog[] = [
                    'id' => $s['id'],
                    'numeric_id' => null,
                    'variant_id' => null,
                    'has_multiple_variants' => count($s['sizes']) > 1,
                    'is_demo' => true,
                    'title' => $s['title'],
                    'category' => $s['cat'],
                    'category_slug' => $s['slug'],
                    'price_paise' => $s['price'],
                    'price_formatted' => '₹' . number_format($s['price'] / 100, 0),
                    'compare_formatted' => $hasSale ? '₹' . number_format($s['compare'] / 100, 0) : '',
                    'has_sale' => $hasSale,
                    'discount_pct' => $hasSale ? (int) round((($s['compare'] - $s['price']) / $s['compare']) * 100) : 0,
                    'image' => '',
                    'tone' => $s['tone'],
                    'sizes' => $s['sizes'],
                    'colors' => $s['colors'],
                    'url' => '#am-shop',
                    'in_stock' => true,
                    'rating' => null,
                    'review_count' => 0,
                ];
            }
        } else {
            $tones = ['#261F1A', '#6E1F2A', '#B7ADA2', '#4E3932', '#3B3028', '#847E78'];
            foreach ($realList as $idx => $product) {
                /** @var Product $product */
                $variants = $product->variants ?? collect();
                $firstAvail = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
                $paise = (int) (($firstAvail && $firstAvail->price_override > 0) ? $firstAvail->price_override : $product->base_price);
                $cmpPaise = (int) ($product->compare_at_price ?? 0);
                $hasSale = $cmpPaise > $paise;
                $sizes = $variants->pluck('size')->filter()->unique()->values()->all();
                $colors = $variants->pluck('color')->filter()->unique()->values()->all();
                foreach ($sizes as $sz) { $allSizes[$sz] = $sz; }
                foreach ($colors as $cl) { $allColors[$cl] = $cl; }

                $imgPath = $product->images?->first()?->path ?? null;
                $imgUrl = '';
                if ($imgPath) {
                    $imgUrl = (str_starts_with($imgPath, 'http') || str_starts_with($imgPath, '/'))
                        ? $imgPath
                        : '/storage/' . ltrim($imgPath, '/');
                }

                $inStock = $variants->isNotEmpty()
                    ? $variants->sum('stock') > 0
                    : ((int) ($product->total_stock ?? 0) > 0 || $product->total_stock === null);

                $approved = $product->relationLoaded('reviews')
                    ? $product->reviews->where('is_approved', true)
                    : collect();
                $revCount = $approved->count();

                $catalog[] = [
                    'id' => (string) $product->id,
                    'numeric_id' => $product->id,
                    'variant_id' => $firstAvail?->id,
                    'has_multiple_variants' => $variants->count() > 1,
                    'is_demo' => false,
                    'title' => (string) $product->title,
                    'category' => (string) ($product->category?->name ?? 'Collection'),
                    'category_slug' => (string) ($product->category?->slug ?? 'collection'),
                    'price_paise' => $paise,
                    'price_formatted' => '₹' . number_format($paise / 100, 0),
                    'compare_formatted' => $hasSale ? '₹' . number_format($cmpPaise / 100, 0) : '',
                    'has_sale' => $hasSale,
                    'discount_pct' => $hasSale ? (int) round((($cmpPaise - $paise) / $cmpPaise) * 100) : 0,
                    'image' => $imgUrl,
                    'tone' => $tones[$idx % count($tones)],
                    'sizes' => $sizes,
                    'colors' => $colors,
                    'url' => $vendor
                        ? route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $product->slug])
                        : '#am-shop',
                    'in_stock' => $inStock,
                    'rating' => $revCount > 0 ? round((float) $approved->avg('rating'), 1) : null,
                    'review_count' => $revCount,
                ];
            }
        }

        // Only configured categories (never invent empty categories when vendor has real ones)
        $categories = [];
        $realCats = collect($vendorCategories ?? [])->filter(fn ($c) => is_object($c) && !empty($c->name))->values();
        if ($realCats->isNotEmpty()) {
            foreach ($realCats->take(8) as $idx => $cat) {
                $match = collect($catalog)->first(fn ($p) => strtolower($p['category_slug']) === strtolower((string) $cat->slug) && !empty($p['image']));
                $categories[] = [
                    'name' => (string) $cat->name,
                    'slug' => (string) $cat->slug,
                    'image' => $match['image'] ?? ($catalog[$idx % max(1, count($catalog))]['image'] ?? ''),
                    'tone' => $catalog[$idx % max(1, count($catalog))]['tone'] ?? '#3B3028',
                ];
            }
        } elseif ($useDemo) {
            foreach ([
                ['name' => 'Women', 'slug' => 'women', 'tone' => '#6E1F2A'],
                ['name' => 'Men', 'slug' => 'men', 'tone' => '#261F1A'],
                ['name' => 'Footwear', 'slug' => 'footwear', 'tone' => '#4E3932'],
                ['name' => 'Accessories', 'slug' => 'accessories', 'tone' => '#9E8E7E'],
            ] as $c) {
                $categories[] = array_merge($c, ['image' => '']);
            }
        }

        return [
            'settings' => $settings,
            'catalog' => $catalog,
            'categories' => $categories,
            'sizes' => array_values($allSizes),
            'colors' => array_values($allColors),
            'is_demo' => $useDemo,
        ];
    }
}
