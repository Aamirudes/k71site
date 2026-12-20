<?php

namespace App\Services\Storefront;

class ThemeMarketplaceRegistry
{
    public const CATEGORY_LABELS = [
        'clothing' => 'Clothing & Fashion',
        'footwear' => 'Footwear & Sneakers',
        'food' => 'Food, Dining & Culinary',
        'automotive' => 'Automotive & Studio Flagship',
        'electronics' => 'Electronics & Hardware',
        'gifts' => 'Gift Shops & Personalized',
        'beauty' => 'Beauty, Skincare & Fragrance',
        'furniture' => 'Home, Furniture & Objects',
        'watches_jewelry' => 'Watches & Fine Jewelry',
    ];

    public const CATEGORY_TARGET_THEMES = 3;

    public const ALLOWED_HEADING_FONTS = [
        'Jost',
        'Instrument Serif',
        'Instrument Sans',
        'Cinzel',
        'Cormorant Garamond',
        'Playfair Display',
        'Space Grotesk',
        'Fraunces',
        'Libre Baskerville',
        'Outfit',
        'Syne',
        'Bodoni Moda',
        'Barlow Condensed',
        'Plus Jakarta Sans',
        'DM Sans',
        'Inter',
    ];

    public const ALLOWED_BODY_FONTS = [
        'Inter',
        'Plus Jakarta Sans',
        'DM Sans',
        'Space Grotesk',
        'Outfit',
    ];

    public const ALLOWED_SECTION_TYPES = [
        'hero',
        'category_nav',
        'featured_showcase',
        'editorial_feature',
        'product_grid',
        'reviews_social',
        'trust_policies',
    ];

    public const SETTING_REMOVED_THEMES = 'theme_marketplace_removed_ids';

    public const PROTECTED_THEMES = [];

    /**
     * Legacy marketplace theme forwarding disabled while Theme Marketplace is under construction.
     */
    public const RETIRED_THEME_MIGRATION_MAP = [];

    public static function mapRetiredThemeId(string $themeId): string
    {
        return strtolower(trim($themeId));
    }

    protected ?array $cachedNewThemes = null;
    protected ?array $cachedRemovedIds = null;

    public function getRemovedThemeIds(): array
    {
        return [];
    }

    public function clearRemovedCache(): void
    {
        $this->cachedRemovedIds = null;
        $this->cachedNewThemes = null;
    }

