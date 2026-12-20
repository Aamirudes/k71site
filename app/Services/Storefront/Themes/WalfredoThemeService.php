<?php

namespace App\Services\Storefront\Themes;

use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Pagination\AbstractPaginator;

class WalfredoThemeService
{
    public function getManifest(): array
    {
        $path = base_path('themes/walfredo/theme.json');
        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    }

    public function getDefaultSettings(): array
    {
        return [
            'hero_kicker' => 'Street-inspired',
            'hero_line_1' => 'HAND-CRAFTED',
            'hero_pop_word' => 'KICKS',
            'hero_subtitle' => 'Sneakers from ₹1,499 & boots from ₹2,999, built for everyday miles and bold silhouettes.',
            'hero_cta_primary' => 'Shop the drops',
            'hero_cta_secondary' => 'Explore sizes',
            'hero_artwork_image' => '/themes/walfredo/assets/hero-mural.webp',
            'story_banner_image' => '/themes/walfredo/assets/story-banner.webp',
            'footer_mural_image' => '/themes/walfredo/assets/footer-mural.webp',
            'accent_coral' => '#FF5A4A',
            'accent_yellow' => '#FDC902',
            'night_bg' => '#080E28',
            'sky_band' => '#AEE5F6',
            'sky_heading' => 'Get the drop, in your size & colorway',
            'sky_subtitle' => 'Limited-batch silhouettes released weekly with cushioned soles and stitched uppers.',
            'story_heading' => 'Every sole, built by hand.',
            'story_body' => 'Each pair is pattern-cut, lasted, and test-worn across city pavement before it ever reaches the shelf.',
            'story_signature' => 'K71 Sole Lab',
            'trust_1_title' => 'Picked by hand.',
            'trust_1_body' => 'We test every upper, lace, and sole compound before a colorway goes live.',
            'trust_2_title' => 'Built by our crew.',
            'trust_2_body' => 'Quality-checked in small batches for true-to-size comfort from day one.',
            'trust_3_title' => 'Out the door fast. →',
            'trust_3_body' => 'Most orders dispatch within 24–48 hours with tracked doorstep delivery.',
            'trust_4_title' => 'We want you happy. →',
            'trust_4_body' => 'Wrong fit? Easy size exchanges and hassle-free returns within 14 days.',
            'newsletter_heading' => 'New drops and offers.',
            'footer_tagline' => 'Bold illustrated footwear drops, engineered for daily comfort.',
            'instagram_handle' => '@k71footwear',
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
        $rawCustom = $config['theme_settings']['walfredo'] ?? $config['walfredo'] ?? [];
        if (!is_array($rawCustom)) {
            $rawCustom = [];
        }

        $settings = array_merge($defaults, array_filter($rawCustom, fn ($v) => $v !== null && $v !== ''));
        foreach ([
            'accent_coral' => '#FF5A4A',
            'accent_yellow' => '#FDC902',
            'night_bg' => '#080E28',
            'sky_band' => '#AEE5F6',
        ] as $key => $fallback) {
            $settings[$key] = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($settings[$key] ?? ''))
                ? strtoupper($settings[$key])
                : $fallback;
        }

        $realList = ($realProducts instanceof AbstractPaginator
            ? $realProducts->getCollection()
            : collect($realProducts ?? []))->values();

        $useDemo = $forceDemo || $realList->isEmpty();
        $catalog = [];

        $cardBgs = ['#3BB2DE', '#572390', '#115D8D', '#9DF2FF', '#FF9F43', '#1E7F5C', '#E84393', '#FDC902'];

        if ($useDemo) {
            $samples = [
                ['id' => 'wf-01', 'title' => 'Comet High-Top', 'price' => 349900, 'compare' => 499900, 'cat' => 'Sneakers', 'cat_slug' => 'sneakers'],
                ['id' => 'wf-02', 'title' => 'Franken Court Low', 'price' => 279900, 'compare' => 399900, 'cat' => 'Court', 'cat_slug' => 'court'],
                ['id' => 'wf-03', 'title' => 'Cloud Runner 92', 'price' => 319900, 'compare' => 459900, 'cat' => 'Running', 'cat_slug' => 'running'],
                ['id' => 'wf-04', 'title' => 'Skywave Slip-On', 'price' => 189900, 'compare' => 269900, 'cat' => 'Casual', 'cat_slug' => 'casual'],
                ['id' => 'wf-05', 'title' => 'Groove Retro Trainer', 'price' => 299900, 'compare' => 429900, 'cat' => 'Sneakers', 'cat_slug' => 'sneakers'],
                ['id' => 'wf-06', 'title' => 'Llama Suede Boot', 'price' => 449900, 'compare' => 599900, 'cat' => 'Boots', 'cat_slug' => 'boots'],
                ['id' => 'wf-07', 'title' => 'Simple Canvas Skate', 'price' => 149900, 'compare' => 229900, 'cat' => 'Skate', 'cat_slug' => 'skate'],
                ['id' => 'wf-08', 'title' => 'Coil Trail Hiker', 'price' => 389900, 'compare' => 549900, 'cat' => 'Trail', 'cat_slug' => 'trail'],
            ];

            foreach ($samples as $idx => $s) {
                $discount = $s['compare'] > $s['price']
                    ? (int) round((($s['compare'] - $s['price']) / $s['compare']) * 100)
                    : 0;
                $catalog[] = [
                    'id' => $s['id'],
                    'numeric_id' => null,
                    'variant_id' => null,
                    'is_demo' => true,
                    'title' => $s['title'],
                    'category' => $s['cat'],
                    'category_slug' => $s['cat_slug'],
                    'price_formatted' => '₹' . number_format($s['price'] / 100, 0),
                    'compare_formatted' => '₹' . number_format($s['compare'] / 100, 0),
                    'discount_pct' => $discount,
                    'has_sale' => $discount > 0,
                    'image' => '/themes/walfredo/assets/card-' . ($idx + 1) . '.webp',
                    'card_bg' => $cardBgs[$idx % count($cardBgs)],
                    'url' => '#wf-drops',
                    'in_stock' => true,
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
                $discount = $hasSale ? (int) round((($cmpPaise - $paise) / $cmpPaise) * 100) : 0;

                $imgPath = $product->images?->first()?->path ?? null;
                $imgUrl = '';
                if ($imgPath) {
                    $imgUrl = (str_starts_with($imgPath, 'http') || str_starts_with($imgPath, '/'))
                        ? $imgPath
                        : '/storage/' . ltrim($imgPath, '/');
                }

                $url = $vendor
                    ? route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $product->slug])
                    : '#wf-drops';

                $catalog[] = [
                    'id' => (string) $product->id,
                    'numeric_id' => $product->id,
                    'variant_id' => $firstAvail?->id,
                    'is_demo' => false,
                    'title' => (string) $product->title,
                    'category' => (string) ($product->category?->name ?? 'Footwear'),
                    'category_slug' => (string) ($product->category?->slug ?? 'footwear'),
                    'price_formatted' => '₹' . number_format($paise / 100, 0),
                    'compare_formatted' => $hasSale ? '₹' . number_format($cmpPaise / 100, 0) : '',
                    'discount_pct' => $discount,
                    'has_sale' => $hasSale,
                    'image' => $imgUrl,
                    'card_bg' => $cardBgs[$idx % count($cardBgs)],
                    'url' => $url,
                    'in_stock' => $variants->isEmpty() ? true : ($firstAvail ? ((int) ($firstAvail->stock ?? 0) > 0) : false),
                ];
            }
        }

        return [
            'settings' => $settings,
            'catalog' => $catalog,
            'sizes' => ['UK 6', 'UK 7', 'UK 8', 'UK 9', 'UK 10', 'UK 11'],
            'trust_cards' => [
                ['bg' => '#FFD8B1', 'title' => $settings['trust_1_title'], 'body' => $settings['trust_1_body'], 'img' => '/themes/walfredo/assets/trust-1.webp', 'svg' => ''],
                ['bg' => '#B5EAFA', 'title' => $settings['trust_2_title'], 'body' => $settings['trust_2_body'], 'img' => '', 'svg' => 'brush'],
                ['bg' => '#FFD1DF', 'title' => $settings['trust_3_title'], 'body' => $settings['trust_3_body'], 'img' => '', 'svg' => 'box'],
                ['bg' => '#D6EAB2', 'title' => $settings['trust_4_title'], 'body' => $settings['trust_4_body'], 'img' => '', 'svg' => 'spark'],
            ],
            'is_demo' => $useDemo,
        ];
    }
}
