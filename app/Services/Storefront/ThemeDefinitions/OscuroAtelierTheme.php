<?php

namespace App\Services\Storefront\ThemeDefinitions;

/**
 * K71 Theme 01 — OSCURO ATELIER
 * Bespoke luxury fashion storefront inspired by dark experimental editorial typography,
 * deep near-black & midnight-navy surfaces, selective crimson display accents, and
 * controlled electric cyan illuminated edge lighting.
 */
class OscuroAtelierTheme
{
    public static function definitions(): array
    {
        return [
            'oscuro-atelier' => [
                'id' => 'oscuro-atelier',
                'slug' => 'oscuro-atelier',
                'number' => 21,
                'name' => 'Oscuro Atelier',
                'category' => 'luxury_fashion',
                'compatible_categories' => ['clothing', 'fashion', 'couture', 'menswear', 'womenswear'],
                'design_attributes' => [
                    'Oversized Crimson Editorial Type',
                    'Cyan Edge-Lit Obsidian Panels',
                    'Kinetic Mask Reveal & Curtain PDP',
                ],
                'tagline' => 'Dramatic nocturnal luxury fashion house with oversized crimson display typography over photography and controlled cyan edge lighting',
                'description' => 'An art-directed luxury clothing flagship combining deep near-black and midnight-navy canvases, rounded editorial panels with subtle electric cyan perimeter illumination, expressive layered crimson typography, masked scroll reveals, and a complete editorial garment PDP.',
                'version' => '3.1.0',
                'is_featured' => true,
                'palette' => [
                    'bg' => '#050609',
                    'surface' => '#0b0f1a',
                    'surface_alt' => '#121826',
                    'text' => '#f3efe6',
                    'muted' => '#939aaa',
                    'accent' => '#e11d38',
                    'accent_contrast' => '#ffffff',
                    'border' => 'rgba(243, 239, 230, 0.14)',
                    'is_dark' => true,
                ],
                'typography' => [
                    'heading_font' => 'Bodoni Moda',
                    'body_font' => 'Plus Jakarta Sans',
                    'heading_weight' => '700',
                    'heading_tracking' => '-0.03em',
                    'label_style' => 'mono',
                ],
                'motion' => [
                    'profile' => 'oscuro-curtain',
                    'choreography' => 'cinematic-curtain',
                    'depth_3d' => 'architectural-depth',
                    'duration_ms' => 520,
                    'easing' => 'cubic-bezier(0.22, 1, 0.36, 1)',
                    'enable_parallax' => true,
                    'stagger_ms' => 50,
                ],
                'layout' => [
                    'page_architecture' => 'cinematic-dark-stage',
                    'structural_variant' => 'C',
                    'pdp_architecture' => 'editorial-fullbleed',
                    'header_template' => 'oscuro-editorial-ribbon',
                    'hero_template' => 'oscuro-crimson-overtype',
                    'card_template' => 'oscuro-atelier-plate',
                    'pdp_template' => 'oscuro-garment-salon',
                    'footer_template' => 'oscuro-noir-closing',
                    'sample_art' => 'fashion-runway',
                    'collection_layout' => 'asymmetric-mixed',
                    'card_aspect' => '3/4',
                    'default_columns' => 3,
                    'radius' => '18px',
                ],
                'default_sections' => [
                    ['type' => 'hero', 'enabled' => true],
                    ['type' => 'editorial_feature', 'enabled' => true],
                    ['type' => 'featured_showcase', 'enabled' => true],
                    ['type' => 'category_nav', 'enabled' => true],
                    ['type' => 'product_grid', 'enabled' => true],
                ],
            ],
        ];
    }
}