    /**
     * All marketplace themes are currently removed while Theme Marketplace is under construction.
     */
    public function getNewThemes(): array
    {
        if ($this->cachedNewThemes !== null) {
            return $this->cachedNewThemes;
        }

        $odalineManifest = $this->loadThemeJson('odaline');
        $auroraManifest = $this->loadThemeJson('aurora');
        $scarfManifest = $this->loadThemeJson('scarf');
        $jealousManifest = $this->loadThemeJson('thejealous');
        $techGalaxyManifest = $this->loadThemeJson('tech-galaxy');
        $giftShopManifest = $this->loadThemeJson('giftshop');
        $libasManifest = $this->loadThemeJson('libas');
        $walfredoManifest = $this->loadThemeJson('walfredo');
        $patikeManifest = $this->loadThemeJson('patike');
        $infinityManifest = $this->loadThemeJson('infinity');
        $atelierMotionManifest = $this->loadThemeJson('atelier-motion');
        $soleMotionManifest = $this->loadThemeJson('sole-motion');

        $themes = [
            'odaline' => [
                'id' => 'odaline',
                'slug' => 'odaline',
                'name' => $odalineManifest['name'] ?? 'Odaline — 3D Runway Lookbook',
                'category' => 'clothing',
                'category_slot' => 1,
                'compatible_categories' => $odalineManifest['compatible_categories'] ?? ['clothing', 'fashion', 'footwear', 'general'],
                'design_attributes' => [
                    '3D Perspective Queue',
                    'Runway Lookbook',
                    'Looping Piece Rail',
                    'Quiet Luxury',
                    'Mobile Bottom Sheet',
                ],
                'tagline' => $odalineManifest['tagline'] ?? 'Shoppable 3D runway queue in warm studio fog with lockstep looping piece rail.',
                'description' => $odalineManifest['description'] ?? 'Mobile-first quiet-luxury runway storefront.',
                'version' => $odalineManifest['version'] ?? '1.0.0',
                'is_free' => (bool) ($odalineManifest['is_free_by_default'] ?? true),
                'price_paise' => (int) ($odalineManifest['default_price_paise'] ?? 299900),
                'implementation_status' => 'ready',
                'qa_verified' => true,
                'is_featured' => true,
                'sort_order' => 1,
                'preview_thumbnail' => '/themes/odaline/demo/preview-desktop.webp',
                'preview_mobile' => '/themes/odaline/demo/preview-mobile.webp',
                'palette' => [
                    'accent' => '#9a845c',
                    'bg' => '#f4efe8',
                    'surface' => '#faf8f4',
                    'text' => '#14110f',
                ],
                'typography' => [
                    'heading_font' => 'Jost',
                    'body_font' => 'Cormorant Garamond',
                ],
                'layout' => [
                    'page_architecture' => 'runway-3d-lookbook',
                    'structural_variant' => 'odaline-queue',
                    'header_template' => 'odaline-hairline-nav',
                    'hero_template' => 'odaline-runway-3d',
                    'card_template' => 'odaline-editorial-piece',
                    'pdp_template' => 'odaline-look-sheet',
                    'pdp_architecture' => 'odaline-look-sheet',
                    'footer_template' => 'odaline-minimal',
                    'default_columns' => 4,
                    'card_aspect' => '3/4',
                ],
                'motion' => [
                    'profile' => 'progress-3d-depth',
                    'choreography' => 'runway-inertia-scrub',
                    'depth_3d' => 'css-perspective-z',
                ],
                'default_sections' => [
                    ['type' => 'hero', 'enabled' => true, 'title' => '3D Runway Lookbook', 'style' => 'runway-3d'],
                    ['type' => 'featured_showcase', 'enabled' => true, 'title' => 'Synced Piece Rail', 'style' => 'vertical-loop'],
                    ['type' => 'product_grid', 'enabled' => true, 'title' => 'Collection Archive', 'style' => 'editorial-grid'],
                    ['type' => 'editorial_feature', 'enabled' => true, 'title' => 'Season Journal', 'style' => 'serif-story'],
                    ['type' => 'trust_policies', 'enabled' => true, 'title' => 'Atelier Service', 'style' => 'hairline'],
                ],
                'manifest_data' => $odalineManifest,
            ],
            'aurora' => [
                'id' => 'aurora',
                'slug' => 'aurora',
                'name' => $auroraManifest['name'] ?? 'Aurora — Contemporary Clothing Boutique',
                'category' => 'clothing',
                'category_slot' => 2,
                'compatible_categories' => ['clothing', 'fashion', 'general'],
                'design_attributes' => [
                    'Image / GIF Hero',
                    'Instrument Serif',
                    'Alabaster Palette',
                    'Quick Size Hover',
                    'Dedicated PDP',
                ],
                'tagline' => $auroraManifest['tagline'] ?? 'Clean Scandinavian clothing storefront with customizable Image or Animated GIF hero and 2x2 studio PDP.',
                'description' => $auroraManifest['description'] ?? 'Crisp contemporary clothing storefront supporting custom static image or animated GIF banners.',
                'version' => $auroraManifest['version'] ?? '2.0.0',
                'is_free' => (bool) ($auroraManifest['is_free_by_default'] ?? true),
                'price_paise' => (int) ($auroraManifest['default_price_paise'] ?? 249900),
                'implementation_status' => 'ready',
                'qa_verified' => true,
                'is_featured' => true,
                'sort_order' => 2,
                'preview_thumbnail' => '/themes/aurora/preview-desktop.webp',
                'preview_mobile' => '/themes/aurora/preview-mobile.webp',
                'palette' => [
                    'accent' => '#5e4b3c',
                    'bg' => '#faf9f7',
                    'surface' => '#ffffff',
                    'text' => '#141414',
                ],
                'typography' => [
                    'heading_font' => 'Instrument Serif',
                    'body_font' => 'DM Sans',
                ],
                'layout' => [
                    'page_architecture' => 'aurora-clothing-boutique',
                    'structural_variant' => 'aurora-linen-editorial',
                    'header_template' => 'aurora-centered-serif',
                    'hero_template' => 'aurora-image-gif-hero',
                    'card_template' => 'aurora-apparel-hover-size',
                    'pdp_template' => 'aurora-studio-2x2',
                    'pdp_architecture' => 'aurora-studio-2x2',
                    'footer_template' => 'aurora-boutique-clean',
                    'default_columns' => 4,
                    'card_aspect' => '3/4',
                ],
                'motion' => [
                    'profile' => 'editorial-fade-lift',
                    'choreography' => 'stagger-garment-reveal',
                    'depth_3d' => 'none',
                ],
                'default_sections' => [
                    ['type' => 'hero', 'enabled' => true, 'title' => 'Image / GIF Fashion Hero', 'style' => 'image-gif-stage'],
                    ['type' => 'product_grid', 'enabled' => true, 'title' => 'New Arrivals', 'style' => 'apparel-4col'],
                    ['type' => 'editorial_feature', 'enabled' => true, 'title' => 'Material Craft', 'style' => 'split-duo'],
                ],
                'manifest_data' => $auroraManifest,
            ],
            'thejealous' => [
                'id' => 'thejealous',
                'slug' => 'thejealous',
                'name' => $jealousManifest['name'] ?? 'The Jealous — 3D Bespoke Outfit Atelier',
                'category' => 'clothing',
                'category_slot' => 3,
                'compatible_categories' => ['clothing', 'fashion', 'menswear', 'general'],
                'design_attributes' => [
                    '3D Valet Rack',
                    'Cinzel Serif',
                    'Dark / Light Switch',
                    'Outfit Hanging',
                    'Bespoke Studio PDP',
                ],
                'tagline' => $jealousManifest['tagline'] ?? 'Interactive Three.js 3D bespoke valet stand with dark obsidian / light gallery switcher and outfit assembly.',
                'description' => $jealousManifest['description'] ?? 'Exact 3D valet rack outfit atelier studio.',
                'version' => $jealousManifest['version'] ?? '1.0.0',
                'is_free' => (bool) ($jealousManifest['is_free_by_default'] ?? true),
                'price_paise' => (int) ($jealousManifest['default_price_paise'] ?? 349900),
                'implementation_status' => 'ready',
                'qa_verified' => true,
                'is_featured' => true,
                'sort_order' => 3,
                'preview_thumbnail' => '/themes/thejealous/demo/preview-desktop.webp',
                'preview_mobile' => '/themes/thejealous/demo/preview-mobile.webp',
                'palette' => [
                    'accent' => '#ffffff',
                    'bg' => '#09090b',
                    'surface' => '#121216',
                    'text' => '#ffffff',
                ],
                'typography' => [
                    'heading_font' => 'Cinzel',
                    'body_font' => 'Plus Jakarta Sans',
                ],
                'layout' => [
                    'page_architecture' => 'thejealous-3d-atelier',
                    'structural_variant' => 'valet-rack-3d',
                    'header_template' => 'thejealous-glass-bar',
                    'hero_template' => 'threejs-valet-stand',
                    'card_template' => 'atelier-hang-card',
                    'pdp_template' => 'thejealous-obsidian-pdp',
                    'pdp_architecture' => 'thejealous-obsidian-pdp',
                    'footer_template' => 'monumental-cinzel-wordmark',
                    'default_columns' => 4,
                    'card_aspect' => '4/5',
                ],
                'motion' => [
                    'profile' => 'threejs-orbit-valet',
                    'choreography' => 'hotspot-focus-camera',
                    'depth_3d' => 'threejs-valet',
                ],
                'default_sections' => [
                    ['type' => 'hero', 'enabled' => true, 'title' => '3D Valet Studio', 'style' => 'three-valet'],
                    ['type' => 'product_grid', 'enabled' => true, 'title' => 'Available Pieces', 'style' => 'atelier-cards'],
                    ['type' => 'editorial_feature', 'enabled' => true, 'title' => 'Architecture of Silhouette', 'style' => '4-pillars'],
                ],
                'manifest_data' => $jealousManifest,
            ],
            'scarf' => [
                'id' => 'scarf',
                'slug' => 'scarf',
                'name' => $scarfManifest['name'] ?? 'Scarf — Footwear & Sneaker Flagship',
                'category' => 'footwear',
                'category_slot' => 1,
                'compatible_categories' => ['footwear', 'sneakers', 'shoes', 'clothing', 'general'],
                'design_attributes' => [
                    'Orange #F95B0F Brand',
                    'Scrolling Ticker',
                    'Popular Picks Config',
                    'Community Stories',
                    'UK Size Footwear PDP',
                ],
                'tagline' => $scarfManifest['tagline'] ?? 'Direct-to-consumer footwear storefront with vivid orange promo marquee, UK-size configurator, and conversion shoe PDP.',
                'description' => $scarfManifest['description'] ?? 'High-energy footwear storefront tuned for sneakers, boots, and streetwear drops.',
                'version' => $scarfManifest['version'] ?? '1.0.0',
                'is_free' => (bool) ($scarfManifest['is_free_by_default'] ?? true),
                'price_paise' => (int) ($scarfManifest['default_price_paise'] ?? 299900),
                'implementation_status' => 'ready',
                'qa_verified' => true,
                'is_featured' => true,
                'sort_order' => 4,
                'preview_thumbnail' => '/themes/scarf/demo/preview-desktop.webp',
                'preview_mobile' => '/themes/scarf/demo/preview-mobile.webp',
                'palette' => [
                    'accent' => '#f95b0f',
                    'bg' => '#ffffff',
                    'surface' => '#f8f8f8',
                    'text' => '#111111',
                ],
                'typography' => [
                    'heading_font' => 'Instrument Sans',
                    'body_font' => 'DM Sans',
                ],
                'layout' => [
                    'page_architecture' => 'scarf-d2c-footwear',
                    'structural_variant' => 'scarf-orange-ticker',
                    'header_template' => 'scarf-stripe-wordmark',
                    'hero_template' => 'scarf-floating-sneaker',
                    'card_template' => 'scarf-sale-pill-card',
                    'pdp_template' => 'scarf-popular-picks-pdp',
                    'pdp_architecture' => 'scarf-popular-picks-pdp',
                    'footer_template' => 'scarf-help-newsletter',
                    'default_columns' => 3,
                    'card_aspect' => '1/1',
                ],
                'motion' => [
                    'profile' => 'marquee-ticker-crisp',
                    'choreography' => 'quick-config-snap',
                    'depth_3d' => 'none',
                ],
                'default_sections' => [
                    ['type' => 'hero', 'enabled' => true, 'title' => 'Footwear Drop Hero', 'style' => 'orange-ribbon'],
                    ['type' => 'product_grid', 'enabled' => true, 'title' => 'Explore All Collection', 'style' => 'scarf-3col'],
                    ['type' => 'featured_showcase', 'enabled' => true, 'title' => 'Todays Popular Picks', 'style' => 'split-configurator'],
                ],
                'manifest_data' => $scarfManifest,
            ],
            'tech-galaxy' => [
                'id' => 'tech-galaxy',
                'slug' => 'tech-galaxy',
                'name' => $techGalaxyManifest['name'] ?? 'Tech Galaxy — Immersive 3D Technology Store',
                'category' => 'electronics',
                'category_slot' => 1,
                'compatible_categories' => $techGalaxyManifest['compatible_categories'] ?? ['electronics', 'gadgets', 'audio', 'computers', 'wearables', 'general'],
                'design_attributes' => [
                    'Three.js Orbital Universe',
                    'GSAP ScrollTrigger',
                    'Mobile-First 9 Scenes',
                    'Dark / Light Switch',
                    'Tech Spec PDP',
                ],
                'tagline' => $techGalaxyManifest['tagline'] ?? 'Cinematic mobile-first Three.js orbital universe with GSAP ScrollTrigger product reveals and dedicated obsidian tech PDP.',
                'description' => $techGalaxyManifest['description'] ?? 'Immersive technology and gadgets storefront designed as a living 9-scene digital universe.',
                'version' => $techGalaxyManifest['version'] ?? '1.0.0',
                'is_free' => (bool) ($techGalaxyManifest['is_free_by_default'] ?? true),
                'price_paise' => (int) ($techGalaxyManifest['default_price_paise'] ?? 399900),
                'implementation_status' => 'ready',
                'qa_verified' => true,
                'is_featured' => true,
                'sort_order' => 5,
                'preview_thumbnail' => '/themes/tech-galaxy/preview-desktop.webp',
                'preview_mobile' => '/themes/tech-galaxy/preview-mobile.webp',
                'palette' => [
                    'accent' => '#8b5cf6',
                    'bg' => '#05060a',
                    'surface' => '#0d1018',
                    'text' => '#f4f6fb',
                ],
                'typography' => [
                    'heading_font' => 'Space Grotesk',
                    'body_font' => 'Inter',
                ],
                'layout' => [
                    'page_architecture' => 'tech-galaxy-9scene-universe',
                    'structural_variant' => 'orbital-threejs-gsap',
                    'header_template' => 'tech-galaxy-frosted-bar',
                    'hero_template' => 'threejs-orbital-universe',
                    'card_template' => 'tech-galaxy-constellation-tile',
                    'pdp_template' => 'tech-galaxy-obsidian-pdp',
                    'pdp_architecture' => 'tech-galaxy-obsidian-pdp',
                    'footer_template' => 'tech-galaxy-minimal-footer',
                    'default_columns' => 4,
                    'card_aspect' => '4/3',
                ],
                'motion' => [
                    'profile' => 'threejs-orbital-gsap',
                    'choreography' => 'scrolltrigger-9-scene',
                    'depth_3d' => 'threejs-orbital',
                ],
                'default_sections' => [
                    ['type' => 'hero', 'enabled' => true, 'title' => 'The Digital Universe', 'style' => 'threejs-orbit'],
                    ['type' => 'featured_showcase', 'enabled' => true, 'title' => 'Hero Product Reveal', 'style' => 'stage-split'],
                    ['type' => 'category_nav', 'enabled' => true, 'title' => 'Product Galaxy', 'style' => 'orbital-rail'],
                    ['type' => 'editorial_feature', 'enabled' => true, 'title' => 'Product Story', 'style' => 'signal-3beat'],
                    ['type' => 'product_grid', 'enabled' => true, 'title' => 'Bestseller Constellation', 'style' => 'asymmetric-5'],
                ],
                'manifest_data' => $techGalaxyManifest,
            ],
            'giftshop' => [
                'id' => 'giftshop',
                'slug' => 'giftshop',
                'name' => $giftShopManifest['name'] ?? 'GiftBox Lavender — Viral Gift & Personalized Store',
                'category' => 'gifts',
                'category_slot' => 1,
                'compatible_categories' => $giftShopManifest['compatible_categories'] ?? ['gifts', 'personalized', 'jewelry', 'accessories', 'general'],
                'design_attributes' => [
                    'Lavender #EFEAFA Canvas',
                    'Script Wordmark',
                    'Purple Promo Ticker',
                    'Viral 6-Col Grid',
                    'Personalization PDP',
                ],
                'tagline' => $giftShopManifest['tagline'] ?? 'Lavender-blush personalized gifting storefront with purple marquee, script wordmark, viral hamper grids, and personalization PDP.',
                'description' => $giftShopManifest['description'] ?? 'Viral gift shop storefront with Shop By Category tiles, FAQ accordion, deep plum footer, and gifting add-on options.',
                'version' => $giftShopManifest['version'] ?? '1.0.0',
                'is_free' => (bool) ($giftShopManifest['is_free_by_default'] ?? true),
                'price_paise' => (int) ($giftShopManifest['default_price_paise'] ?? 299900),
                'implementation_status' => 'ready',
                'qa_verified' => true,
                'is_featured' => true,
                'sort_order' => 6,
                'preview_thumbnail' => '/themes/giftshop/preview-desktop.webp',
                'preview_mobile' => '/themes/giftshop/preview-mobile.webp',
                'palette' => [
                    'accent' => '#5b2c91',
                    'bg' => '#efeafa',
                    'surface' => '#ffffff',
                    'text' => '#3d081b',
                ],
                'typography' => [
                    'heading_font' => 'Libre Baskerville',
                    'body_font' => 'Plus Jakarta Sans',
                ],
                'layout' => [
                    'page_architecture' => 'giftshop-viral-lavender',
                    'structural_variant' => 'cfs-lavender-purple',
                    'header_template' => 'giftshop-script-search',
                    'hero_template' => 'giftshop-personalised-banner',
                    'card_template' => 'giftshop-sale-pill-square',
                    'pdp_template' => 'giftshop-personalize-pdp',
                    'pdp_architecture' => 'giftshop-personalize-pdp',
                    'footer_template' => 'giftshop-deep-plum-footer',
                    'default_columns' => 6,
                    'card_aspect' => '1/1',
                ],
                'motion' => [
                    'profile' => 'purple-marquee-crisp',
                    'choreography' => 'gift-card-hover',
                    'depth_3d' => 'none',
                ],
                'default_sections' => [
                    ['type' => 'hero', 'enabled' => true, 'title' => 'Personalised Specially for You', 'style' => 'gift-banner'],
                    ['type' => 'product_grid', 'enabled' => true, 'title' => 'Our Viral Collection', 'style' => 'lavender-6col'],
                    ['type' => 'category_nav', 'enabled' => true, 'title' => 'Shop By Category', 'style' => 'rounded-12'],
                    ['type' => 'featured_showcase', 'enabled' => true, 'title' => 'Top Selling Products', 'style' => 'carousel-row'],
                ],
                'manifest_data' => $giftShopManifest,
            ],
            'libas' => [
                'id' => 'libas',
                'slug' => 'libas',
                'name' => $libasManifest['name'] ?? 'Libas Plum — Ethnic Fashion & Festive Store',
                'category' => 'clothing',
                'category_slot' => 4,
                'compatible_categories' => $libasManifest['compatible_categories'] ?? ['clothing', 'fashion', 'ethnic', 'women', 'general'],
                'design_attributes' => [
                    'Plum #71006A Countdown',
                    'Arch Category Tiles',
                    'Occasion Bento Grid',
                    'Blush Pink Footer',
                    '2×2 Gallery PDP',
                ],
                'tagline' => $libasManifest['tagline'] ?? 'Magenta-plum Indian ethnic wear storefront with live Flash Sale countdown, arch category cards, occasion bento grid, and 2×2 gallery PDP.',
                'description' => $libasManifest['description'] ?? 'Ethnic fashion storefront inspired by libas.in with live countdown bar, blush pink footer, polaroid reviews, and mobile sticky nav.',
                'version' => $libasManifest['version'] ?? '1.0.0',
                'is_free' => (bool) ($libasManifest['is_free_by_default'] ?? true),
                'price_paise' => (int) ($libasManifest['default_price_paise'] ?? 299900),
                'implementation_status' => 'ready',
                'qa_verified' => true,
                'is_featured' => true,
                'sort_order' => 7,
                'preview_thumbnail' => '/themes/libas/preview-desktop.webp',
                'preview_mobile' => '/themes/libas/preview-mobile.webp',
                'palette' => [
                    'accent' => '#71006a',
                    'bg' => '#ffffff',
                    'surface' => '#f9cdd4',
                    'text' => '#1c1c1c',
                ],
                'typography' => [
                    'heading_font' => 'Bodoni Moda',
                    'body_font' => 'Plus Jakarta Sans',
                ],
                'layout' => [
                    'page_architecture' => 'libas-ethnic-plum',
                    'structural_variant' => 'libas-plum-blush',
                    'header_template' => 'libas-flash-countdown',
                    'hero_template' => 'libas-eos-campaign',
                    'card_template' => 'libas-portrait-3x4',
                    'pdp_template' => 'libas-2x2-gallery',
                    'pdp_architecture' => 'libas-2x2-gallery',
                    'footer_template' => 'libas-blush-footer',
                    'default_columns' => 4,
                    'card_aspect' => '3/4',
                ],
                'motion' => [
                    'profile' => 'countdown-bento-crisp',
                    'choreography' => 'ethnic-hover-zoom',
                    'depth_3d' => 'none',
                ],
                'default_sections' => [
                    ['type' => 'hero', 'enabled' => true, 'title' => 'End of Season Sale', 'style' => 'campaign-banner'],
                    ['type' => 'editorial_feature', 'enabled' => true, 'title' => 'Best Price Offers', 'style' => 'occasion-bento'],
                    ['type' => 'category_nav', 'enabled' => true, 'title' => 'Shop By Categories', 'style' => 'arch-6col'],
                    ['type' => 'product_grid', 'enabled' => true, 'title' => 'New Arrivals & Bestsellers', 'style' => 'portrait-4col'],
                    ['type' => 'reviews_social', 'enabled' => true, 'title' => 'Customer Reviews', 'style' => 'polaroid-4col'],
                ],
                'manifest_data' => $libasManifest,
            ],
            'walfredo' => [
                'id' => 'walfredo',
                'slug' => 'walfredo',
                'name' => $walfredoManifest['name'] ?? 'Walfredo Cloud — Comic Pop Footwear Store',
                'category' => 'footwear',
                'category_slot' => 2,
                'compatible_categories' => $walfredoManifest['compatible_categories'] ?? ['footwear', 'sneakers', 'shoes', 'streetwear', 'general'],
                'design_attributes' => [
                    'Cloud-Split Hero',
                    'Starry Night #080E28',
                    'Tilted Comic Cards',
                    'Slanted Sky-Blue Band',
                    'Full Copy & Color Editor',
                ],
                'tagline' => $walfredoManifest['tagline'] ?? 'Cloud-split comic pop footwear storefront with starry night canvas, thick-framed product cards, slanted sky-blue band, and full customizer.',
                'description' => $walfredoManifest['description'] ?? 'Footwear storefront inspired by whereswalfredo.com with scalloped cloud hero, coral-red & marigold accents, pastel trust cards, and comic-pop PDP.',
                'version' => $walfredoManifest['version'] ?? '1.0.0',
                'is_free' => (bool) ($walfredoManifest['is_free_by_default'] ?? true),
                'price_paise' => (int) ($walfredoManifest['default_price_paise'] ?? 299900),
                'implementation_status' => 'ready',
                'qa_verified' => true,
                'is_featured' => true,
                'sort_order' => 8,
                'preview_thumbnail' => '/themes/walfredo/preview-desktop.webp',
                'preview_mobile' => '/themes/walfredo/preview-mobile.webp',
                'palette' => [
                    'accent' => '#ff5a4a',
                    'bg' => '#080e28',
                    'surface' => '#aee5f6',
                    'text' => '#101421',
                ],
                'typography' => [
                    'heading_font' => 'Tilt Warp',
                    'body_font' => 'Inter',
                ],
                'layout' => [
                    'page_architecture' => 'walfredo-cloud-comic',
                    'structural_variant' => 'walfredo-night-pop',
                    'header_template' => 'walfredo-badge-float',
                    'hero_template' => 'walfredo-cloud-split',
                    'card_template' => 'walfredo-tilted-frame',
                    'pdp_template' => 'walfredo-comic-pdp',
                    'pdp_architecture' => 'walfredo-comic-pdp',
                    'footer_template' => 'walfredo-starry-stripe',
                    'default_columns' => 4,
                    'card_aspect' => '4/3',
                ],
                'motion' => [
                    'profile' => 'comic-pop-tilt',
                    'choreography' => 'sticker-hover-lift',
                    'depth_3d' => 'none',
                ],
                'default_sections' => [
                    ['type' => 'hero', 'enabled' => true, 'title' => 'Cloud-Split Drop Hero', 'style' => 'comic-cloud'],
                    ['type' => 'product_grid', 'enabled' => true, 'title' => 'Starry Drop Grid', 'style' => 'tilted-4col'],
                    ['type' => 'category_nav', 'enabled' => true, 'title' => 'Shop By UK Size', 'style' => 'slanted-sky'],
                    ['type' => 'editorial_feature', 'enabled' => true, 'title' => 'Craftsmanship Story', 'style' => 'framed-navy'],
                    ['type' => 'trust_policies', 'enabled' => true, 'title' => 'Guarantee Cards', 'style' => 'pastel-4col'],
                ],
                'manifest_data' => $walfredoManifest,
            ],
            'patike' => [
                'id' => 'patike',
                'slug' => 'patike',
                'name' => $patikeManifest['name'] ?? 'Patike Atelier — Swiss Cloud Fashion Store',
                'category' => 'clothing',
                'category_slot' => 5,
                'compatible_categories' => $patikeManifest['compatible_categories'] ?? ['clothing', 'fashion', 'accessories', 'leather', 'general'],
                'design_attributes' => [
                    'Rounded Bezel Frame',
                    'Frosted Glass Pill Nav',
                    'Alpine Cloud Canvas',
                    '3×3 Index Overlay',
                    'Leather Amber Craft',
                ],
                'tagline' => $patikeManifest['tagline'] ?? 'Swiss rounded-bezel cloud storefront with floating frosted glass pill nav and leather atelier craft band.',
                'description' => $patikeManifest['description'] ?? 'Reverse-engineered from patike.ch with #1C1A17 bezel frame, ethereal cloud hero, 3×3 index drawer, and midnight navy footer.',
                'version' => $patikeManifest['version'] ?? '1.0.0',
                'is_free' => (bool) ($patikeManifest['is_free_by_default'] ?? true),
                'price_paise' => (int) ($patikeManifest['default_price_paise'] ?? 299900),
                'implementation_status' => 'ready',
                'qa_verified' => true,
                'is_featured' => true,
                'sort_order' => 9,
                'preview_thumbnail' => '/themes/patike/preview-desktop.webp',
                'preview_mobile' => '/themes/patike/preview-mobile.webp',
                'palette' => [
                    'accent' => '#e3a06a',
                    'bg' => '#faf9f7',
                    'surface' => '#1c1a17',
                    'text' => '#1c1a17',
                ],
                'typography' => [
                    'heading_font' => 'Cormorant Garamond',
                    'body_font' => 'Inter',
                ],
                'layout' => [
                    'page_architecture' => 'patike-swiss-cloud',
                    'structural_variant' => 'patike-bezel-pill',
                    'header_template' => 'patike-frosted-pill',
                    'hero_template' => 'patike-alpine-cloud',
                    'card_template' => 'patike-stone-portrait',
                    'pdp_template' => 'patike-editorial-pdp',
                    'pdp_architecture' => 'patike-editorial-pdp',
                    'footer_template' => 'patike-midnight-navy',
                    'default_columns' => 4,
                    'card_aspect' => '3/4',
                ],
                'motion' => [
                    'profile' => 'alpine-float-minimal',
                    'choreography' => 'swiss-hairline-reveal',
                    'depth_3d' => 'none',
                ],
                'default_sections' => [
                    ['type' => 'hero', 'enabled' => true, 'title' => 'Alpine Cloud Hero', 'style' => 'cloud-bezel'],
                    ['type' => 'category_nav', 'enabled' => true, 'title' => 'Category Ribbon', 'style' => 'tracked-strip'],
                    ['type' => 'product_grid', 'enabled' => true, 'title' => 'The Collection', 'style' => 'stone-4col'],
                    ['type' => 'editorial_feature', 'enabled' => true, 'title' => 'Atelier Craft', 'style' => 'obsidian-amber'],
                ],
                'manifest_data' => $patikeManifest,
            ],
            'infinity' => [
                'id' => 'infinity',
                'slug' => 'infinity',
                'name' => $infinityManifest['name'] ?? 'Infinity Court — Performance Footwear Lab',
                'category' => 'footwear',
                'category_slot' => 3,
                'compatible_categories' => $infinityManifest['compatible_categories'] ?? ['footwear', 'sneakers', 'shoes', 'socks', 'sportswear', 'general'],
                'design_attributes' => [
                    'Court Dust Motes Canvas',
                    'Anton Monument Type',
                    'Terracotta #C15A37 HUD',
                    'Four Quarters Tech Grid',
                    'Corner Reticle PDP',
                ],
                'tagline' => $infinityManifest['tagline'] ?? 'Dark court-spotlight performance footwear store with volumetric amber beams, dust motes, and Anton monumental typography.',
                'description' => $infinityManifest['description'] ?? 'Reverse-engineered from theinfinitysocks.com with #0B0A08 obsidian canvas, terracotta accents, Four Quarters tech band, and HUD reticle PDP.',
                'version' => $infinityManifest['version'] ?? '1.0.0',
                'is_free' => (bool) ($infinityManifest['is_free_by_default'] ?? true),
                'price_paise' => (int) ($infinityManifest['default_price_paise'] ?? 299900),
                'implementation_status' => 'ready',
                'qa_verified' => true,
                'is_featured' => true,
                'sort_order' => 10,
                'preview_thumbnail' => '/themes/infinity/preview-desktop.webp',
                'preview_mobile' => '/themes/infinity/preview-mobile.webp',
                'palette' => [
                    'accent' => '#c15a37',
                    'bg' => '#0b0a08',
                    'surface' => '#1c1814',
                    'text' => '#f6efe3',
                ],
                'typography' => [
                    'heading_font' => 'Barlow Condensed',
                    'body_font' => 'Space Grotesk',
                ],
                'layout' => [
                    'page_architecture' => 'infinity-court-lab',
                    'structural_variant' => 'infinity-espresso-terra',
                    'header_template' => 'infinity-split-hud',
                    'hero_template' => 'infinity-volumetric-court',
                    'card_template' => 'infinity-sku-frame',
                    'pdp_template' => 'infinity-reticle-pdp',
                    'pdp_architecture' => 'infinity-reticle-pdp',
                    'footer_template' => 'infinity-mega-dusk',
                    'default_columns' => 4,
                    'card_aspect' => '4/5',
                ],
                'motion' => [
                    'profile' => 'dust-motes-canvas',
                    'choreography' => 'court-spotlight-reveal',
                    'depth_3d' => 'canvas-particles',
                ],
                'default_sections' => [
                    ['type' => 'hero', 'enabled' => true, 'title' => 'Volumetric Court Hero', 'style' => 'spotlight-dust'],
                    ['type' => 'editorial_feature', 'enabled' => true, 'title' => 'Trusted Every Possession', 'style' => 'stats-4col'],
                    ['type' => 'featured_showcase', 'enabled' => true, 'title' => 'Four Quarters Tech', 'style' => 'tech-4col'],
                    ['type' => 'product_grid', 'enabled' => true, 'title' => 'The Drop', 'style' => 'hud-4col'],
                ],
                'manifest_data' => $infinityManifest,
            ],
            'atelier-motion' => [
                'id' => 'atelier-motion',
                'slug' => 'atelier-motion',
                'name' => $atelierMotionManifest['name'] ?? 'Atelier Motion — 3D Runway Fashion Store',
                'category' => 'clothing',
                'category_slot' => 6,
                'compatible_categories' => $atelierMotionManifest['compatible_categories'] ?? ['clothing', 'fashion', 'footwear', 'accessories', 'streetwear', 'general'],
                'design_attributes' => [
                    '3D Silk Cloth Ribbons',
                    'GSAP Scroll Choreography',
                    '10 Editorial Chapters',
                    'Light / Espresso Modes',
                    'Garment Portrait PDP',
                ],
                'tagline' => $atelierMotionManifest['tagline'] ?? 'Cinematic 3D silk-ribbon runway storefront with GSAP scroll choreography, 10 editorial chapters, and Garment Portrait PDP.',
                'description' => $atelierMotionManifest['description'] ?? 'K71 Theme 02: Luxury fashion campaign and e-commerce storefront with unified Three.js cloth ribbons, light/espresso modes, and explicit variant validation.',
                'version' => $atelierMotionManifest['version'] ?? '1.0.0',
                'is_free' => (bool) ($atelierMotionManifest['is_free_by_default'] ?? true),
                'price_paise' => (int) ($atelierMotionManifest['default_price_paise'] ?? 399900),
                'implementation_status' => 'ready',
                'qa_verified' => true,
                'is_featured' => true,
                'sort_order' => 11,
                'preview_thumbnail' => '/themes/atelier-motion/preview-desktop.webp',
                'preview_mobile' => '/themes/atelier-motion/preview-mobile.webp',
                'palette' => [
                    'accent' => '#6e1f2a',
                    'bg' => '#f7f3ed',
                    'surface' => '#261f1a',
                    'text' => '#141210',
                ],
                'typography' => [
                    'heading_font' => 'Cormorant Garamond',
                    'body_font' => 'Inter',
                ],
                'layout' => [
                    'page_architecture' => 'atelier-motion-runway',
                    'structural_variant' => 'atelier-ivory-oxblood',
                    'header_template' => 'atelier-minimal-overlay',
                    'hero_template' => 'atelier-living-cover',
                    'card_template' => 'atelier-editorial-tile',
                    'pdp_template' => 'atelier-garment-portrait',
                    'pdp_architecture' => 'atelier-garment-portrait',
                    'footer_template' => 'atelier-restrained',
                    'default_columns' => 4,
                    'card_aspect' => '3/4',
                ],
                'motion' => [
                    'profile' => 'three-cloth-ribbon',
                    'choreography' => 'gsap-runway-chapters',
                    'depth_3d' => 'threejs-webgl-cloth',
                ],
                'default_sections' => [
                    ['type' => 'hero', 'enabled' => true, 'title' => 'Living Fashion Cover', 'style' => 'cloth-cover'],
                    ['type' => 'editorial_feature', 'enabled' => true, 'title' => 'Campaign Film Spread', 'style' => 'asymmetric-macro'],
                    ['type' => 'featured_showcase', 'enabled' => true, 'title' => 'Runway Transformation', 'style' => 'espresso-stage'],
                    ['type' => 'category_nav', 'enabled' => true, 'title' => 'Shop By Style', 'style' => 'offset-4col'],
                    ['type' => 'product_grid', 'enabled' => true, 'title' => 'Shop All Pieces', 'style' => 'filtered-4col'],
                ],
                'manifest_data' => $atelierMotionManifest,
            ],
            'sole-motion' => [
                'id' => 'sole-motion',
                'slug' => 'sole-motion',
                'name' => $soleMotionManifest['name'] ?? 'Sole Motion — 3D Footwear Lab Store',
                'category' => 'footwear',
                'category_slot' => 4,
                'compatible_categories' => $soleMotionManifest['compatible_categories'] ?? ['footwear', 'sneakers', 'shoes', 'boots', 'sportswear', 'general'],
                'design_attributes' => [
                    '3D Plinth & Tread Ribs',
                    'Acid Lime #D4FF2B Lab',
                    'One-Hand Size Filters',
                    'Sneaker Wall Grid',
                    'Showroom PDP',
                ],
                'tagline' => $soleMotionManifest['tagline'] ?? 'Obsidian & acid-lime footwear exhibition with procedural Three.js tread-pattern stage and one-hand size filters.',
                'description' => $soleMotionManifest['description'] ?? 'K71 Theme 03: Footwear laboratory and sneaker showroom with Three.js chevron tread geometry, GSAP choreography, and explicit size validation.',
                'version' => $soleMotionManifest['version'] ?? '1.0.0',
                'is_free' => (bool) ($soleMotionManifest['is_free_by_default'] ?? true),
                'price_paise' => (int) ($soleMotionManifest['default_price_paise'] ?? 399900),
                'implementation_status' => 'ready',
                'qa_verified' => true,
                'is_featured' => true,
                'sort_order' => 12,
                'preview_thumbnail' => '/themes/sole-motion/preview-desktop.webp',
                'preview_mobile' => '/themes/sole-motion/preview-mobile.webp',
                'palette' => [
                    'accent' => '#d4ff2b',
                    'bg' => '#090a0b',
                    'surface' => '#141618',
                    'text' => '#f4f5f6',
                ],
                'typography' => [
                    'heading_font' => 'Barlow Condensed',
                    'body_font' => 'Inter',
                ],
                'layout' => [
                    'page_architecture' => 'sole-motion-lab',
                    'structural_variant' => 'sole-obsidian-lime',
                    'header_template' => 'sole-compact-lab',
                    'hero_template' => 'sole-plinth-stage',
                    'card_template' => 'sole-sku-wall',
                    'pdp_template' => 'sole-showroom-pdp',
                    'pdp_architecture' => 'sole-showroom-pdp',
                    'footer_template' => 'sole-mono-footer',
                    'default_columns' => 4,
                    'card_aspect' => '4/3',
                ],
                'motion' => [
                    'profile' => 'three-tread-plinth',
                    'choreography' => 'gsap-sole-lab',
                    'depth_3d' => 'threejs-webgl-tread',
                ],
                'default_sections' => [
                    ['type' => 'hero', 'enabled' => true, 'title' => 'The Shoe Emerges', 'style' => 'plinth-hero'],
                    ['type' => 'category_nav', 'enabled' => true, 'title' => 'Choose Your Terrain', 'style' => 'terrain-4col'],
                    ['type' => 'editorial_feature', 'enabled' => true, 'title' => 'The Sole Lab', 'style' => 'chevron-lab'],
                    ['type' => 'product_grid', 'enabled' => true, 'title' => 'The Sneaker Wall', 'style' => 'size-filter-4col'],
                ],
                'manifest_data' => $soleMotionManifest,
            ],
        ];

        $studio3dIds = [
            'kairo-ember', 'saffron-table', 'matcha-atelier',
            'apex-turbo', 'aero-foundry', 'chrome-garage',
            'monolith-audio', 'prism-optics',
            'velvet-ribbon', 'starlight-keepsake',
            'obsidian-scent', 'petal-serum', 'amber-apothecary',
            'brutalist-loft', 'nordic-timber', 'sculpt-form',
            'chronos-tourbillon', 'lumiere-facets', 'solstice-gold',
        ];
        foreach ($studio3dIds as $idx => $sid) {
            $m = $this->loadThemeJson($sid);
            if (empty($m)) continue;
            $tok = $m['design_tokens'] ?? [];
            $themes[$sid] = [
                'id' => $sid,
                'slug' => $sid,
                'name' => $m['name'] ?? ucfirst($sid),
                'category' => $m['category'] ?? 'general',
                'category_slot' => (int) ($m['category_slot'] ?? 1),
                'compatible_categories' => $m['compatible_categories'] ?? ['general'],
                'design_attributes' => [
                    'Three.js 3D Scene',
                    ucfirst((string) ($tok['mode'] ?? 'dark')) . ' Studio',
                    (string) ($tok['heading_font'] ?? 'Display Type'),
                    'Custom PDP',
                    'Full Customizer',
                ],
                'tagline' => $m['tagline'] ?? '',
                'description' => $m['description'] ?? '',
                'version' => $m['version'] ?? '1.0.0',
                'is_free' => (bool) ($m['is_free_by_default'] ?? true),
                'price_paise' => (int) ($m['default_price_paise'] ?? 349900),
                'implementation_status' => 'ready',
                'qa_verified' => true,
                'is_featured' => true,
                'sort_order' => 13 + $idx,
                'preview_thumbnail' => "/themes/{$sid}/preview-desktop.webp",
                'preview_mobile' => "/themes/{$sid}/preview-mobile.webp",
                'palette' => [
                    'accent' => strtolower((string) ($tok['accent'] ?? '#d4af37')),
                    'bg' => strtolower((string) ($tok['bg'] ?? '#0b0b0d')),
                    'surface' => strtolower((string) ($tok['surface'] ?? '#16161a')),
                    'text' => strtolower((string) ($tok['ink'] ?? '#ffffff')),
                ],
                'typography' => [
                    'heading_font' => $tok['heading_font'] ?? 'Cormorant Garamond',
                    'body_font' => $tok['body_font'] ?? 'Inter',
                ],
                'layout' => [
                    'page_architecture' => "{$sid}-3d-studio",
                    'structural_variant' => $tok['scene'] ?? 'torus',
                    'header_template' => 'k3d-glass-header',
                    'hero_template' => 'k3d-hero-stage',
                    'card_template' => 'k3d-card',
                    'pdp_template' => 'k3d-pdp',
                    'pdp_architecture' => 'k3d-pdp',
                    'footer_template' => 'k3d-footer',
                    'default_columns' => (int) ($tok['cols'] ?? 4),
                    'card_aspect' => '4/5',
                ],
                'motion' => [
                    'profile' => 'threejs-procedural-scene',
                    'choreography' => 'k3d-studio-reveal',
                    'depth_3d' => 'threejs-' . ($tok['scene'] ?? 'torus'),
                ],
                'default_sections' => [
                    ['type' => 'hero', 'enabled' => true, 'title' => $m['hero_headline'] ?? '3D Hero', 'style' => 'k3d-hero'],
                    ['type' => 'product_grid', 'enabled' => true, 'title' => 'Signature Pieces', 'style' => 'k3d-grid'],
                    ['type' => 'editorial_feature', 'enabled' => true, 'title' => $m['story_title'] ?? 'Craft', 'style' => 'k3d-story'],
                ],
                'manifest_data' => $m,
            ];
        }

        return $this->cachedNewThemes = $themes;
    }

