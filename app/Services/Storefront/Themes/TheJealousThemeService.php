<?php

namespace App\Services\Storefront\Themes;

use App\Models\Product;
use App\Models\Vendor;

class TheJealousThemeService
{
    public function getManifest(): array
    {
        $path = base_path('themes/thejealous/theme.json');
        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    }

    public function getDefaultSettings(): array
    {
        return [
            'subtitle_tag' => '3D ATELIER',
            'archive_kicker' => 'CUSTOMIZED OUTFIT PACKS • ATELIER ARCHIVE',
            'archive_heading' => 'Available Pieces',
            'manifesto_kicker' => 'THE ARCHITECTURE OF SILHOUETTE',
            'manifesto_heading_1' => 'Built for Presence.',
            'manifesto_heading_2' => 'Zero Distraction.',
            'manifesto_body' => 'Engineered structured monochrome capsules in obsidian, chalk, and cold titanium. Every piece is cut with architectural intention.',
            'default_mode' => 'dark',
        ];
    }

    public function buildPayload(
        ?Vendor $vendor,
        array $config = [],
        mixed $realProducts = null,
        bool $forceDemo = false
    ): array {
        $defaults = $this->getDefaultSettings();
        $rawCustom = $config['theme_settings']['thejealous'] ?? $config['thejealous'] ?? [];
        if (!is_array($rawCustom)) {
            $rawCustom = [];
        }
        $settings = array_merge($defaults, array_filter($rawCustom, fn ($v) => $v !== null && $v !== ''));

        $realList = ($realProducts instanceof \Illuminate\Pagination\AbstractPaginator
            ? $realProducts->getCollection()
            : collect($realProducts ?? []))->values();
        $useDemo = $forceDemo || $realList->isEmpty();

        $catalog = [];
        if ($useDemo) {
            $demos = [
                ['id' => 'tj-01', 'title' => 'Obsidian Sculpted Trench', 'slot' => 'outerwear', 'slotLabel' => 'OUTERWEAR', 'sku' => 'TJ-OUT-01', 'price' => 29400, 'image' => '/themes/odaline/demo/products/trench.webp', 'color' => '#141418', 'sizes' => ['S', 'M', 'L', 'XL']],
                ['id' => 'tj-02', 'title' => 'Belgian Flax Tailored Shirt', 'slot' => 'top', 'slotLabel' => 'TOPS & SHIRTS', 'sku' => 'TJ-TOP-02', 'price' => 11800, 'image' => '/themes/odaline/demo/products/blazer.webp', 'color' => '#d6d3ce', 'sizes' => ['S', 'M', 'L', 'XL']],
                ['id' => 'tj-03', 'title' => 'Slate Pleated Valet Trouser', 'slot' => 'bottom', 'slotLabel' => 'TROUSERS', 'sku' => 'TJ-BTM-03', 'price' => 12200, 'image' => '/themes/odaline/demo/products/trousers.webp', 'color' => '#262930', 'sizes' => ['30', '32', '34', '36']],
                ['id' => 'tj-04', 'title' => 'Calfskin Monolith Chelsea Boot', 'slot' => 'footwear', 'slotLabel' => 'FOOTWEAR', 'sku' => 'TJ-FTW-04', 'price' => 19800, 'image' => '/themes/odaline/demo/products/boots.webp', 'color' => '#1a1212', 'sizes' => ['UK 8', 'UK 9', 'UK 10']],
            ];
            foreach ($demos as $d) {
                $catalog[] = [
                    'id' => $d['id'],
                    'numeric_id' => null,
                    'firstVariantId' => null,
                    'variantsMap' => [],
                    'title' => $d['title'],
                    'price' => $d['price'],
                    'comparePrice' => null,
                    'color' => $d['color'],
                    'image' => $d['image'],
                    'images' => [$d['image']],
                    'defaultSize' => $d['sizes'][0],
                    'sizeOptions' => $d['sizes'],
                    'slot' => $d['slot'],
                    'slotLabel' => $d['slotLabel'],
                    'sku' => $d['sku'],
                    'shortDescription' => 'Architectural atelier capsule garment calibrated on our 3D valet rack.',
                    'url' => '#products',
                ];
            }
        } else {
            foreach ($realList as $product) {
                /** @var Product $product */
                $variants = $product->variants ?? collect();
                $firstAvail = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
                $paise = (int) (($firstAvail && $firstAvail->price_override > 0) ? $firstAvail->price_override : $product->base_price);
                $priceRupees = (int) round($paise / 100);
                $cmpPaise = (int) ($product->compare_at_price ?? 0);
                $cmpRupees = $cmpPaise > $paise ? (int) round($cmpPaise / 100) : null;

                $catTitle = strtolower(trim((string) ($product->category?->name ?? '') . ' ' . $product->title));
                $slot = 'top';
                $slotLabel = 'TOPS & SHIRTS';
                if (preg_match('/coat|jacket|blazer|trench|hoodie|outerwear/i', $catTitle)) {
                    $slot = 'outerwear';
                    $slotLabel = 'OUTERWEAR';
                } elseif (preg_match('/trouser|pant|jean|denim|skirt|short|chino/i', $catTitle)) {
                    $slot = 'bottom';
                    $slotLabel = 'TROUSERS';
                } elseif (preg_match('/shoe|boot|loafer|sneaker|slipper|footwear|sandal/i', $catTitle)) {
                    $slot = 'footwear';
                    $slotLabel = 'FOOTWEAR';
                }

                $imgs = $product->images?->map(fn ($i) => str_starts_with($i->path, 'http') || str_starts_with($i->path, '/') ? $i->path : asset('storage/' . $i->path))->values()->all() ?? [];
                $mainImg = $imgs[0] ?? '/themes/odaline/demo/products/blazer.webp';

                $variantsMap = [];
                $sizeOptions = [];
                foreach ($variants as $v) {
                    $lbl = trim((string) ($v->size ?: $v->title ?: 'M'));
                    if (!in_array($lbl, $sizeOptions, true)) {
                        $sizeOptions[] = $lbl;
                    }
                    $variantsMap[$lbl] = $v->id;
                }
                if (empty($sizeOptions)) {
                    $sizeOptions = ['S', 'M', 'L', 'XL'];
                }

                $catalog[] = [
                    'id' => $product->id,
                    'numeric_id' => $product->id,
                    'firstVariantId' => $firstAvail?->id,
                    'variantsMap' => $variantsMap,
                    'title' => (string) $product->title,
                    'price' => $priceRupees,
                    'comparePrice' => $cmpRupees,
                    'color' => '#18181b',
                    'image' => $mainImg,
                    'images' => !empty($imgs) ? $imgs : [$mainImg],
                    'defaultSize' => $sizeOptions[0],
                    'sizeOptions' => array_slice($sizeOptions, 0, 6),
                    'slot' => $slot,
                    'slotLabel' => $slotLabel,
                    'sku' => $product->sku ?: ('ATL-' . $product->id),
                    'shortDescription' => strip_tags((string) ($product->short_description ?: $product->description ?: '')),
                    'url' => route('storefront.product', ['slug' => $vendor?->slug ?? '', 'productSlug' => $product->slug]),
                ];
            }
        }

        // Compose default 3D valet rack outfit cleanly
        $defaultCombo = [
            'name' => 'Signature Capsule',
            'outerwear' => collect($catalog)->firstWhere('slot', 'outerwear'),
            'top' => collect($catalog)->firstWhere('slot', 'top'),
            'bottom' => collect($catalog)->firstWhere('slot', 'bottom'),
            'footwear' => collect($catalog)->firstWhere('slot', 'footwear'),
        ];
        if (!$defaultCombo['outerwear'] && !$defaultCombo['top'] && !empty($catalog[0])) {
            $defaultCombo['top'] = $catalog[0];
        }

        return [
            'is_demo' => $useDemo,
            'brand_name' => mb_strtoupper((string) ($vendor?->shop_name ?: 'THE JEALOUS')),
            'settings' => $settings,
            'catalog' => $catalog,
            'default_combo' => $defaultCombo,
        ];
    }
}
