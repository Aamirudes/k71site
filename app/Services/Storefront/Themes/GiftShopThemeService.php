<?php

namespace App\Services\Storefront\Themes;

use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Pagination\AbstractPaginator;

class GiftShopThemeService
{
    public function getManifest(): array
    {
        $path = base_path('themes/giftshop/theme.json');
        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    }

    public function getDefaultSettings(): array
    {
        return [
            'announcement_items' => [
                'DISPATCH WITHIN 24 HOURS',
                'FREE GIFT ON PREPAID ORDERS',
                'PERSONALIZED GIFTING STORE',
                'FREE DELIVERY ON QUALIFYING ORDERS',
            ],
            'search_placeholder' => 'Search For Gift Boxes, Jhumkas, Pendants...',
            'hero_heading_1' => 'Personalised',
            'hero_heading_2' => 'Specially for You!',
            'hero_badge_1' => 'Premium Packaging',
            'hero_badge_2' => 'Handpicked with Love',
            'hero_badge_3' => 'Delivered by Us',
            'hero_banner_image' => '',
            'viral_heading' => 'Our Viral Collection 💗✨',
            'category_heading' => 'Shop By Category',
            'top_selling_heading' => 'Top Selling Products 💗✨',
            'all_products_heading' => 'All Products',
            'primary_purple' => '#5B2C91',
            'accent_berry' => '#B3365B',
            'whatsapp_number' => '',
            'show_gift_addons' => true,
            'personalization_label' => '✨ NAME ON BOX',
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
        $rawCustom = $config['theme_settings']['giftshop'] ?? $config['giftshop'] ?? [];
        if (!is_array($rawCustom)) {
            $rawCustom = [];
        }
        $settings = array_merge($defaults, array_filter($rawCustom, fn ($v) => $v !== null && $v !== ''));
        $settings['primary_purple'] = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($settings['primary_purple'] ?? ''))
            ? $settings['primary_purple']
            : '#5B2C91';
        $settings['accent_berry'] = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($settings['accent_berry'] ?? ''))
            ? $settings['accent_berry']
            : '#B3365B';
        $settings['show_gift_addons'] = !empty($settings['show_gift_addons']);

        $realList = ($realProducts instanceof AbstractPaginator
            ? $realProducts->getCollection()
            : collect($realProducts ?? []))->values();

        $useDemo = $forceDemo || $realList->isEmpty();
        $catalog = [];