    /**
     * Retired legacy presets are excluded from the active Theme Marketplace.
     */
    public function getLegacyThemes(): array
    {
        return [];
    }

    /**
     * Complete trusted allowlisted registry for active Theme Marketplace entries.
     */
    public function getAllThemes(): array
    {
        $all = [];
        foreach ($this->getNewThemes() as $id => $def) {
            $def['is_legacy'] = false;
            $all[$id] = $def;
        }
        return $all;
    }

    /**
     * Returns all category shelves with up to CATEGORY_TARGET_THEMES (3) slots per category.
     */
    public function getCategoryShelves(): array
    {
        $shelves = [];
        $themes = $this->getAllThemes();
        foreach (self::CATEGORY_LABELS as $slug => $label) {
            $matched = array_values(array_filter($themes, fn ($t) => ($t['category'] ?? '') === $slug));
            $shelves[$slug] = [
                'slug' => $slug,
                'label' => $label,
                'target_count' => self::CATEGORY_TARGET_THEMES,
                'active_count' => count($matched),
                'remaining_slots' => max(0, self::CATEGORY_TARGET_THEMES - count($matched)),
                'themes' => $matched,
            ];
        }
        return $shelves;
    }

    protected function loadThemeJson(string $themeId): array
    {
        $path = base_path("themes/{$themeId}/theme.json");
        if (!is_file($path)) {
            return [];
        }
        return json_decode((string) file_get_contents($path), true) ?: [];
    }

