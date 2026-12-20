<?php

namespace App\Services\Storefront\Themes;

use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Pagination\AbstractPaginator;

class InfinityThemeService
{
    public function getManifest(): array
    {
        $path = base_path('themes/infinity/theme.json');
        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    }

    public function getDefaultSettings(): array
    {
        return [
            'hero_brand_mark' => '∞',
            'hero_statement' => 'Four technologies built exclusively for court movement. Tested by players. Proven with data, not adjectives.',
            'hero_tagline' => 'DETAILS WIN GAMES.',
            'hero_cta_primary' => 'SHOP THE DROP',
            'hero_cta_secondary' => 'EXPLORE THE TECH',
            'hero_image' => '',
            'accent_terracotta' => '#C15A37',
            'court_bg' => '#0B0A08',
            'cream_ink' => '#F6EFE3',
            'court_headline' => 'TRUSTED EVERY POSSESSION.',
            'quarters_headline' => 'ONE PAIR. FOUR QUARTERS OF EXCELLENCE.',
            'banner_line_1' => 'NOW AVAILABLE',
            'banner_line_2' => 'FOR YOUR CREW',
            'footer_headline' => 'GET READY.',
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
        $rawCustom = $config['theme_settings']['infinity'] ?? $config['infinity'] ?? [];
        if (!is_array($rawCustom)) $rawCustom = [];

        $settings = array_merge($defaults, array_filter($rawCustom, fn ($v) => $v !== null && $v !== ''));
        foreach (['accent_terracotta' => '#C15A37', 'court_bg' => '#0B0A08', 'cream_ink' => '#F6EFE3'] as $k => $def) {
            $settings[$k] = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($settings[$k] ?? '')) ? strtoupper($settings[$k]) : $def;
        }

        $realList = ($realProducts instanceof AbstractPaginator ? $realProducts->getCollection() : collect($realProducts ?? []))->values();
        $useDemo = $forceDemo || $realList->isEmpty();
        $catalog = [];

        if ($useDemo) {
            $samples = [
                ['id' => 'inf-01', 'title' => 'QTR Crew Pro 01 — Bone', 'price' => 129900, 'compare' => 169900, 'cat' => 'PRO CREW', 'code' => 'TRK_01'],
                ['id' => 'inf-02', 'title' => 'Apex Grip Court Sock — Obsidian', 'price' => 149900, 'compare' => 199900, 'cat' => 'GRIP TECH', 'code' => 'TRK_02'],
                ['id' => 'inf-03', 'title' => 'Hardwood High Trainer — Sand', 'price' => 599900, 'compare' => 799900, 'cat' => 'COURT SHOE', 'code' => 'SHW_01'],
                ['id' => 'inf-04', 'title' => 'Baseline Low Runner — Ash', 'price' => 449900, 'compare' => 599900, 'cat' => 'LOW TOP', 'code' => 'SHW_02'],
                ['id' => 'inf-05', 'title' => 'Arch Lock 360 Pack (3-Pair)', 'price' => 249900, 'compare' => 349900, 'cat' => 'BUNDLE', 'code' => 'BND_01'],
                ['id' => 'inf-06', 'title' => 'Impact Heel Sleeve — Copper', 'price' => 119900, 'compare' => 159900, 'cat' => 'RECOVERY', 'code' => 'REC_01'],
                ['id' => 'inf-07', 'title' => 'Overtime Mid Sock — Chalk', 'price' => 139900, 'compare' => 179900, 'cat' => 'PRO CREW', 'code' => 'TRK_03'],
                ['id' => 'inf-08', 'title' => 'Tunnel Slide — Espresso', 'price' => 219900, 'compare' => 299900, 'cat' => 'FOOTWEAR', 'code' => 'SLD_01'],
            ];
            foreach ($samples as $s) {
                $disc = (int) round((($s['compare'] - $s['price']) / $s['compare']) * 100);
                $catalog[] = [
                    'id' => $s['id'],
                    'numeric_id' => null,
                    'variant_id' => null,
                    'is_demo' => true,
                    'title' => $s['title'],
                    'category' => $s['cat'],
                    'code' => $s['code'],
                    'price_formatted' => '₹' . number_format($s['price'] / 100, 0),
                    'compare_formatted' => '₹' . number_format($s['compare'] / 100, 0),
                    'discount_pct' => $disc,
                    'has_sale' => $disc > 0,
                    'image' => '',
                    'url' => '#inf-drop',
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
                $disc = $hasSale ? (int) round((($cmpPaise - $paise) / $cmpPaise) * 100) : 0;
                $imgPath = $product->images?->first()?->path ?? null;
                $imgUrl = $imgPath ? ((str_starts_with($imgPath, 'http') || str_starts_with($imgPath, '/')) ? $imgPath : '/storage/' . ltrim($imgPath, '/')) : '';
                $catalog[] = [
                    'id' => (string) $product->id,
                    'numeric_id' => $product->id,
                    'variant_id' => $firstAvail?->id,
                    'is_demo' => false,
                    'title' => (string) $product->title,
                    'category' => strtoupper((string) ($product->category?->name ?? 'GEAR')),
                    'code' => 'PRO_' . str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                    'price_formatted' => '₹' . number_format($paise / 100, 0),
                    'compare_formatted' => $hasSale ? '₹' . number_format($cmpPaise / 100, 0) : '',
                    'discount_pct' => $disc,
                    'has_sale' => $hasSale,
                    'image' => $imgUrl,
                    'url' => $vendor ? route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $product->slug]) : '#inf-drop',
                    'in_stock' => $variants->isEmpty() ? true : ($firstAvail ? ((int) ($firstAvail->stock ?? 0) > 0) : false),
                ];
            }
        }

        return [
            'settings' => $settings,
            'catalog' => $catalog,
            'quarters' => [
                ['q' => 'Q1', 'title' => 'IMPACT CUSHIONING', 'body' => 'High-density terry zones absorb landing shock beneath heel and forefoot.'],
                ['q' => 'Q2', 'title' => 'TRACTION LOCK', 'body' => 'Micro-ribbed ankle and sole geometry eliminates in-shoe slip on hard cuts.'],
                ['q' => 'Q3', 'title' => 'AIRFLOW WEAVE', 'body' => 'Channelled dorsal vents pull heat off the foot through overtime minutes.'],
                ['q' => 'Q4', 'title' => '360° ARCH HOLD', 'body' => 'Graduated compression band stabilizes midfoot fatigue late in the fourth.'],
            ],
            'stats' => [
                ['val' => '04', 'label' => 'CORE TECH ZONES'],
                ['val' => '360°', 'label' => 'ARCH COMPRESSION'],
                ['val' => '2×', 'label' => 'HEEL ABSORPTION'],
                ['val' => '100%', 'label' => 'BREATHABLE KNIT'],
            ],
            'is_demo' => $useDemo,
        ];
    }
}
