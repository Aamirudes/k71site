<?php

namespace App\Services\Storefront\Themes;

use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Pagination\AbstractPaginator;

class PatikeThemeService
{
    public function getManifest(): array
    {
        $path = base_path('themes/patike/theme.json');
        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    }

    public function getDefaultSettings(): array
    {
        return [
            'eyebrow' => 'ZURICH · HANDMADE GOODS',
            'hero_scroll_label' => 'START TO SCROLL',
            'hero_headline' => 'Objects crafted to outlast seasons.',
            'hero_sub' => 'Small-batch scarves, leather essentials, headwear, and tailored staples built in refined Swiss restraint.',
            'accent_amber' => '#E3A06A',
            'navy_color' => '#071C47',
            'bezel_color' => '#1C1A17',
            'hero_bg_image' => '',
            'atelier_heading' => 'Cut, edge-painted, and finished by hand.',
            'atelier_body' => 'Every silhouette moves through quiet precision — restrained palettes, tactile materials, and hardware designed to patina cleanly with wear.',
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
        $rawCustom = $config['theme_settings']['patike'] ?? $config['patike'] ?? [];
        if (!is_array($rawCustom)) $rawCustom = [];

        $settings = array_merge($defaults, array_filter($rawCustom, fn ($v) => $v !== null && $v !== ''));
        foreach (['accent_amber' => '#E3A06A', 'navy_color' => '#071C47', 'bezel_color' => '#1C1A17'] as $k => $def) {
            $settings[$k] = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($settings[$k] ?? '')) ? strtoupper($settings[$k]) : $def;
        }

        $realList = ($realProducts instanceof AbstractPaginator ? $realProducts->getCollection() : collect($realProducts ?? []))->values();
        $useDemo = $forceDemo || $realList->isEmpty();
        $catalog = [];

        if ($useDemo) {
            $samples = [
                ['id' => 'pt-01', 'title' => 'Null Vier Nün Silk Scarf', 'price' => 420000, 'cat' => 'Scarves', 'tone' => '#DDD6CE'],
                ['id' => 'pt-02', 'title' => 'Full-Grain Atelier Belt', 'price' => 360000, 'cat' => 'Belts', 'tone' => '#CEB8A3'],
                ['id' => 'pt-03', 'title' => 'Atlas Six-Panel Cap', 'price' => 195000, 'cat' => 'Caps', 'tone' => '#C9D6DE'],
                ['id' => 'pt-04', 'title' => 'Slim Fold Card Holder', 'price' => 240000, 'cat' => 'Card Holders', 'tone' => '#D4C3B6'],
                ['id' => 'pt-05', 'title' => 'Structured Leather Tote', 'price' => 890000, 'cat' => 'Bags', 'tone' => '#C6C8CC'],
                ['id' => 'pt-06', 'title' => 'Heavyweight Studio Tee', 'price' => 220000, 'cat' => 'T-Shirts', 'tone' => '#DFE2E6'],
                ['id' => 'pt-07', 'title' => 'Ribbed Merino Crew Sock', 'price' => 89000, 'cat' => 'Socks', 'tone' => '#D8C8C4'],
                ['id' => 'pt-08', 'title' => 'Brushed Valet Desk Tray', 'price' => 310000, 'cat' => 'Objects', 'tone' => '#CFC9C0'],
            ];
            foreach ($samples as $s) {
                $catalog[] = [
                    'id' => $s['id'],
                    'numeric_id' => null,
                    'variant_id' => null,
                    'is_demo' => true,
                    'title' => $s['title'],
                    'category' => $s['cat'],
                    'price_formatted' => '₹' . number_format($s['price'] / 100, 0),
                    'image' => '',
                    'tone' => $s['tone'],
                    'url' => '#pt-collection',
                    'in_stock' => true,
                ];
            }
        } else {
            $tones = ['#DDD6CE', '#CEB8A3', '#C9D6DE', '#D4C3B6', '#C6C8CC', '#DFE2E6'];
            foreach ($realList as $idx => $product) {
                /** @var Product $product */
                $variants = $product->variants ?? collect();
                $firstAvail = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
                $paise = (int) (($firstAvail && $firstAvail->price_override > 0) ? $firstAvail->price_override : $product->base_price);
                $imgPath = $product->images?->first()?->path ?? null;
                $imgUrl = $imgPath ? ((str_starts_with($imgPath, 'http') || str_starts_with($imgPath, '/')) ? $imgPath : '/storage/' . ltrim($imgPath, '/')) : '';
                $catalog[] = [
                    'id' => (string) $product->id,
                    'numeric_id' => $product->id,
                    'variant_id' => $firstAvail?->id,
                    'is_demo' => false,
                    'title' => (string) $product->title,
                    'category' => (string) ($product->category?->name ?? 'Atelier'),
                    'price_formatted' => '₹' . number_format($paise / 100, 0),
                    'image' => $imgUrl,
                    'tone' => $tones[$idx % count($tones)],
                    'url' => $vendor ? route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $product->slug]) : '#pt-collection',
                    'in_stock' => $variants->isEmpty() ? true : ($firstAvail ? ((int) ($firstAvail->stock ?? 0) > 0) : false),
                ];
            }
        }

        $categories = collect($vendorCategories ?? [])->filter(fn ($c) => is_object($c) && !empty($c->name))->pluck('name')->take(8)->values()->all();
        if (empty($categories)) {
            $categories = ['Bestsellers', 'Scarves', 'Belts', 'Card Holders', 'Caps', 'Pouches', 'T-Shirts', 'Bags'];
        }

        return [
            'settings' => $settings,
            'catalog' => $catalog,
            'categories' => $categories,
            'is_demo' => $useDemo,
        ];
    }
}