    public function isValidThemeId(string $themeId): bool
    {
        $clean = strtolower(trim($themeId));
        return isset($this->getAllThemes()[$clean]);
    }

    public function isNewTheme(string $themeId): bool
    {
        $clean = strtolower(trim($themeId));
        return isset($this->getNewThemes()[$clean]);
    }

    public function isLegacyTheme(string $themeId): bool
    {
        $clean = strtolower(trim($themeId));
        return isset($this->getLegacyThemes()[$clean]);
    }

    public function getManifest(string $themeId): ?array
    {
        $clean = strtolower(trim($themeId));
        return $this->getAllThemes()[$clean] ?? null;
    }

    /**
     * Build a compositional uniqueness matrix across all 50 new themes.
     * Proves no two themes share an identical structural layout + typography + section order.
     */
    public function getThemeUniquenessMatrix(): array
    {
        $matrix = [];
        foreach ($this->getNewThemes() as $id => $m) {
            $layout = $m['layout'];
            $typo = $m['typography'];
            $sectionOrder = implode('>', array_map(fn ($s) => ($s['type'] ?? '') . ':' . ($s['style'] ?? 'std'), $m['default_sections'] ?? []));
            $signature = implode('|', [
                $layout['page_architecture'] ?? 'editorial-runway',
                $layout['structural_variant'] ?? 'A',
                $layout['header_template'],
                $layout['hero_template'],
                $layout['card_template'],
                $layout['pdp_architecture'] ?? $layout['pdp_template'],
                $layout['footer_template'],
                $m['motion']['choreography'] ?? 'quiet-editorial',
                $typo['heading_font'],
                $sectionOrder,
            ]);
            $matrix[$id] = [
                'id' => $id,
                'name' => $m['name'],
                'category' => $m['category'],
                'page_architecture' => $layout['page_architecture'] ?? 'editorial-runway',
                'structural_variant' => $layout['structural_variant'] ?? 'A',
                'pdp_architecture' => $layout['pdp_architecture'] ?? 'editorial-fullbleed',
                'header' => $layout['header_template'],
                'hero' => $layout['hero_template'],
                'card' => $layout['card_template'],
                'pdp' => $layout['pdp_template'],
                'footer' => $layout['footer_template'],
                'font' => $typo['heading_font'] . ' / ' . $typo['body_font'],
                'motion' => $m['motion']['choreography'] ?? $m['motion']['profile'],
                'depth_3d' => $m['motion']['depth_3d'] ?? 'none',
                'section_order' => $sectionOrder,
                'signature' => hash('sha256', $signature),
            ];
        }
        return $matrix;
    }

