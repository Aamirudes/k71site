<?php

namespace App\Services\Storefront\Themes;

use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Support\Collection;

class AuroraThemeService
{
    public function getManifest(): array
    {
        $path = base_path('themes/aurora/theme.json');
        if (!is_file($path)) {
            return [];
        }
        return json_decode((string) file_get_contents($path), true) ?: [];
    }

    public function getDemoData(): array
    {
        $path = base_path('themes/aurora/demo-data.json');
        if (!is_file($path)) {
            return ['products' => []];
        }
        return json_decode((string) file_get_contents($path), true) ?: ['products' => []];
    }

    public function getDefaultSettings(): array
    {
        return [
            'badge_prefix' => "We're trusted by",
            'badge_strong' => 'teams worldwide',
            'hero_title_line_1' => 'Design That',
            'hero_title_line_2' => 'Lights the Way',
            'hero_subtitle' => 'Aurora helps modern brands craft interfaces that feel effortless and alive.',
            'primary_cta_label' => 'Get Started',
            'nav_cta_label' => 'Contact Us',
            'hero_video_url' => '/themes/aurora/hero.mp4',
            'use_car_emblem' => true,
            'accent_color' => '#10b981',
            'nav_links_csv' => 'Product, Pricing, Docs, Contact',
            'social_x_url' => '#',
            'social_linkedin_url' => '#',
            'social_instagram_url' => '#',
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
        $settings['use_car_emblem'] = filter_var($settings['use_car_emblem'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $navLinks = array_values(array_filter(array_map('trim', explode(',', (string) ($settings['nav_links_csv'] ?? 'Product, Pricing, Docs, Contact')))));
        if (empty($navLinks)) {
            $navLinks = ['Product', 'Pricing', 'Docs', 'Contact'];
        }

        $realList = ($realProducts instanceof \Illuminate\Pagination\AbstractPaginator
            ? $realProducts->getCollection()
            : collect($realProducts ?? []))->values();
        $useDemo = $forceDemo || $realList->isEmpty();

        $catalog = [];
        if ($useDemo) {
            foreach ($demo['products'] ?? [] as $p) {
                $paise = (int) ($p['price_paise'] ?? 150000);
                $catalog[] = [
                    'id' => (string) $p['id'],
                    'numeric_id' => null,
                    'variant_id' => null,
                    'is_demo' => true,
                    'title' => (string) $p['title'],
                    'category' => (string) ($p['category'] ?? 'Collection'),
                    'badge' => (string) ($p['badge'] ?? 'STUDIO'),
                    'price_formatted' => '₹' . number_format($paise / 100, 0),
                    'image' => '/themes/aurora/preview-desktop.webp',
                    'url' => '#product',
                    'in_stock' => true,
                ];
            }
        } else {
            foreach ($realList as $product) {
                /** @var Product $product */
                $variants = $product->variants ?? collect();
                $firstAvail = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
                $paise = (int) (($firstAvail && $firstAvail->price_override > 0) ? $firstAvail->price_override : $product->base_price);
                $imgPath = $product->images?->first()?->path ?? null;
                $imgUrl = $imgPath
                    ? (str_starts_with($imgPath, 'http') || str_starts_with($imgPath, '/') ? $imgPath : asset('storage/' . $imgPath))
                    : '/themes/aurora/preview-desktop.webp';

                $catalog[] = [
                    'id' => (string) $product->id,
                    'numeric_id' => $product->id,
                    'variant_id' => $firstAvail?->id,
                    'is_demo' => false,
                    'title' => (string) $product->title,
                    'category' => (string) ($product->category?->name ?? 'Collection'),
                    'badge' => $product->is_featured ? 'FEATURED' : 'IN STOCK',
                    'price_formatted' => '₹' . number_format($paise / 100, $paise % 100 === 0 ? 0 : 2),
                    'image' => $imgUrl,
                    'url' => route('product.show', $product->slug),
                    'in_stock' => ($product->total_stock > 0) || $variants->where('stock', '>', 0)->isNotEmpty(),
                ];
            }
        }

        return [
            'is_demo' => $useDemo,
            'brand_name' => $vendor?->shop_name ?: ($demo['brand_name'] ?? 'AURORA'),
            'settings' => $settings,
            'nav_links' => array_slice($navLinks, 0, 5),
            'products' => $catalog,
        ];
    }
}
