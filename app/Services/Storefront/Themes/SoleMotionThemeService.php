<?php

namespace App\Services\Storefront\Themes;

use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Pagination\AbstractPaginator;

class SoleMotionThemeService
{
    public function getManifest(): array
    {
        $path = base_path('themes/sole-motion/theme.json');
        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    }

    public function getDefaultSettings(): array
    {
        return [
            'eyebrow' => 'LAB 03 · FOOTWEAR EXHIBITION',
            'hero_headline' => 'BUILT TO MOVE.',
            'hero_subtitle' => 'Discover your next step.',
            'hero_cta_primary' => 'EXPLORE FOOTWEAR',
            'hero_cta_secondary' => 'SHOP NEW ARRIVALS',
            'hero_image' => '',
            'anatomy_headline' => 'EVERY DETAIL HAS A PURPOSE.',
            'sole_lab_headline' => 'THE SOLE LAB.',
            'drop_headline' => 'THE NEXT DROP STARTS HERE.',
            'final_headline' => 'MAKE EVERY STEP COUNT.',
            'final_subtitle' => 'Find the pair that moves with you.',
            'final_cta' => 'SHOP ALL FOOTWEAR',
            'accent_lime' => '#D4FF2B',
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
        $rawCustom = $config['theme_settings']['sole-motion'] ?? $config['sole-motion'] ?? [];
        if (!is_array($rawCustom)) {
            $rawCustom = [];
        }

        $settings = array_merge($defaults, array_filter($rawCustom, fn ($v) => $v !== null && $v !== ''));
        $settings['accent_lime'] = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($settings['accent_lime'] ?? ''))
            ? strtoupper($settings['accent_lime'])
            : '#D4FF2B';
        $settings['animation_intensity'] = in_array($settings['animation_intensity'] ?? 'cinematic', ['cinematic', 'subtle', 'minimal'], true)
            ? $settings['animation_intensity']
            : 'cinematic';

        $realList = ($realProducts instanceof AbstractPaginator
            ? $realProducts->getCollection()
            : collect($realProducts ?? []))->values();

        $useDemo = $forceDemo || $realList->isEmpty();
        $catalog = [];
        $allSizes = [];

        if ($useDemo) {
            $samples = [
                ['id' => 'sm-01', 'title' => 'Vector Carbon Runner', 'price' => 899900, 'compare' => 1199900, 'cat' => 'Running', 'slug' => 'running', 'sizes' => ['UK 7', 'UK 8', 'UK 9', 'UK 10'], 'sku' => 'SM-RN-01'],
                ['id' => 'sm-02', 'title' => 'Concrete High Trainer', 'price' => 649900, 'compare' => 0, 'cat' => 'Lifestyle', 'slug' => 'lifestyle', 'sizes' => ['UK 6', 'UK 7', 'UK 8', 'UK 9'], 'sku' => 'SM-LF-02'],
                ['id' => 'sm-03', 'title' => 'Court Apex Mid', 'price' => 799900, 'compare' => 949900, 'cat' => 'Basketball', 'slug' => 'basketball', 'sizes' => ['UK 8', 'UK 9', 'UK 10', 'UK 11'], 'sku' => 'SM-BK-03'],
                ['id' => 'sm-04', 'title' => 'Ridge Trail Boot', 'price' => 949900, 'compare' => 0, 'cat' => 'Boots', 'slug' => 'boots', 'sizes' => ['UK 7', 'UK 8', 'UK 9'], 'sku' => 'SM-BT-04'],
                ['id' => 'sm-05', 'title' => 'Chassis Recovery Slide', 'price' => 249900, 'compare' => 329900, 'cat' => 'Slides', 'slug' => 'slides', 'sizes' => ['UK 6', 'UK 7', 'UK 8', 'UK 9', 'UK 10'], 'sku' => 'SM-SL-05'],
                ['id' => 'sm-06', 'title' => 'Titanium Low Casual', 'price' => 529900, 'compare' => 0, 'cat' => 'Casual', 'slug' => 'casual', 'sizes' => ['UK 7', 'UK 8', 'UK 9'], 'sku' => 'SM-CS-06'],
                ['id' => 'sm-07', 'title' => 'Velocity Turf Boot', 'price' => 689900, 'compare' => 849900, 'cat' => 'Training', 'slug' => 'training', 'sizes' => ['UK 7', 'UK 8', 'UK 9', 'UK 10'], 'sku' => 'SM-TR-07'],
                ['id' => 'sm-08', 'title' => 'Monolith Street Sneaker', 'price' => 729900, 'compare' => 0, 'cat' => 'Lifestyle', 'slug' => 'lifestyle', 'sizes' => ['UK 6', 'UK 7', 'UK 8', 'UK 9'], 'sku' => 'SM-LF-08'],
            ];
            foreach ($samples as $s) {
                foreach ($s['sizes'] as $sz) { $allSizes[$sz] = $sz; }
                $hasSale = $s['compare'] > $s['price'];
                $catalog[] = [
                    'id' => $s['id'],
                    'numeric_id' => null,
                    'variant_id' => null,
                    'is_demo' => true,
                    'title' => $s['title'],
                    'category' => $s['cat'],
                    'category_slug' => $s['slug'],
                    'sku' => $s['sku'],
                    'price_paise' => $s['price'],
                    'price_formatted' => '₹' . number_format($s['price'] / 100, 0),
                    'compare_formatted' => $hasSale ? '₹' . number_format($s['compare'] / 100, 0) : '',
                    'has_sale' => $hasSale,
                    'discount_pct' => $hasSale ? (int) round((($s['compare'] - $s['price']) / $s['compare']) * 100) : 0,
                    'image' => '',
                    'sizes' => $s['sizes'],
                    'url' => '#sm-wall',
                    'in_stock' => true,
                    'rating' => null,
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
                $sizes = $variants->pluck('size')->filter()->unique()->values()->all();
                foreach ($sizes as $sz) { $allSizes[$sz] = $sz; }

                $imgPath = $product->images?->first()?->path ?? null;
                $imgUrl = $imgPath
                    ? ((str_starts_with($imgPath, 'http') || str_starts_with($imgPath, '/')) ? $imgPath : '/storage/' . ltrim($imgPath, '/'))
                    : '';

                $inStock = $variants->isNotEmpty()
                    ? $variants->sum('stock') > 0
                    : ((int) ($product->total_stock ?? 0) > 0 || $product->total_stock === null);

                $approved = $product->relationLoaded('reviews')
                    ? $product->reviews->where('is_approved', true)
                    : collect();

                $catalog[] = [
                    'id' => (string) $product->id,
                    'numeric_id' => $product->id,
                    'variant_id' => $firstAvail?->id,
                    'is_demo' => false,
                    'title' => (string) $product->title,
                    'category' => (string) ($product->category?->name ?? 'Footwear'),
                    'category_slug' => (string) ($product->category?->slug ?? 'footwear'),
                    'sku' => (string) ($product->sku ?: ('SM-' . str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT))),
                    'price_paise' => $paise,
                    'price_formatted' => '₹' . number_format($paise / 100, 0),
                    'compare_formatted' => $hasSale ? '₹' . number_format($cmpPaise / 100, 0) : '',
                    'has_sale' => $hasSale,
                    'discount_pct' => $hasSale ? (int) round((($cmpPaise - $paise) / $cmpPaise) * 100) : 0,
                    'image' => $imgUrl,
                    'sizes' => $sizes,
                    'url' => $vendor
                        ? route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $product->slug])
                        : '#sm-wall',
                    'in_stock' => $inStock,
                    'rating' => $approved->isNotEmpty() ? round((float) $approved->avg('rating'), 1) : null,
                ];
            }
        }

        // Only real configured categories when vendor has real data
        $categories = [];
        $realCats = collect($vendorCategories ?? [])->filter(fn ($c) => is_object($c) && !empty($c->name))->values();
        if ($realCats->isNotEmpty()) {
            foreach ($realCats->take(6) as $idx => $cat) {
                $match = collect($catalog)->first(fn ($p) => strtolower($p['category_slug']) === strtolower((string) $cat->slug) && !empty($p['image']));
                $categories[] = [
                    'name' => (string) $cat->name,
                    'slug' => (string) $cat->slug,
                    'image' => $match['image'] ?? ($catalog[$idx % max(1, count($catalog))]['image'] ?? ''),
                ];
            }
        } elseif ($useDemo) {
            foreach (['Running', 'Lifestyle', 'Basketball', 'Boots'] as $name) {
                $categories[] = ['name' => $name, 'slug' => strtolower($name), 'image' => ''];
            }
        }

        return [
            'settings' => $settings,
            'catalog' => $catalog,
            'categories' => $categories,
            'sizes' => array_values($allSizes),
            'is_demo' => $useDemo,
        ];
    }
}