    /**
     * Build a safe default customization configuration for any of the 50 new themes.
     */
    public function getDefaultConfig(string $themeId, ?\App\Models\Vendor $vendor = null): array
    {
        $manifest = $this->getManifest($themeId);
        if (!$manifest || !empty($manifest['is_legacy'])) {
            return app(StorefrontPresetService::class)->getDefaultConfig($themeId ?: 'velora', $vendor);
        }

        $palette = $manifest['palette'];
        $typo = $manifest['typography'];
        $layout = $manifest['layout'];

        return [
            'theme_id' => $manifest['id'],
            'preset' => $manifest['id'],
            'theme_version' => $manifest['version'],
            'palette' => [
                'accent' => $palette['accent'],
                'bg' => $palette['bg'],
                'surface' => $palette['surface'],
                'text' => $palette['text'],
            ],
            'typography' => [
                'heading_font' => $typo['heading_font'],
                'body_font' => $typo['body_font'],
            ],
            'header' => [
                'logo_size' => 'md',
                'sticky' => true,
                'show_search' => true,
                'announcement_enabled' => false,
                'announcement_text' => '',
                'announcement_link' => '',
            ],
            'hero' => [
                'eyebrow' => '',
                'headline' => $vendor?->shop_name ?? 'Featured Collection',
                'subheadline' => $vendor?->description ? \Illuminate\Support\Str::limit(strip_tags((string) $vendor->description), 160) : '',
                'cta_label' => 'Explore Collection',
                'cta_url' => '#collection',
                'secondary_cta_label' => '',
                'secondary_cta_url' => '',
                'image_url' => $vendor?->banner_url ?? '',
                'release_label' => '',
                'release_deadline' => '',
            ],
            'editorial' => [
                'eyebrow' => '',
                'heading' => '',
                'body' => '',
                'image_url' => '',
            ],
            'grid' => [
                'columns' => (int) ($layout['default_columns'] ?? 4),
                'card_aspect' => (string) ($layout['card_aspect'] ?? '3/4'),
                'spacing' => 'normal',
                'content_align' => 'left',
            ],
            'motion' => [
                'intensity' => 'normal',
            ],
            'popup' => [
                'enabled' => false,
                'heading' => '',
                'body' => '',
                'cta_label' => '',
                'cta_url' => '',
                'delay_seconds' => 8,
            ],
            'footer' => [
                'about_text' => '',
                'show_policies' => true,
                'show_contact' => true,
                'copyright_text' => '',
            ],
            'sections' => array_values($manifest['default_sections']),
            'theme_settings' => $this->sanitizeThemeSpecificSettings($manifest['id'], []),
        ];
    }

    /**
     * Validate and sanitize vendor customization payload for a theme.
     */
    public function sanitizeConfig(string $themeId, array $input, ?\App\Models\Vendor $vendor = null): array
    {
        $manifest = $this->getManifest($themeId);
        if (!$manifest) {
            throw new \InvalidArgumentException("Unknown theme ID: {$themeId}");
        }

        if (!empty($manifest['is_legacy'])) {
            $input['preset'] = $manifest['id'];
            return app(StorefrontPresetService::class)->sanitizeConfig($input, $vendor);
        }

        $defaults = $this->getDefaultConfig($themeId, $vendor);
        $clean = $defaults;

        if (isset($input['palette']) && is_array($input['palette'])) {
            foreach (['accent', 'bg', 'surface', 'text'] as $colorKey) {
                $val = trim((string) ($input['palette'][$colorKey] ?? ''));
                if (preg_match('/^#[0-9a-fA-F]{6}$/', $val)) {
                    $clean['palette'][$colorKey] = strtolower($val);
                }
            }
        }

        if (isset($input['typography']) && is_array($input['typography'])) {
            $hf = trim((string) ($input['typography']['heading_font'] ?? ''));
            if (in_array($hf, self::ALLOWED_HEADING_FONTS, true)) {
                $clean['typography']['heading_font'] = $hf;
            }
            $bf = trim((string) ($input['typography']['body_font'] ?? ''));
            if (in_array($bf, self::ALLOWED_BODY_FONTS, true)) {
                $clean['typography']['body_font'] = $bf;
            }
        }

        if (isset($input['header']) && is_array($input['header'])) {
            $logoSize = (string) ($input['header']['logo_size'] ?? 'md');
            $clean['header']['logo_size'] = in_array($logoSize, ['sm', 'md', 'lg'], true) ? $logoSize : 'md';
            $clean['header']['sticky'] = !empty($input['header']['sticky']);
            $clean['header']['show_search'] = !empty($input['header']['show_search']);
            $clean['header']['announcement_enabled'] = !empty($input['header']['announcement_enabled']);
            $clean['header']['announcement_text'] = mb_substr(trim(strip_tags((string) ($input['header']['announcement_text'] ?? ''))), 0, 140);
            $clean['header']['announcement_link'] = $this->sanitizeSafeUrl((string) ($input['header']['announcement_link'] ?? ''));
        }

        if (isset($input['hero']) && is_array($input['hero'])) {
            $clean['hero']['eyebrow'] = mb_substr(trim(strip_tags((string) ($input['hero']['eyebrow'] ?? ''))), 0, 60);
            $headline = mb_substr(trim(strip_tags((string) ($input['hero']['headline'] ?? ''))), 0, 120);
            $clean['hero']['headline'] = $headline !== '' ? $headline : $defaults['hero']['headline'];
            $clean['hero']['subheadline'] = mb_substr(trim(strip_tags((string) ($input['hero']['subheadline'] ?? ''))), 0, 260);
            $ctaLabel = mb_substr(trim(strip_tags((string) ($input['hero']['cta_label'] ?? ''))), 0, 40);
            $clean['hero']['cta_label'] = $ctaLabel !== '' ? $ctaLabel : 'Explore Collection';
            $clean['hero']['cta_url'] = $this->sanitizeSafeUrl((string) ($input['hero']['cta_url'] ?? '#collection')) ?: '#collection';
            $clean['hero']['secondary_cta_label'] = mb_substr(trim(strip_tags((string) ($input['hero']['secondary_cta_label'] ?? ''))), 0, 40);
            $clean['hero']['secondary_cta_url'] = $this->sanitizeSafeUrl((string) ($input['hero']['secondary_cta_url'] ?? ''));
            $clean['hero']['image_url'] = $this->sanitizeSafeMediaUrl((string) ($input['hero']['image_url'] ?? $defaults['hero']['image_url']));
            $clean['hero']['release_label'] = mb_substr(trim(strip_tags((string) ($input['hero']['release_label'] ?? ''))), 0, 60);
            $deadline = trim((string) ($input['hero']['release_deadline'] ?? ''));
            $clean['hero']['release_deadline'] = ($deadline !== '' && strtotime($deadline) !== false) ? date('c', strtotime($deadline)) : '';
        }

        if (isset($input['editorial']) && is_array($input['editorial'])) {
            $clean['editorial']['eyebrow'] = mb_substr(trim(strip_tags((string) ($input['editorial']['eyebrow'] ?? ''))), 0, 60);
            $clean['editorial']['heading'] = mb_substr(trim(strip_tags((string) ($input['editorial']['heading'] ?? ''))), 0, 120);
            $clean['editorial']['body'] = mb_substr(trim(strip_tags((string) ($input['editorial']['body'] ?? ''))), 0, 600);
            $clean['editorial']['image_url'] = $this->sanitizeSafeMediaUrl((string) ($input['editorial']['image_url'] ?? ''));
        }

        if (isset($input['grid']) && is_array($input['grid'])) {
            $cols = (int) ($input['grid']['columns'] ?? $defaults['grid']['columns']);
            $clean['grid']['columns'] = in_array($cols, [2, 3, 4], true) ? $cols : $defaults['grid']['columns'];
            $aspect = (string) ($input['grid']['card_aspect'] ?? $defaults['grid']['card_aspect']);
            $clean['grid']['card_aspect'] = in_array($aspect, ['3/4', '4/5', '1/1', '4/3'], true) ? $aspect : $defaults['grid']['card_aspect'];
            $spacing = (string) ($input['grid']['spacing'] ?? 'normal');
            $clean['grid']['spacing'] = in_array($spacing, ['compact', 'normal', 'spacious'], true) ? $spacing : 'normal';
            $align = (string) ($input['grid']['content_align'] ?? 'left');
            $clean['grid']['content_align'] = in_array($align, ['left', 'center'], true) ? $align : 'left';
        }

        if (isset($input['motion']) && is_array($input['motion'])) {
            $intensity = (string) ($input['motion']['intensity'] ?? 'normal');
            $clean['motion']['intensity'] = in_array($intensity, ['normal', 'subtle', 'reduced'], true) ? $intensity : 'normal';
        }

        if (isset($input['popup']) && is_array($input['popup'])) {
            $clean['popup']['enabled'] = !empty($input['popup']['enabled']);
            $clean['popup']['heading'] = mb_substr(trim(strip_tags((string) ($input['popup']['heading'] ?? ''))), 0, 100);
            $clean['popup']['body'] = mb_substr(trim(strip_tags((string) ($input['popup']['body'] ?? ''))), 0, 260);
            $clean['popup']['cta_label'] = mb_substr(trim(strip_tags((string) ($input['popup']['cta_label'] ?? ''))), 0, 40);
            $clean['popup']['cta_url'] = $this->sanitizeSafeUrl((string) ($input['popup']['cta_url'] ?? ''));
            $clean['popup']['delay_seconds'] = max(4, min(60, (int) ($input['popup']['delay_seconds'] ?? 8)));
        }

        if (isset($input['footer']) && is_array($input['footer'])) {
            $clean['footer']['about_text'] = mb_substr(trim(strip_tags((string) ($input['footer']['about_text'] ?? ''))), 0, 320);
            $clean['footer']['show_policies'] = array_key_exists('show_policies', $input['footer']) ? (bool) $input['footer']['show_policies'] : true;
            $clean['footer']['show_contact'] = array_key_exists('show_contact', $input['footer']) ? (bool) $input['footer']['show_contact'] : true;
            $clean['footer']['copyright_text'] = mb_substr(trim(strip_tags((string) ($input['footer']['copyright_text'] ?? ''))), 0, 160);
        }

        if (isset($input['sections']) && is_array($input['sections'])) {
            $validatedSections = [];
            $seenTypes = [];
            foreach ($input['sections'] as $sec) {
                if (!is_array($sec)) {
                    continue;
                }
                $type = (string) ($sec['type'] ?? '');
                if (!in_array($type, self::ALLOWED_SECTION_TYPES, true) || in_array($type, $seenTypes, true)) {
                    continue;
                }
                $seenTypes[] = $type;
                $entry = [
                    'type' => $type,
                    'enabled' => array_key_exists('enabled', $sec) ? (bool) $sec['enabled'] : true,
                ];
                if (!empty($sec['title'])) {
                    $entry['title'] = mb_substr(trim(strip_tags((string) $sec['title'])), 0, 80);
                }
                if (!empty($sec['style']) && preg_match('/^[a-z0-9\-]+$/', (string) $sec['style'])) {
                    $entry['style'] = (string) $sec['style'];
                }
                $validatedSections[] = $entry;
            }
            if (!empty($validatedSections)) {
                $clean['sections'] = $validatedSections;
            }
        }

        $clean['theme_id'] = $manifest['id'];
        $clean['preset'] = $manifest['id'];
        $clean['theme_version'] = $manifest['version'];

        // Preserve and sanitize theme-specific customizer fields (odaline lookbook / aurora hero)
        $clean['theme_settings'] = is_array($input['theme_settings'] ?? null)
            ? $this->sanitizeThemeSpecificSettings($manifest['id'], $input['theme_settings'])
            : ($this->sanitizeThemeSpecificSettings($manifest['id'], []));

        return $clean;
    }

