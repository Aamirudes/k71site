<?php

namespace App\Services\Storefront\Themes;

use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Pagination\AbstractPaginator;

class LibasThemeService
{
    public function getManifest(): array
    {
        $path = base_path('themes/libas/theme.json');
        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    }

    public function getDefaultSettings(): array
    {
        return [
            'flash_bar_enabled' => true,
            'flash_bar_text' => 'Flash Sale Ends In',
            'hero_badge' => 'END OF SEASON',
            'hero_headline' => 'SALE',
            'hero_discount' => 'UP TO 70% OFF',
            'hero_cta' => 'SHOP NOW',
            'hero_banner_image' => '',
            'coupon_strip_1' => 'BUY FOR MIN. ₹2499, GET FLAT ₹100 OFF | CODE: SALE100',
            'coupon_strip_2' => 'BUY FOR MIN. ₹2899, GET FLAT ₹200 OFF | CODE: SALE200',
            'primary_plum' => '#71006A',
            'footer_blush' => '#F9CDD4',
            'prices_heading' => "PRICES YOU'LL LOVE",
            'offers_heading' => 'BEST PRICE OFFERS',
            'categories_heading' => 'SHOP BY CATEGORIES',
            'sizes_heading' => 'SHOP BY SIZES',
            'reviews_heading' => 'CUSTOMER REVIEWS',
            'arrivals_heading' => 'NEW ARRIVALS & BESTSELLERS',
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
        $rawCustom = $config['theme_settings']['libas'] ?? $config['libas'] ?? [];
        if (!is_array($rawCustom)) {
            $rawCustom = [];
        }

        $settings = array_merge($defaults, array_filter($rawCustom, fn ($v) => $v !== null && $v !== ''));
        $settings['primary_plum'] = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($settings['primary_plum'] ?? ''))
            ? strtoupper($settings['primary_plum'])
            : '#71006A';
        $settings['footer_blush'] = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($settings['footer_blush'] ?? ''))
            ? strtoupper($settings['footer_blush'])
            : '#F9CDD4';
        $settings['flash_bar_enabled'] = !array_key_exists('flash_bar_enabled', $rawCustom) || !empty($rawCustom['flash_bar_enabled']);

        $realList = ($realProducts instanceof AbstractPaginator
            ? $realProducts->getCollection()
            : collect($realProducts ?? []))->values();

        $useDemo = $forceDemo || $realList->isEmpty();
        $catalog = [];