        if ($useDemo) {
            $samples = [
                ['id' => 'gs-01', 'title' => 'Mini 12 in 1 Box with Earrings 🌸', 'price' => 105000, 'compare' => 159900, 'cat' => 'Earrings', 'cat_slug' => 'earrings'],
                ['id' => 'gs-02', 'title' => 'Rajkumari Bangle Trunk Box', 'price' => 450000, 'compare' => 999900, 'cat' => 'Bangles', 'cat_slug' => 'bangles'],
                ['id' => 'gs-03', 'title' => 'Cute Jewellery Box 🎁', 'price' => 115000, 'compare' => 199900, 'cat' => 'Gifts For Her', 'cat_slug' => 'gifts-for-her'],
                ['id' => 'gs-04', 'title' => 'Kashmiri Jhumke Set of 4', 'price' => 92500, 'compare' => 180000, 'cat' => 'Earrings', 'cat_slug' => 'earrings'],
                ['id' => 'gs-05', 'title' => 'Viral All in One Jewellery Box', 'price' => 169000, 'compare' => 249900, 'cat' => 'Birthday Hampers', 'cat_slug' => 'birthday-hampers'],
                ['id' => 'gs-06', 'title' => 'Mini Organiser for Her ✨', 'price' => 79900, 'compare' => 149900, 'cat' => 'Gifts For Her', 'cat_slug' => 'gifts-for-her'],
                ['id' => 'gs-07', 'title' => 'Set of 6 Pendants Combo', 'price' => 79900, 'compare' => 139900, 'cat' => 'Necklace', 'cat_slug' => 'necklace'],
                ['id' => 'gs-08', 'title' => 'Suitcase Surprise Hamper 🎁', 'price' => 350000, 'compare' => 499900, 'cat' => 'Anniversary Hamper', 'cat_slug' => 'anniversary-hamper'],
                ['id' => 'gs-09', 'title' => 'Luna Heart Pendant', 'price' => 24500, 'compare' => 59900, 'cat' => 'Necklace', 'cat_slug' => 'necklace'],
                ['id' => 'gs-10', 'title' => '12 Bangles Set With Ghungroo', 'price' => 49900, 'compare' => 79900, 'cat' => 'Bangles', 'cat_slug' => 'bangles'],
                ['id' => 'gs-11', 'title' => 'Tulip Bracelet 💗🎁', 'price' => 39900, 'compare' => 69900, 'cat' => 'Bracelets', 'cat_slug' => 'bracelets'],
                ['id' => 'gs-12', 'title' => 'Custom Name Keychain', 'price' => 29900, 'compare' => 59900, 'cat' => 'Keychains', 'cat_slug' => 'keychains'],
            ];

            foreach ($samples as $s) {
                $catalog[] = [
                    'id' => $s['id'],
                    'numeric_id' => null,
                    'variant_id' => null,
                    'is_demo' => true,
                    'title' => $s['title'],
                    'category' => $s['cat'],
                    'category_slug' => $s['cat_slug'],
                    'price_formatted' => 'Rs. ' . number_format($s['price'] / 100, 2),
                    'compare_formatted' => 'Rs. ' . number_format($s['compare'] / 100, 2),
                    'has_sale' => $s['compare'] > $s['price'],
                    'image' => '',
                    'url' => '#gs-all',
                    'in_stock' => true,
                    'sales_count' => 0,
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
                $imgUrl = '';
                if ($imgPath) {
                    $imgUrl = (str_starts_with($imgPath, 'http') || str_starts_with($imgPath, '/'))
                        ? $imgPath
                        : asset('storage/' . ltrim($imgPath, '/'));
                }

                $totalStock = $variants->isNotEmpty()
                    ? (int) $variants->sum('stock')
                    : (int) ($product->total_stock ?? 0);

                $catalog[] = [
                    'id' => (string) $product->id,
                    'numeric_id' => $product->id,
                    'variant_id' => $firstAvail?->id,
                    'is_demo' => false,
                    'title' => (string) $product->title,
                    'category' => (string) ($product->category?->name ?? 'Gifts'),
                    'category_slug' => (string) ($product->category?->slug ?? 'gifts'),
                    'price_formatted' => 'Rs. ' . number_format($paise / 100, 2),
                    'compare_formatted' => $hasSale ? 'Rs. ' . number_format($cmpPaise / 100, 2) : null,
                    'has_sale' => $hasSale,
                    'image' => $imgUrl,
                    'url' => route('storefront.product', ['slug' => $vendor?->slug ?? '', 'productSlug' => $product->slug]),
                    'in_stock' => $totalStock > 0,
                    'sales_count' => (int) ($product->sales_count ?? 0),
                ];
            }
        }

        $categories = [];
        $catCol = collect($vendorCategories ?? []);
        if (!$useDemo && $catCol->isNotEmpty()) {
            foreach ($catCol->take(12) as $cat) {
                $cImg = '';
                if (!empty($cat->sample_image)) {
                    $cImg = (str_starts_with($cat->sample_image, 'http') || str_starts_with($cat->sample_image, '/'))
                        ? $cat->sample_image
                        : asset('storage/' . ltrim($cat->sample_image, '/'));
                }
                $categories[] = [
                    'name' => (string) $cat->name,
                    'slug' => (string) $cat->slug,
                    'image' => $cImg,
                    'url' => $vendor ? route('storefront.collection', ['slug' => $vendor->slug, 'categorySlug' => $cat->slug]) : '#gs-all',
                ];
            }
        } else {
            $defaultCats = [
                ['Our Viral Collection 💗✨', 'viral', '🎁'],
                ['Bangles', 'bangles', '✨'],
                ['Earrings', 'earrings', '🌸'],
                ['Rings', 'rings', '💍'],
                ['Bracelets', 'bracelets', '🎀'],
                ['Necklace', 'necklace', '📿'],
                ['Keychains', 'keychains', '🔑'],
                ['Gifts For Her', 'gifts-for-her', '💝'],
                ['Gifts For Him', 'gifts-for-him', '⌚'],
                ['Birthday Hampers', 'birthday-hampers', '🎂'],
                ['Anniversary Hamper', 'anniversary-hamper', '🌹'],
                ['All Products', 'all', '🛍️'],
            ];
            foreach ($defaultCats as $dc) {
                $categories[] = [
                    'name' => $dc[0],
                    'slug' => $dc[1],
                    'emoji' => $dc[2],
                    'image' => '',
                    'url' => '#gs-all',
                ];
            }
        }

        $topSelling = $catalog;
        usort($topSelling, fn ($a, $b) => ($b['sales_count'] <=> $a['sales_count']));

        return [
            'is_demo' => $useDemo,
            'brand_name' => $vendor?->shop_name ?: 'Customerfriendlyshop',
            'vendor_phone' => $settings['whatsapp_number'] ?: ($vendor?->contact_phone ?? ''),
            'settings' => $settings,
            'viral' => array_slice($catalog, 0, 12),
            'top_selling' => array_slice($topSelling, 0, 6),
            'all_products' => $catalog,
            'categories' => $categories,
        ];
    }
}