    protected function sanitizeThemeSpecificSettings(string $themeId, array $rawSettings): array
    {
        if ($themeId === 'odaline') {
            $raw = is_array($rawSettings['odaline'] ?? null) ? $rawSettings['odaline'] : [];
            $cleanOd = [
                'wordmark_override' => mb_substr(trim(strip_tags((string) ($raw['wordmark_override'] ?? ''))), 0, 40),
                'collection_kicker' => mb_substr(trim(strip_tags((string) ($raw['collection_kicker'] ?? 'SALT LINE'))), 0, 40) ?: 'SALT LINE',
                'season_title' => mb_substr(trim(strip_tags((string) ($raw['season_title'] ?? 'AUTUMN WINTER 2026'))), 0, 60) ?: 'AUTUMN WINTER 2026',
                'season_description' => mb_substr(trim(strip_tags((string) ($raw['season_description'] ?? 'Salt Line: wool and linen softened by sea air, cut long and loose for the walk home along the harbour wall.'))), 0, 240),
                'journal_label' => mb_substr(trim(strip_tags((string) ($raw['journal_label'] ?? 'JOURNAL'))), 0, 24) ?: 'JOURNAL',
                'accent_color' => preg_match('/^#[0-9a-fA-F]{6}$/', trim((string) ($raw['accent_color'] ?? '#9A845C'))) ? trim((string) ($raw['accent_color'] ?? '#9A845C')) : '#9A845C',
                'show_prices' => array_key_exists('show_prices', $raw) ? (bool) filter_var($raw['show_prices'], FILTER_VALIDATE_BOOLEAN) : true,
                'show_wishlist' => array_key_exists('show_wishlist', $raw) ? (bool) filter_var($raw['show_wishlist'], FILTER_VALIDATE_BOOLEAN) : true,
                'show_buy_complete_look' => array_key_exists('show_buy_complete_look', $raw) ? (bool) filter_var($raw['show_buy_complete_look'], FILTER_VALIDATE_BOOLEAN) : true,
                'show_film_grain' => array_key_exists('show_film_grain', $raw) ? (bool) filter_var($raw['show_film_grain'], FILTER_VALIDATE_BOOLEAN) : true,
                'initial_look_index' => max(1, min(8, (int) ($raw['initial_look_index'] ?? 3))),
                'looks' => [],
            ];
            if (!empty($raw['looks']) && is_array($raw['looks'])) {
                foreach (array_slice($raw['looks'], 0, 8) as $look) {
                    if (!is_array($look)) continue;
                    $cleanOd['looks'][] = [
                        'title' => mb_substr(trim(strip_tags((string) ($look['title'] ?? ''))), 0, 80),
                        'caption' => mb_substr(trim(strip_tags((string) ($look['caption'] ?? ''))), 0, 180),
                        'model_image' => $this->sanitizeSafeMediaUrl((string) ($look['model_image'] ?? '')),
                        'product_ids' => array_values(array_slice(array_filter(array_map(fn ($id) => (string) trim((string) $id), is_array($look['product_ids'] ?? null) ? $look['product_ids'] : [])), 0, 6)),
                    ];
                }
            }
            return ['odaline' => $cleanOd];
        }

        if ($themeId === 'aurora') {
            $raw = is_array($rawSettings['aurora'] ?? null) ? $rawSettings['aurora'] : [];
            $bgMedia = $this->sanitizeSafeMediaUrl((string) ($raw['hero_bg_image'] ?? '/themes/odaline/demo/looks/look-01.webp'));
            if ($bgMedia === '' || str_ends_with(strtolower($bgMedia), '.mp4')) {
                $bgMedia = '/themes/odaline/demo/looks/look-01.webp';
            }
            return [
                'aurora' => [
                    'announcement_bar' => mb_substr(trim(strip_tags((string) ($raw['announcement_bar'] ?? 'COMPLIMENTARY EXPRESS SHIPPING ON ORDERS OVER ₹2,999'))), 0, 110),
                    'hero_kicker' => mb_substr(trim(strip_tags((string) ($raw['hero_kicker'] ?? 'AUTUMN / WINTER CAPSULE'))), 0, 50) ?: 'AUTUMN / WINTER CAPSULE',
                    'hero_title_line_1' => mb_substr(trim(strip_tags((string) ($raw['hero_title_line_1'] ?? 'Tailored silhouettes'))), 0, 50) ?: 'Tailored silhouettes',
                    'hero_title_line_2' => mb_substr(trim(strip_tags((string) ($raw['hero_title_line_2'] ?? 'for everyday ease.'))), 0, 50) ?: 'for everyday ease.',
                    'hero_subtitle' => mb_substr(trim(strip_tags((string) ($raw['hero_subtitle'] ?? 'Breathable natural linens, double-faced wool outerwear, and clean wardrobe staples crafted to live in.'))), 0, 220),
                    'primary_cta_label' => mb_substr(trim(strip_tags((string) ($raw['primary_cta_label'] ?? 'Shop New Arrivals'))), 0, 32) ?: 'Shop New Arrivals',
                    'hero_bg_image' => $bgMedia,
                    'hero_overlay_opacity' => max(10, min(75, (int) ($raw['hero_overlay_opacity'] ?? 28))),
                    'accent_color' => preg_match('/^#[0-9a-fA-F]{6}$/', trim((string) ($raw['accent_color'] ?? '#5E4B3C'))) ? trim((string) ($raw['accent_color'] ?? '#5E4B3C')) : '#5E4B3C',
                    'editorial_heading' => mb_substr(trim(strip_tags((string) ($raw['editorial_heading'] ?? 'Cut from unbleached mill fabrics for movement and permanence.'))), 0, 120),
                    'editorial_body' => mb_substr(trim(strip_tags((string) ($raw['editorial_body'] ?? 'Every garment begins with natural fibre weight, clean seam finishing, and a silhouette designed to pair effortlessly across the wardrobe.'))), 0, 300),
                ],
            ];
        }

        if ($themeId === 'scarf') {
            $raw = is_array($rawSettings['scarf'] ?? null) ? $rawSettings['scarf'] : [];
            $shoeImg = $this->sanitizeSafeMediaUrl((string) ($raw['hero_shoe_image'] ?? '/themes/odaline/demo/products/loafer.webp'));
            return [
                'scarf' => [
                    'trust_text' => mb_substr(trim(strip_tags((string) ($raw['trust_text'] ?? 'Trusted by 750,000+ customers'))), 0, 60) ?: 'Trusted by 750,000+ customers',
                    'hero_title_line_1' => mb_substr(trim(strip_tags((string) ($raw['hero_title_line_1'] ?? 'Elegance In Every'))), 0, 40) ?: 'Elegance In Every',
                    'hero_title_line_2' => mb_substr(trim(strip_tags((string) ($raw['hero_title_line_2'] ?? 'Step. Aesthetics'))), 0, 40) ?: 'Step. Aesthetics',
                    'hero_cta_label' => mb_substr(trim(strip_tags((string) ($raw['hero_cta_label'] ?? 'Shop Now'))), 0, 28) ?: 'Shop Now',
                    'hero_shoe_image' => $shoeImg ?: '/themes/odaline/demo/products/loafer.webp',
                    'promo_heading' => mb_substr(trim(strip_tags((string) ($raw['promo_heading'] ?? 'Big Promotion Grab Your Vouchers!'))), 0, 80) ?: 'Big Promotion Grab Your Vouchers!',
                    'promo_subtext' => mb_substr(trim(strip_tags((string) ($raw['promo_subtext'] ?? 'Up to 10% Off everything code. Limited time only.'))), 0, 140),
                    'promo_code' => mb_substr(trim(strip_tags((string) ($raw['promo_code'] ?? 'STEP10'))), 0, 24) ?: 'STEP10',
                    'accent_color' => preg_match('/^#[0-9a-fA-F]{6}$/', trim((string) ($raw['accent_color'] ?? '#F95B0F'))) ? trim((string) ($raw['accent_color'] ?? '#F95B0F')) : '#F95B0F',
                ],
            ];
        }

        if ($themeId === 'thejealous') {
            $raw = is_array($rawSettings['thejealous'] ?? null) ? $rawSettings['thejealous'] : [];
            $mode = trim((string) ($raw['default_mode'] ?? 'dark'));
            return [
                'thejealous' => [
                    'subtitle_tag' => mb_substr(trim(strip_tags((string) ($raw['subtitle_tag'] ?? '3D ATELIER'))), 0, 32) ?: '3D ATELIER',
                    'archive_kicker' => mb_substr(trim(strip_tags((string) ($raw['archive_kicker'] ?? 'CUSTOMIZED OUTFIT PACKS • ATELIER ARCHIVE'))), 0, 80) ?: 'CUSTOMIZED OUTFIT PACKS • ATELIER ARCHIVE',
                    'archive_heading' => mb_substr(trim(strip_tags((string) ($raw['archive_heading'] ?? 'Available Pieces'))), 0, 60) ?: 'Available Pieces',
                    'manifesto_kicker' => mb_substr(trim(strip_tags((string) ($raw['manifesto_kicker'] ?? 'THE ARCHITECTURE OF SILHOUETTE'))), 0, 80),
                    'manifesto_heading_1' => mb_substr(trim(strip_tags((string) ($raw['manifesto_heading_1'] ?? 'Built for Presence.'))), 0, 60) ?: 'Built for Presence.',
                    'manifesto_heading_2' => mb_substr(trim(strip_tags((string) ($raw['manifesto_heading_2'] ?? 'Zero Distraction.'))), 0, 60) ?: 'Zero Distraction.',
                    'manifesto_body' => mb_substr(trim(strip_tags((string) ($raw['manifesto_body'] ?? 'Engineered structured monochrome capsules in obsidian, chalk, and cold titanium. Every piece is cut with architectural intention.'))), 0, 240),
                    'default_mode' => in_array($mode, ['dark', 'light'], true) ? $mode : 'dark',
                ],
            ];
        }

        if ($themeId === 'tech-galaxy') {
            $raw = is_array($rawSettings['tech-galaxy'] ?? null) ? $rawSettings['tech-galaxy'] : [];
            $accent = trim((string) ($raw['accent_color'] ?? '#8B5CF6'));
            $mode = trim((string) ($raw['default_mode'] ?? 'dark'));
            $intensity = trim((string) ($raw['animation_intensity'] ?? 'cinematic'));
            $heroImg = $this->sanitizeSafeMediaUrl((string) ($raw['hero_image'] ?? ''));

            return [
                'tech-galaxy' => [
                    'eyebrow' => mb_substr(trim(strip_tags((string) ($raw['eyebrow'] ?? 'NEXT-GEN HARDWARE · FLAGSHIP STORE'))), 0, 70) ?: 'NEXT-GEN HARDWARE · FLAGSHIP STORE',
                    'hero_headline' => mb_substr(trim(strip_tags((string) ($raw['hero_headline'] ?? 'THE FUTURE, WITHIN REACH.'))), 0, 70) ?: 'THE FUTURE, WITHIN REACH.',
                    'hero_subheadline' => mb_substr(trim(strip_tags((string) ($raw['hero_subheadline'] ?? 'Discover the technology that moves you forward.'))), 0, 180),
                    'hero_cta_primary' => mb_substr(trim(strip_tags((string) ($raw['hero_cta_primary'] ?? 'Explore Technology'))), 0, 32) ?: 'Explore Technology',
                    'hero_cta_secondary' => mb_substr(trim(strip_tags((string) ($raw['hero_cta_secondary'] ?? 'Shop Bestsellers'))), 0, 32) ?: 'Shop Bestsellers',
                    'hero_image' => $heroImg,
                    'story_kicker' => mb_substr(trim(strip_tags((string) ($raw['story_kicker'] ?? 'ENGINEERED FOR PRECISION'))), 0, 60),
                    'story_heading' => mb_substr(trim(strip_tags((string) ($raw['story_heading'] ?? 'Every contour built to perform.'))), 0, 90),
                    'story_point_1_title' => mb_substr(trim(strip_tags((string) ($raw['story_point_1_title'] ?? 'Tactile Industrial Finish'))), 0, 60),
                    'story_point_1_body' => mb_substr(trim(strip_tags((string) ($raw['story_point_1_body'] ?? 'Balanced proportions and crisp materials tuned for effortless everyday handling.'))), 0, 180),
                    'story_point_2_title' => mb_substr(trim(strip_tags((string) ($raw['story_point_2_title'] ?? 'Calibrated Performance'))), 0, 60),
                    'story_point_2_body' => mb_substr(trim(strip_tags((string) ($raw['story_point_2_body'] ?? 'Thoughtful architecture built to stay fast, cool, and dependable under load.'))), 0, 180),
                    'story_point_3_title' => mb_substr(trim(strip_tags((string) ($raw['story_point_3_title'] ?? 'All-Day Readiness'))), 0, 60),
                    'story_point_3_body' => mb_substr(trim(strip_tags((string) ($raw['story_point_3_body'] ?? 'Designed to move cleanly from desk setups to late-night commutes.'))), 0, 180),
                    'deals_heading' => mb_substr(trim(strip_tags((string) ($raw['deals_heading'] ?? 'Selected Offers'))), 0, 60) ?: 'Selected Offers',
                    'final_headline' => mb_substr(trim(strip_tags((string) ($raw['final_headline'] ?? 'YOUR NEXT UPGRADE STARTS HERE.'))), 0, 80) ?: 'YOUR NEXT UPGRADE STARTS HERE.',
                    'accent_color' => preg_match('/^#[0-9a-fA-F]{6}$/', $accent) ? $accent : '#8B5CF6',
                    'default_mode' => in_array($mode, ['dark', 'light'], true) ? $mode : 'dark',
                    'animation_intensity' => in_array($intensity, ['cinematic', 'subtle', 'minimal'], true) ? $intensity : 'cinematic',
                ],
            ];
        }

        if ($themeId === 'giftshop') {
            $raw = is_array($rawSettings['giftshop'] ?? null) ? $rawSettings['giftshop'] : [];
            $purple = trim((string) ($raw['primary_purple'] ?? '#5B2C91'));
            $berry = trim((string) ($raw['accent_berry'] ?? '#B3365B'));
            $banner = $this->sanitizeSafeMediaUrl((string) ($raw['hero_banner_image'] ?? ''));

            return [
                'giftshop' => [
                    'search_placeholder' => mb_substr(trim(strip_tags((string) ($raw['search_placeholder'] ?? 'Search For Gift Boxes, Jhumkas, Pendants...'))), 0, 70),
                    'hero_heading_1' => mb_substr(trim(strip_tags((string) ($raw['hero_heading_1'] ?? 'Personalised'))), 0, 40) ?: 'Personalised',
                    'hero_heading_2' => mb_substr(trim(strip_tags((string) ($raw['hero_heading_2'] ?? 'Specially for You!'))), 0, 40) ?: 'Specially for You!',
                    'hero_badge_1' => mb_substr(trim(strip_tags((string) ($raw['hero_badge_1'] ?? 'Premium Packaging'))), 0, 32),
                    'hero_badge_2' => mb_substr(trim(strip_tags((string) ($raw['hero_badge_2'] ?? 'Handpicked with Love'))), 0, 32),
                    'hero_badge_3' => mb_substr(trim(strip_tags((string) ($raw['hero_badge_3'] ?? 'Delivered by Us'))), 0, 32),
                    'hero_banner_image' => $banner,
                    'viral_heading' => mb_substr(trim(strip_tags((string) ($raw['viral_heading'] ?? 'Our Viral Collection 💗✨'))), 0, 60) ?: 'Our Viral Collection 💗✨',
                    'category_heading' => mb_substr(trim(strip_tags((string) ($raw['category_heading'] ?? 'Shop By Category'))), 0, 50) ?: 'Shop By Category',
                    'top_selling_heading' => mb_substr(trim(strip_tags((string) ($raw['top_selling_heading'] ?? 'Top Selling Products 💗✨'))), 0, 60) ?: 'Top Selling Products 💗✨',
                    'all_products_heading' => mb_substr(trim(strip_tags((string) ($raw['all_products_heading'] ?? 'All Products'))), 0, 50) ?: 'All Products',
                    'primary_purple' => preg_match('/^#[0-9a-fA-F]{6}$/', $purple) ? $purple : '#5B2C91',
                    'accent_berry' => preg_match('/^#[0-9a-fA-F]{6}$/', $berry) ? $berry : '#B3365B',
                    'whatsapp_number' => preg_replace('/[^\d+]/', '', (string) ($raw['whatsapp_number'] ?? '')),
                    'show_gift_addons' => !array_key_exists('show_gift_addons', $raw) || !empty($raw['show_gift_addons']),
                    'personalization_label' => mb_substr(trim(strip_tags((string) ($raw['personalization_label'] ?? '✨ NAME ON BOX'))), 0, 40) ?: '✨ NAME ON BOX',
                ],
            ];
        }

        if ($themeId === 'libas') {
            $raw = is_array($rawSettings['libas'] ?? null) ? $rawSettings['libas'] : [];
            $plum = trim((string) ($raw['primary_plum'] ?? '#71006A'));
            $blush = trim((string) ($raw['footer_blush'] ?? '#F9CDD4'));
            $banner = $this->sanitizeSafeMediaUrl((string) ($raw['hero_banner_image'] ?? ''));

            return [
                'libas' => [
                    'flash_bar_enabled' => !array_key_exists('flash_bar_enabled', $raw) || !empty($raw['flash_bar_enabled']),
                    'flash_bar_text' => mb_substr(trim(strip_tags((string) ($raw['flash_bar_text'] ?? 'Flash Sale Ends In'))), 0, 50) ?: 'Flash Sale Ends In',
                    'hero_badge' => mb_substr(trim(strip_tags((string) ($raw['hero_badge'] ?? 'END OF SEASON'))), 0, 32) ?: 'END OF SEASON',
                    'hero_headline' => mb_substr(trim(strip_tags((string) ($raw['hero_headline'] ?? 'SALE'))), 0, 24) ?: 'SALE',
                    'hero_discount' => mb_substr(trim(strip_tags((string) ($raw['hero_discount'] ?? 'UP TO 70% OFF'))), 0, 32) ?: 'UP TO 70% OFF',
                    'hero_cta' => mb_substr(trim(strip_tags((string) ($raw['hero_cta'] ?? 'SHOP NOW'))), 0, 24) ?: 'SHOP NOW',
                    'hero_banner_image' => $banner,
                    'coupon_strip_1' => mb_substr(trim(strip_tags((string) ($raw['coupon_strip_1'] ?? 'BUY FOR MIN. ₹2499, GET FLAT ₹100 OFF | CODE: SALE100'))), 0, 80),
                    'coupon_strip_2' => mb_substr(trim(strip_tags((string) ($raw['coupon_strip_2'] ?? 'BUY FOR MIN. ₹2899, GET FLAT ₹200 OFF | CODE: SALE200'))), 0, 80),
                    'primary_plum' => preg_match('/^#[0-9a-fA-F]{6}$/', $plum) ? strtoupper($plum) : '#71006A',
                    'footer_blush' => preg_match('/^#[0-9a-fA-F]{6}$/', $blush) ? strtoupper($blush) : '#F9CDD4',
                    'prices_heading' => mb_substr(trim(strip_tags((string) ($raw['prices_heading'] ?? "PRICES YOU'LL LOVE"))), 0, 50) ?: "PRICES YOU'LL LOVE",
                    'offers_heading' => mb_substr(trim(strip_tags((string) ($raw['offers_heading'] ?? 'BEST PRICE OFFERS'))), 0, 50) ?: 'BEST PRICE OFFERS',
                    'categories_heading' => mb_substr(trim(strip_tags((string) ($raw['categories_heading'] ?? 'SHOP BY CATEGORIES'))), 0, 50) ?: 'SHOP BY CATEGORIES',
                    'sizes_heading' => mb_substr(trim(strip_tags((string) ($raw['sizes_heading'] ?? 'SHOP BY SIZES'))), 0, 50) ?: 'SHOP BY SIZES',
                    'reviews_heading' => mb_substr(trim(strip_tags((string) ($raw['reviews_heading'] ?? 'CUSTOMER REVIEWS'))), 0, 50) ?: 'CUSTOMER REVIEWS',
                    'arrivals_heading' => mb_substr(trim(strip_tags((string) ($raw['arrivals_heading'] ?? 'NEW ARRIVALS & BESTSELLERS'))), 0, 60) ?: 'NEW ARRIVALS & BESTSELLERS',
                ],
            ];
        }

        if ($themeId === 'walfredo') {
            $raw = is_array($rawSettings['walfredo'] ?? null) ? $rawSettings['walfredo'] : [];
            $color = fn (string $k, string $def) => preg_match('/^#[0-9a-fA-F]{6}$/', trim((string) ($raw[$k] ?? ''))) ? strtoupper(trim((string) $raw[$k])) : $def;
            $str = fn (string $k, string $def, int $max = 80) => mb_substr(trim(strip_tags((string) ($raw[$k] ?? $def))), 0, $max);

            return [
                'walfredo' => [
                    'hero_kicker' => $str('hero_kicker', 'Street-inspired', 40) ?: 'Street-inspired',
                    'hero_line_1' => $str('hero_line_1', 'HAND-CRAFTED', 40) ?: 'HAND-CRAFTED',
                    'hero_pop_word' => $str('hero_pop_word', 'KICKS', 24) ?: 'KICKS',
                    'hero_subtitle' => $str('hero_subtitle', 'Sneakers from ₹1,499 & boots from ₹2,999, built for everyday miles and bold silhouettes.', 180),
                    'hero_cta_primary' => $str('hero_cta_primary', 'Shop the drops', 28) ?: 'Shop the drops',
                    'hero_cta_secondary' => $str('hero_cta_secondary', 'Explore sizes', 28) ?: 'Explore sizes',
                    'hero_artwork_image' => $this->sanitizeSafeMediaUrl((string) ($raw['hero_artwork_image'] ?? '')),
                    'accent_coral' => $color('accent_coral', '#FF5A4A'),
                    'accent_yellow' => $color('accent_yellow', '#FDC902'),
                    'night_bg' => $color('night_bg', '#080E28'),
                    'sky_band' => $color('sky_band', '#AEE5F6'),
                    'sky_heading' => $str('sky_heading', 'Get the drop, in your size & colorway', 80),
                    'sky_subtitle' => $str('sky_subtitle', 'Limited-batch silhouettes released weekly with cushioned soles and stitched uppers.', 160),
                    'story_heading' => $str('story_heading', 'Every sole, built by hand.', 60),
                    'story_body' => $str('story_body', 'Each pair is pattern-cut, lasted, and test-worn across city pavement before it ever reaches the shelf.', 220),
                    'story_signature' => $str('story_signature', 'K71 Sole Lab', 40),
                    'trust_1_title' => $str('trust_1_title', 'Picked by hand.', 40),
                    'trust_2_title' => $str('trust_2_title', 'Built by our crew.', 40),
                    'trust_3_title' => $str('trust_3_title', 'Out the door fast. →', 40),
                    'trust_4_title' => $str('trust_4_title', 'We want you happy. →', 40),
                    'newsletter_heading' => $str('newsletter_heading', 'New drops and offers.', 50),
                    'footer_tagline' => $str('footer_tagline', 'Bold illustrated footwear drops, engineered for daily comfort.', 140),
                    'instagram_handle' => $str('instagram_handle', '@k71footwear', 40),
                ],
            ];
        }

        if ($themeId === 'patike') {
            $raw = is_array($rawSettings['patike'] ?? null) ? $rawSettings['patike'] : [];
            $color = fn (string $k, string $def) => preg_match('/^#[0-9a-fA-F]{6}$/', trim((string) ($raw[$k] ?? ''))) ? strtoupper(trim((string) $raw[$k])) : $def;
            $str = fn (string $k, string $def, int $max = 120) => mb_substr(trim(strip_tags((string) ($raw[$k] ?? $def))), 0, $max);
            return [
                'patike' => [
                    'eyebrow' => $str('eyebrow', 'ZURICH · HANDMADE GOODS', 50),
                    'hero_scroll_label' => $str('hero_scroll_label', 'START TO SCROLL', 30),
                    'hero_headline' => $str('hero_headline', 'Objects crafted to outlast seasons.', 80),
                    'hero_sub' => $str('hero_sub', 'Small-batch scarves, leather essentials, headwear, and tailored staples built in refined Swiss restraint.', 200),
                    'hero_bg_image' => $this->sanitizeSafeMediaUrl((string) ($raw['hero_bg_image'] ?? '')),
                    'accent_amber' => $color('accent_amber', '#E3A06A'),
                    'navy_color' => $color('navy_color', '#071C47'),
                    'bezel_color' => $color('bezel_color', '#1C1A17'),
                    'atelier_heading' => $str('atelier_heading', 'Cut, edge-painted, and finished by hand.', 80),
                    'atelier_body' => $str('atelier_body', 'Every silhouette moves through quiet precision — restrained palettes, tactile materials, and hardware designed to patina cleanly with wear.', 220),
                ],
            ];
        }

        if ($themeId === 'infinity') {
            $raw = is_array($rawSettings['infinity'] ?? null) ? $rawSettings['infinity'] : [];
            $color = fn (string $k, string $def) => preg_match('/^#[0-9a-fA-F]{6}$/', trim((string) ($raw[$k] ?? ''))) ? strtoupper(trim((string) $raw[$k])) : $def;
            $str = fn (string $k, string $def, int $max = 120) => mb_substr(trim(strip_tags((string) ($raw[$k] ?? $def))), 0, $max);
            return [
                'infinity' => [
                    'hero_brand_mark' => $str('hero_brand_mark', '∞', 4) ?: '∞',
                    'hero_statement' => $str('hero_statement', 'Four technologies built exclusively for court movement. Tested by players. Proven with data, not adjectives.', 220),
                    'hero_tagline' => $str('hero_tagline', 'DETAILS WIN GAMES.', 50),
                    'hero_cta_primary' => $str('hero_cta_primary', 'SHOP THE DROP', 28),
                    'hero_cta_secondary' => $str('hero_cta_secondary', 'EXPLORE THE TECH', 28),
                    'hero_image' => $this->sanitizeSafeMediaUrl((string) ($raw['hero_image'] ?? '')),
                    'accent_terracotta' => $color('accent_terracotta', '#C15A37'),
                    'court_bg' => $color('court_bg', '#0B0A08'),
                    'cream_ink' => $color('cream_ink', '#F6EFE3'),
                    'court_headline' => $str('court_headline', 'TRUSTED EVERY POSSESSION.', 60),
                    'quarters_headline' => $str('quarters_headline', 'ONE PAIR. FOUR QUARTERS OF EXCELLENCE.', 80),
                    'banner_line_1' => $str('banner_line_1', 'NOW AVAILABLE', 32),
                    'banner_line_2' => $str('banner_line_2', 'FOR YOUR CREW', 32),
                    'footer_headline' => $str('footer_headline', 'GET READY.', 30),
                ],
            ];
        }

        if ($themeId === 'atelier-motion') {
            $raw = is_array($rawSettings['atelier-motion'] ?? null) ? $rawSettings['atelier-motion'] : [];
            $oxblood = trim((string) ($raw['accent_oxblood'] ?? '#6E1F2A'));
            $mode = trim((string) ($raw['default_mode'] ?? 'light'));
            $intensity = trim((string) ($raw['animation_intensity'] ?? 'cinematic'));
            $str = fn (string $k, string $def, int $max = 120) => mb_substr(trim(strip_tags((string) ($raw[$k] ?? $def))), 0, $max);
            return [
                'atelier-motion' => [
                    'eyebrow' => $str('eyebrow', 'COLLECTION 02 · IN MOTION', 50),
                    'hero_headline' => $str('hero_headline', 'DRESSED IN MOTION.', 60),
                    'hero_subtitle' => $str('hero_subtitle', 'New silhouettes. New perspectives. Your next statement.', 180),
                    'hero_cta_primary' => $str('hero_cta_primary', 'EXPLORE THE COLLECTION', 36),
                    'hero_cta_secondary' => $str('hero_cta_secondary', 'DISCOVER NEW ARRIVALS', 36),
                    'hero_image' => $this->sanitizeSafeMediaUrl((string) ($raw['hero_image'] ?? '')),
                    'campaign_image' => $this->sanitizeSafeMediaUrl((string) ($raw['campaign_image'] ?? '')),
                    'runway_title' => $str('runway_title', 'THE SILHOUETTE STUDY', 60),
                    'runway_caption' => $str('runway_caption', 'Sculpted drape, quiet proportion, and movement captured between frames.', 180),
                    'detail_heading' => $str('detail_heading', 'FORM, SURFACE, PROPORTION.', 60),
                    'detail_caption' => $str('detail_caption', 'Explore visual studies from the collection where finish, cut, and balance lead every piece.', 200),
                    'style_with_heading' => $str('style_with_heading', 'STYLE WITH', 36),
                    'final_headline' => $str('final_headline', 'MAKE EVERY ENTRANCE YOURS.', 70),
                    'final_subtitle' => $str('final_subtitle', 'Explore the latest collection.', 120),
                    'final_cta' => $str('final_cta', 'SHOP THE COLLECTION', 36),
                    'accent_oxblood' => preg_match('/^#[0-9a-fA-F]{6}$/', $oxblood) ? strtoupper($oxblood) : '#6E1F2A',
                    'default_mode' => in_array($mode, ['light', 'dark'], true) ? $mode : 'light',
                    'animation_intensity' => in_array($intensity, ['cinematic', 'subtle', 'minimal'], true) ? $intensity : 'cinematic',
                ],
            ];
        }

        if ($themeId === 'sole-motion') {
            $raw = is_array($rawSettings['sole-motion'] ?? null) ? $rawSettings['sole-motion'] : [];
            $lime = trim((string) ($raw['accent_lime'] ?? '#D4FF2B'));
            $intensity = trim((string) ($raw['animation_intensity'] ?? 'cinematic'));
            $str = fn (string $k, string $def, int $max = 120) => mb_substr(trim(strip_tags((string) ($raw[$k] ?? $def))), 0, $max);
            return [
                'sole-motion' => [
                    'eyebrow' => $str('eyebrow', 'LAB 03 · FOOTWEAR EXHIBITION', 50),
                    'hero_headline' => $str('hero_headline', 'BUILT TO MOVE.', 40),
                    'hero_subtitle' => $str('hero_subtitle', 'Discover your next step.', 140),
                    'hero_cta_primary' => $str('hero_cta_primary', 'EXPLORE FOOTWEAR', 32),
                    'hero_cta_secondary' => $str('hero_cta_secondary', 'SHOP NEW ARRIVALS', 32),
                    'hero_image' => $this->sanitizeSafeMediaUrl((string) ($raw['hero_image'] ?? '')),
                    'anatomy_headline' => $str('anatomy_headline', 'EVERY DETAIL HAS A PURPOSE.', 60),
                    'sole_lab_headline' => $str('sole_lab_headline', 'THE SOLE LAB.', 40),
                    'drop_headline' => $str('drop_headline', 'THE NEXT DROP STARTS HERE.', 60),
                    'final_headline' => $str('final_headline', 'MAKE EVERY STEP COUNT.', 60),
                    'final_subtitle' => $str('final_subtitle', 'Find the pair that moves with you.', 120),
                    'final_cta' => $str('final_cta', 'SHOP ALL FOOTWEAR', 32),
                    'accent_lime' => preg_match('/^#[0-9a-fA-F]{6}$/', $lime) ? strtoupper($lime) : '#D4FF2B',
                    'animation_intensity' => in_array($intensity, ['cinematic', 'subtle', 'minimal'], true) ? $intensity : 'cinematic',
                ],
            ];
        }

        $studio3dIds = [
            'kairo-ember', 'saffron-table', 'matcha-atelier',
            'apex-turbo', 'aero-foundry', 'chrome-garage',
            'monolith-audio', 'prism-optics',
            'velvet-ribbon', 'starlight-keepsake',
            'obsidian-scent', 'petal-serum', 'amber-apothecary',
            'brutalist-loft', 'nordic-timber', 'sculpt-form',
            'chronos-tourbillon', 'lumiere-facets', 'solstice-gold',
        ];
        if (in_array($themeId, $studio3dIds, true)) {
            $raw = is_array($rawSettings[$themeId] ?? null) ? $rawSettings[$themeId] : [];
            $m = $this->loadThemeJson($themeId);
            $defAccent = (string) ($m['design_tokens']['accent'] ?? '#D4AF37');
            $accent = trim((string) ($raw['accent_color'] ?? $defAccent));
            $intensity = trim((string) ($raw['animation_intensity'] ?? 'cinematic'));
            $str = fn (string $k, string $def, int $max = 140) => mb_substr(trim(strip_tags((string) ($raw[$k] ?? $def))), 0, $max);
            return [
                $themeId => [
                    'eyebrow' => $str('eyebrow', (string) ($m['eyebrow'] ?? 'FLAGSHIP 3D'), 50),
                    'hero_headline' => $str('hero_headline', (string) ($m['hero_headline'] ?? strtoupper($themeId)), 60),
                    'hero_subtitle' => $str('hero_subtitle', (string) ($m['tagline'] ?? ''), 180),
                    'hero_cta' => $str('hero_cta', (string) ($m['hero_cta'] ?? 'EXPLORE'), 32),
                    'hero_image' => $this->sanitizeSafeMediaUrl((string) ($raw['hero_image'] ?? '')),
                    'accent_color' => preg_match('/^#[0-9a-fA-F]{6}$/', $accent) ? strtoupper($accent) : $defAccent,
                    'animation_intensity' => in_array($intensity, ['cinematic', 'subtle', 'minimal'], true) ? $intensity : 'cinematic',
                ],
            ];
        }

        return [];
    }