        if ($useDemo) {
            $samples = [
                ['id' => 'lb-01', 'title' => 'Mustard Embroidered Chanderi Suit Set', 'price' => 249900, 'compare' => 499900, 'cat' => 'Suits', 'cat_slug' => 'suits', 'tone' => '#B67B33'],
                ['id' => 'lb-02', 'title' => 'Wine Zari Silk Blend Kurta Palazzo', 'price' => 219900, 'compare' => 439900, 'cat' => 'Kurtas', 'cat_slug' => 'kurtas', 'tone' => '#7C3252'],
                ['id' => 'lb-03', 'title' => 'Olive Mehendi Festive Anarkali Set', 'price' => 319900, 'compare' => 599900, 'cat' => 'Anarkali', 'cat_slug' => 'anarkali', 'tone' => '#666E36'],
                ['id' => 'lb-04', 'title' => 'Rust Mirror Work Wedding Lehenga', 'price' => 499900, 'compare' => 999900, 'cat' => 'Lehengas', 'cat_slug' => 'lehengas', 'tone' => '#B55712'],
                ['id' => 'lb-05', 'title' => 'Champagne Sequin Cocktail Saree', 'price' => 149900, 'compare' => 349900, 'cat' => 'Sarees', 'cat_slug' => 'sarees', 'tone' => '#9A672A'],
                ['id' => 'lb-06', 'title' => 'Ivory Indigo Floral Cotton Suit Set', 'price' => 129900, 'compare' => 259900, 'cat' => 'Suits', 'cat_slug' => 'suits', 'tone' => '#493829'],
                ['id' => 'lb-07', 'title' => 'Plum Embroidered Velvet Winter Kurta', 'price' => 189900, 'compare' => 379900, 'cat' => 'Kurtas', 'cat_slug' => 'kurtas', 'tone' => '#5C1B44'],
                ['id' => 'lb-08', 'title' => 'Blush Printed Everyday Lounge Set', 'price' => 99900, 'compare' => 199900, 'cat' => 'Loungewear', 'cat_slug' => 'loungewear', 'tone' => '#B97A8A'],
            ];

            foreach ($samples as $s) {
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
                    'price_paise' => $s['price'],
                    'price_formatted' => '₹' . number_format($s['price'] / 100, 0),
                    'compare_formatted' => '₹' . number_format($s['compare'] / 100, 0),
                    'discount_pct' => $discount,
                    'has_sale' => $discount > 0,
                    'image' => '',
                    'tone' => $s['tone'],
                    'url' => '#lb-catalog',
                    'in_stock' => true,
                ];
            }
        } else {
            $tones = ['#7C3252', '#B67B33', '#666E36', '#B55712', '#9A672A', '#493829', '#5C1B44', '#8B4F6B'];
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

                $catName = $product->category?->name ?? 'Collection';
                $catSlug = $product->category?->slug ?? 'all';
                $url = $vendor
                    ? route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $product->slug])
                    : '#lb-catalog';

                $catalog[] = [
                    'id' => (string) $product->id,
                    'numeric_id' => $product->id,
                    'variant_id' => $firstAvail?->id,
                    'is_demo' => false,
                    'title' => (string) $product->title,
                    'category' => (string) $catName,
                    'category_slug' => (string) $catSlug,
                    'price_paise' => $paise,
                    'price_formatted' => '₹' . number_format($paise / 100, 0),
                    'compare_formatted' => $hasSale ? '₹' . number_format($cmpPaise / 100, 0) : '',
                    'discount_pct' => $discount,
                    'has_sale' => $hasSale,
                    'image' => $imgUrl,
                    'tone' => $tones[$idx % count($tones)],
                    'url' => $url,
                    'in_stock' => $variants->isEmpty() ? true : ($firstAvail ? ((int) ($firstAvail->stock ?? 0) > 0) : false),
                ];
            }
        }

        // Build arch category tiles from real categories first, supplemented gracefully
        $categories = [];
        $realCats = collect($vendorCategories ?? [])->filter(fn ($c) => is_object($c) && !empty($c->name))->values();
        if ($realCats->isNotEmpty()) {
            foreach ($realCats->take(8) as $idx => $cat) {
                $matchProd = collect($catalog)->first(fn ($p) => strtolower($p['category_slug']) === strtolower((string) $cat->slug) && !empty($p['image']));
                $categories[] = [
                    'name' => strtoupper((string) $cat->name),
                    'slug' => (string) $cat->slug,
                    'image' => $matchProd['image'] ?? ($catalog[$idx % max(1, count($catalog))]['image'] ?? ''),
                    'tone' => $catalog[$idx % max(1, count($catalog))]['tone'] ?? '#7C3252',
                ];
            }
        } else {
            $defaultCats = [
                ['name' => 'SUITS', 'slug' => 'suits', 'tone' => '#D4B8C7'],
                ['name' => 'KURTAS', 'slug' => 'kurtas', 'tone' => '#C9C49E'],
                ['name' => 'SAREES', 'slug' => 'sarees', 'tone' => '#C5C2C8'],
                ['name' => 'DRESSES', 'slug' => 'dresses', 'tone' => '#C4D0B0'],
                ['name' => 'LOUNGEWEAR', 'slug' => 'loungewear', 'tone' => '#D7C6CA'],
                ['name' => 'PLUS SIZES', 'slug' => 'plus-sizes', 'tone' => '#C5C9DC'],
            ];
            foreach ($defaultCats as $idx => $dc) {
                $categories[] = [
                    'name' => $dc['name'],
                    'slug' => $dc['slug'],
                    'image' => $catalog[$idx % max(1, count($catalog))]['image'] ?? '',
                    'tone' => $dc['tone'],
                ];
            }
        }

        // Occasion editorial bento tiles (5 signature rounded cards matching libas.in)
        $occasionTemplates = [
            ['kicker' => 'HALDI', 'title' => 'LOOKS', 'offer' => 'UP TO', 'big' => '70%', 'sub' => 'OFF', 'bg' => '#8E6241', 'wide' => true, 'cta' => 'SHOP NOW'],
            ['kicker' => 'MEHENDI', 'title' => 'GLAM', 'offer' => 'UP TO', 'big' => '50%', 'sub' => 'OFF', 'bg' => '#C97C56', 'wide' => false, 'cta' => ''],
            ['kicker' => 'WEDDING', 'title' => 'STYLES', 'offer' => 'MIN.', 'big' => '50%', 'sub' => 'OFF', 'bg' => '#B85A06', 'wide' => false, 'cta' => ''],
            ['kicker' => 'COCKTAIL', 'title' => 'SAREES', 'offer' => 'STARTING AT', 'big' => '₹1499', 'sub' => '', 'bg' => '#9E5A0C', 'wide' => true, 'cta' => ''],
            ['kicker' => 'WINTER', 'title' => 'WONDERS', 'offer' => 'UP TO', 'big' => '60%', 'sub' => 'OFF', 'bg' => '#7A6B5C', 'wide' => true, 'cta' => ''],
        ];
        $occasions = [];
        foreach ($occasionTemplates as $idx => $tpl) {
            $prod = $catalog[$idx % max(1, count($catalog))] ?? null;
            $occasions[] = array_merge($tpl, [
                'image' => $prod['image'] ?? '',
                'url' => $prod['url'] ?? '#lb-catalog',
            ]);
        }

        // Customer reviews polaroid strip
        $reviews = [
            ['quote' => 'If I ever have to describe love, it would be these festive suits.', 'image' => $catalog[0]['image'] ?? '', 'tone' => '#3A3A5C'],
            ['quote' => 'No words needed, the embroidery and drape speak for themselves.', 'image' => $catalog[1]['image'] ?? '', 'tone' => '#5C4438'],
            ['quote' => 'Getting ready felt like a whole Bollywood movie scene.', 'image' => $catalog[2]['image'] ?? '', 'tone' => '#6E4C7A'],
            ['quote' => 'Breathable, breezy & oh-so-easy on the pocket for summer days.', 'image' => $catalog[3]['image'] ?? '', 'tone' => '#D4B94E'],
        ];

        return [
            'settings' => $settings,
            'catalog' => $catalog,
            'categories' => $categories,
            'occasions' => $occasions,
            'sizes' => ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
            'price_tiers' => [
                ['label' => 'UNDER ₹999', 'max' => 999, 'bg' => '#71006A'],
                ['label' => 'UNDER ₹1499', 'max' => 1499, 'bg' => '#8B1A6B'],
                ['label' => 'UNDER ₹1999', 'max' => 1999, 'bg' => '#A63A50'],
            ],
            'reviews' => $reviews,
            'is_demo' => $useDemo,
        ];
    }
}