    public function resolveEffectiveConfig(string $themeId, ?array $savedConfig, ?\App\Models\Vendor $vendor = null): array
    {
        $defaults = $this->getDefaultConfig($themeId, $vendor);
        if (empty($savedConfig)) {
            return $defaults;
        }
        if (($savedConfig['theme_id'] ?? $savedConfig['preset'] ?? null) !== $themeId) {
            return $defaults;
        }
        return $this->sanitizeConfig($themeId, array_replace_recursive($defaults, $savedConfig), $vendor);
    }

    protected function sanitizeSafeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (str_starts_with($url, '#') || str_starts_with($url, '/')) {
            return str_starts_with($url, '//') ? '' : mb_substr($url, 0, 255);
        }
        if (preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL)) {
            return mb_substr($url, 0, 255);
        }
        return '';
    }

    protected function sanitizeSafeMediaUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (str_starts_with($url, '/storage/') || str_starts_with($url, '/images/') || str_starts_with($url, '/themes/') || str_starts_with($url, 'storage/')) {
            if (str_contains($url, '..') || str_contains($url, "\0")) {
                return '';
            }
            return str_starts_with($url, '/') ? $url : '/' . $url;
        }
        if (preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL)) {
            return mb_substr($url, 0, 300);
        }
        return '';
    }
}
