<?php

namespace App\Services\Storefront\Engine;

use App\Models\Vendor;
use App\Services\Storefront\ThemeMarketplaceRegistry;

class ThemeComponentRegistry
{
    public const LAYOUT_SKINS = [
        'brutal-kinetic' => 'Brutal Kinetic Showcase',
        'oval-editorial' => 'Oval Serif Editorial',
        'footwear-stage' => 'Footwear Configurator Stage',
        'atelier-rail' => 'Atelier Lookbook & Rail',
        'industrial-scroll' => 'Industrial Scroll Monolith',
        'craft-tactile' => 'Craft Packaging Studio',
    ];

    public function globalTokenFields(): array
    {
        return [
            ['key' => 'brand_name', 'label' => 'Brand / Store Name', 'type' => 'text', 'max' => 80, 'group' => 'identity'],
            ['key' => 'logo_url', 'label' => 'Logo Image (URL or Upload)', 'type' => 'image', 'group' => 'identity'],
            ['key' => 'favicon_url', 'label' => 'Favicon URL', 'type' => 'image', 'group' => 'identity'],
            ['key' => 'bg_color', 'label' => 'Page Background', 'type' => 'color', 'group' => 'colors'],
            ['key' => 'surface_color', 'label' => 'Surface / Card Background', 'type' => 'color', 'group' => 'colors'],
            ['key' => 'ink_color', 'label' => 'Primary Text Color', 'type' => 'color', 'group' => 'colors'],
            ['key' => 'muted_color', 'label' => 'Muted / Secondary Text', 'type' => 'color', 'group' => 'colors'],
            ['key' => 'accent_color', 'label' => 'Brand Accent Color', 'type' => 'color', 'group' => 'colors'],
            ['key' => 'accent_ink_color', 'label' => 'Button Text on Accent', 'type' => 'color', 'group' => 'colors'],
            ['key' => 'appearance_mode', 'label' => 'Appearance Mode', 'type' => 'select', 'options' => ['theme-default', 'light', 'dark'], 'group' => 'colors'],
            ['key' => 'heading_font', 'label' => 'Heading Font', 'type' => 'select', 'options' => ThemeMarketplaceRegistry::ALLOWED_HEADING_FONTS, 'group' => 'typography'],
            ['key' => 'body_font', 'label' => 'Body Font', 'type' => 'select', 'options' => ThemeMarketplaceRegistry::ALLOWED_BODY_FONTS, 'group' => 'typography'],
            ['key' => 'type_scale', 'label' => 'Typography Scale', 'type' => 'select', 'options' => ['compact', 'balanced', 'editorial'], 'group' => 'typography'],
            ['key' => 'content_width', 'label' => 'Content Container Width', 'type' => 'select', 'options' => ['1120px', '1280px', '1440px', '100%'], 'group' => 'layout'],
            ['key' => 'section_spacing', 'label' => 'Vertical Rhythm', 'type' => 'select', 'options' => ['compact', 'balanced', 'spacious'], 'group' => 'layout'],
            ['key' => 'border_radius', 'label' => 'Global Corner Radius (px)', 'type' => 'range', 'min' => 0, 'max' => 36, 'group' => 'layout'],
            ['key' => 'button_shape', 'label' => 'Button Appearance', 'type' => 'select', 'options' => ['pill', 'soft', 'sharp'], 'group' => 'layout'],
            ['key' => 'shadow_style', 'label' => 'Card Depth / Shadow', 'type' => 'select', 'options' => ['none', 'subtle', 'elevated'], 'group' => 'layout'],
            ['key' => 'image_treatment', 'label' => 'Image Treatment', 'type' => 'select', 'options' => ['natural', 'rounded', 'editorial-tint', 'grayscale-hover'], 'group' => 'layout'],
            ['key' => 'animation_intensity', 'label' => 'Animation Intensity', 'type' => 'select', 'options' => ['full', 'subtle', 'reduced'], 'group' => 'motion'],
            ['key' => 'reduced_motion', 'label' => 'Enforce Reduced Motion', 'type' => 'toggle', 'group' => 'motion'],
            ['key' => 'disable_3d_mobile', 'label' => 'Simplify Heavy 3D on Mobile', 'type' => 'toggle', 'group' => 'motion'],
        ];
    }

    public function sectionSchemas(): array
    {
        return [
            'header_nav' => [
                'type' => 'header_nav',
                'label' => 'Header & Navigation',
                'affinity' => ['all'],
                'allow_duplicate' => false,
                'allow_delete' => false,
                'variants' => ['minimal', 'editorial-split', 'centered-mark'],
                'fields' => [
                    ['key' => 'announcement_enabled', 'label' => 'Show Announcement Bar', 'type' => 'toggle'],
                    ['key' => 'announcement_text', 'label' => 'Announcement Text', 'type' => 'text', 'max' => 140],
                    ['key' => 'sticky', 'label' => 'Sticky Header on Scroll', 'type' => 'toggle'],
                    ['key' => 'transparent', 'label' => 'Transparent Over Hero', 'type' => 'toggle'],
                    ['key' => 'logo_position', 'label' => 'Logo Position', 'type' => 'select', 'options' => ['left', 'center']],
                    ['key' => 'show_search', 'label' => 'Show Search Action', 'type' => 'toggle'],
                    ['key' => 'show_cart', 'label' => 'Show Cart Drawer Trigger', 'type' => 'toggle'],
                    ['key' => 'cta_label', 'label' => 'Header Action Button', 'type' => 'text', 'max' => 40],
                    ['key' => 'cta_url', 'label' => 'Header Action URL', 'type' => 'url'],
                    ['key' => 'links', 'label' => 'Navigation Links', 'type' => 'links_list'],
                ],
                'defaults' => [
                    'announcement_enabled' => false,
                    'announcement_text' => 'Complimentary express dispatch on curated orders.',
                    'sticky' => true,
                    'transparent' => false,
                    'logo_position' => 'left',
                    'show_search' => true,
                    'show_cart' => true,
                    'cta_label' => '',
                    'cta_url' => '',
                    'links' => [
                        ['label' => 'Collection', 'url' => '#collection'],
                        ['label' => 'Story', 'url' => '#story'],
                        ['label' => 'Contact', 'url' => '#enquire'],
                    ],
                ],
            ],

            'hero_stage' => [
                'type' => 'hero_stage',
                'label' => 'Hero Showcase',
                'affinity' => ['all'],
                'allow_duplicate' => false,
                'allow_delete' => false,
                'variants' => ['kinetic-stage', 'editorial-split', 'footwear-cutout', 'oval-framed', 'industrial-fullbleed', 'packaging-hero'],
                'fields' => [
                    ['key' => 'eyebrow', 'label' => 'Eyebrow Tag', 'type' => 'text', 'max' => 60],
                    ['key' => 'heading', 'label' => 'Main Display Headline', 'type' => 'text', 'max' => 120],
                    ['key' => 'subheading', 'label' => 'Subtitle / Lead Copy', 'type' => 'textarea', 'max' => 320],
                    ['key' => 'watermark', 'label' => 'Backdrop Watermark Word', 'type' => 'text', 'max' => 40],
                    ['key' => 'image_url', 'label' => 'Hero Visual Image', 'type' => 'image'],
                    ['key' => 'video_url', 'label' => 'Optional Ambient Video URL', 'type' => 'url'],
                    ['key' => 'focal_point', 'label' => 'Image Focal Point', 'type' => 'select', 'options' => ['center', 'top', 'bottom', 'left', 'right']],
                    ['key' => 'overlay_opacity', 'label' => 'Overlay Scrim (%)', 'type' => 'range', 'min' => 0, 'max' => 85],
                    ['key' => 'enable_webgl', 'label' => 'Enable 3D Ambient Canvas', 'type' => 'toggle'],
                    ['key' => 'cta_label', 'label' => 'Primary Button Label', 'type' => 'text', 'max' => 40],
                    ['key' => 'cta_url', 'label' => 'Primary Button Link', 'type' => 'url'],
                    ['key' => 'secondary_cta_label', 'label' => 'Secondary Link Label', 'type' => 'text', 'max' => 40],
                    ['key' => 'secondary_cta_url', 'label' => 'Secondary Link URL', 'type' => 'url'],
                ],
                'defaults' => [
                    'eyebrow' => 'NEW SEASON DROP',
                    'heading' => 'Crafted for Motion',
                    'subheading' => 'Distinctive products and storytelling connected directly to live storefront operations.',
                    'watermark' => 'EDITION',
                    'image_url' => '',
                    'video_url' => '',
                    'focal_point' => 'center',
                    'overlay_opacity' => 24,
                    'enable_webgl' => false,
                    'cta_label' => 'Explore Collection',
                    'cta_url' => '#collection',
                    'secondary_cta_label' => 'Our Story',
                    'secondary_cta_url' => '#story',
                ],
            ],

            'marquee_ticker' => [
                'type' => 'marquee_ticker',
                'label' => 'Kinetic Marquee Ribbon',
                'affinity' => ['all'],
                'allow_duplicate' => true,
                'allow_delete' => true,
                'variants' => ['solid-contrast', 'hairline-outline'],
                'fields' => [
                    ['key' => 'items_text', 'label' => 'Ribbon Phrases (comma separated)', 'type' => 'textarea', 'max' => 300],
                    ['key' => 'separator', 'label' => 'Separator Symbol', 'type' => 'text', 'max' => 8],
                    ['key' => 'speed_seconds', 'label' => 'Loop Duration (seconds)', 'type' => 'range', 'min' => 10, 'max' => 60],
                ],
                'defaults' => [
                    'items_text' => 'LIMITED EDITION, WORLDWIDE DISPATCH, AUTHENTIC CRAFTSMANSHIP, VERIFIED QUALITY',
                    'separator' => '•',
                    'speed_seconds' => 24,
                ],
            ],

            'colourway_configurator' => [
                'type' => 'colourway_configurator',
                'label' => 'Colourway & Spec Configurator',
                'affinity' => ['ecommerce-stores', 'footwear'],
                'allow_duplicate' => false,
                'allow_delete' => true,
                'variants' => ['stage-rail', 'split-spec'],
                'fields' => [
                    ['key' => 'heading', 'label' => 'Configurator Heading', 'type' => 'text', 'max' => 80],
                    ['key' => 'category_badge', 'label' => 'Category Badge', 'type' => 'text', 'max' => 40],
                    ['key' => 'free_shipping_threshold', 'label' => 'Free Shipping Threshold (₹)', 'type' => 'range', 'min' => 0, 'max' => 20000],
                    ['key' => 'size_guide_note', 'label' => 'Size & Fit Guide Note', 'type' => 'textarea', 'max' => 240],
                    ['key' => 'specs', 'label' => 'Engineering Spec Badges', 'type' => 'items_list'],
                    ['key' => 'colourways', 'label' => 'Colourway Editions', 'type' => 'colourways_list'],
                ],
                'defaults' => [
                    'heading' => 'Signature Colourways',
                    'category_badge' => 'FOOTWEAR / EDITION 06',
                    'free_shipping_threshold' => 1500,
                    'size_guide_note' => 'True to standard EU/UK sizing. Select a colourway and UK size to bind directly to your bag.',
                    'specs' => [
                        ['title' => 'Sculpted Sole', 'subtitle' => 'Responsive high-rebound cushioning'],
                        ['title' => 'Breathable Knit', 'subtitle' => 'Engineered multi-zone mesh'],
                        ['title' => 'Precision Lock', 'subtitle' => 'Reinforced heel & recycled laces'],
                    ],
                    'colourways' => [
                        ['name' => 'Ember', 'hex' => '#EC8961', 'bg_to' => '#FBCDAA', 'tag' => 'Aero Drift', 'price' => '4999', 'image_url' => ''],
                        ['name' => 'Glacier', 'hex' => '#9AA8BD', 'bg_to' => '#E2E8F1', 'tag' => 'Polar Glide', 'price' => '4999', 'image_url' => ''],
                        ['name' => 'Volt', 'hex' => '#C8F04A', 'bg_to' => '#4A4D47', 'tag' => 'Volt Surge', 'price' => '5299', 'image_url' => ''],
                        ['name' => 'Lavender', 'hex' => '#AA97DD', 'bg_to' => '#E8DFF8', 'tag' => 'Lilac Float', 'price' => '4999', 'image_url' => ''],
                    ],
                ],
            ],

            'fragrance_notes' => [
                'type' => 'fragrance_notes',
                'label' => 'Fragrance Pyramid & Bottles',
                'affinity' => ['ecommerce-stores', 'beauty'],
                'allow_duplicate' => false,
                'allow_delete' => true,
                'variants' => ['oval-botanical', 'minimal-grid'],
                'fields' => [
                    ['key' => 'heading', 'label' => 'Section Title', 'type' => 'text', 'max' => 80],
                    ['key' => 'subcopy', 'label' => 'Olfactory Story', 'type' => 'textarea', 'max' => 280],
                    ['key' => 'concentration', 'label' => 'Concentration Label', 'type' => 'text', 'max' => 50],
                    ['key' => 'top_note', 'label' => 'Top Notes', 'type' => 'text', 'max' => 80],
                    ['key' => 'heart_note', 'label' => 'Heart Notes', 'type' => 'text', 'max' => 80],
                    ['key' => 'base_note', 'label' => 'Base Notes', 'type' => 'text', 'max' => 80],
                    ['key' => 'sizes_csv', 'label' => 'Bottle Sizes (comma separated)', 'type' => 'text', 'max' => 80],
                    ['key' => 'oval_image_url', 'label' => 'Signature Bottle Image', 'type' => 'image'],
                ],
                'defaults' => [
                    'heading' => 'Botanical Notes & Formulations',
                    'subcopy' => 'Small-batch extrait compounded in quiet botanical harmony with traceable naturals.',
                    'concentration' => 'EXTRAIT DE PARFUM • 28%',
                    'top_note' => 'Bergamot, White Neroli, Cardamom',
                    'heart_note' => 'Iris Pallida, Wet Rain, Damask Rose',
                    'base_note' => 'Atlas Cedar, Ambergris, Sandalwood',
                    'sizes_csv' => '30 ML, 50 ML, 100 ML',
                    'oval_image_url' => '',
                ],
            ],

            'lookbook_rail' => [
                'type' => 'lookbook_rail',
                'label' => 'Editorial Lookbook Rail',
                'affinity' => ['ecommerce-stores', 'portfolio-gallery'],
                'allow_duplicate' => true,
                'allow_delete' => true,
                'variants' => ['rail-cards', 'editorial-columns'],
                'fields' => [
                    ['key' => 'eyebrow', 'label' => 'Lookbook Tag', 'type' => 'text', 'max' => 50],
                    ['key' => 'heading', 'label' => 'Lookbook Headline', 'type' => 'text', 'max' => 80],
                    ['key' => 'subcopy', 'label' => 'Season Direction Copy', 'type' => 'textarea', 'max' => 240],
                    ['key' => 'aspect_ratio', 'label' => 'Frame Aspect Ratio', 'type' => 'select', 'options' => ['portrait', 'square', 'landscape']],
                    ['key' => 'items', 'label' => 'Lookbook Slides', 'type' => 'items_list'],
                ],
                'defaults' => [
                    'eyebrow' => 'LOOKBOOK / AUTUMN-WINTER',
                    'heading' => 'Tailored Silhouette Study',
                    'subcopy' => 'Hover any silhouette to inspect garment weight, drape, and direct catalog pairing.',
                    'aspect_ratio' => 'portrait',
                    'items' => [
                        ['title' => 'Look 01 — Structured Overcoat', 'subtitle' => 'Heavyweight wool blend', 'image_url' => ''],
                        ['title' => 'Look 02 — Boxy Street Hoodie', 'subtitle' => '480 GSM french terry', 'image_url' => ''],
                        ['title' => 'Look 03 — Draped Atelier Shirt', 'subtitle' => 'Relaxed silk-cotton poplin', 'image_url' => ''],
                    ],
                ],
            ],

            'product_catalogue' => [
                'type' => 'product_catalogue',
                'label' => 'Live Store Product Catalogue',
                'affinity' => ['ecommerce-stores'],
                'allow_duplicate' => true,
                'allow_delete' => true,
                'variants' => ['editorial-grid', 'oval-cards', 'minimal-spec'],
                'fields' => [
                    ['key' => 'eyebrow', 'label' => 'Section Label', 'type' => 'text', 'max' => 50],
                    ['key' => 'heading', 'label' => 'Collection Title', 'type' => 'text', 'max' => 80],
                    ['key' => 'columns', 'label' => 'Desktop Grid Columns', 'type' => 'select', 'options' => ['2', '3', '4']],
                    ['key' => 'card_ratio', 'label' => 'Product Card Ratio', 'type' => 'select', 'options' => ['portrait', 'square', 'oval', 'landscape']],
                    ['key' => 'show_category_filter', 'label' => 'Show Category Filter Bar', 'type' => 'toggle'],
                    ['key' => 'show_search', 'label' => 'Show Product Search Input', 'type' => 'toggle'],
                    ['key' => 'show_prices', 'label' => 'Show Prices', 'type' => 'toggle'],
                    ['key' => 'show_variants', 'label' => 'Show Size / Variant Selector', 'type' => 'toggle'],
                    ['key' => 'show_quick_add', 'label' => 'Show Add to Cart Button', 'type' => 'toggle'],
                    ['key' => 'max_items', 'label' => 'Products to Display', 'type' => 'range', 'min' => 3, 'max' => 24],
                ],
                'defaults' => [
                    'eyebrow' => 'LIVE CATALOGUE',
                    'heading' => 'Featured Editions',
                    'columns' => '3',
                    'card_ratio' => 'portrait',
                    'show_category_filter' => true,
                    'show_search' => true,
                    'show_prices' => true,
                    'show_variants' => true,
                    'show_quick_add' => true,
                    'max_items' => 12,
                ],
            ],

            'portfolio_gallery' => [
                'type' => 'portfolio_gallery',
                'label' => 'Portfolio & Case Studies',
                'affinity' => ['portfolio-gallery', 'business-corporate'],
                'allow_duplicate' => true,
                'allow_delete' => true,
                'variants' => ['stacked-sheets', 'editorial-grid', 'lightbox-masonry'],
                'fields' => [
                    ['key' => 'eyebrow', 'label' => 'Section Label', 'type' => 'text', 'max' => 50],
                    ['key' => 'heading', 'label' => 'Works Headline', 'type' => 'text', 'max' => 80],
                    ['key' => 'columns', 'label' => 'Grid Columns', 'type' => 'select', 'options' => ['1', '2', '3']],
                    ['key' => 'show_filter', 'label' => 'Show Discipline Filters', 'type' => 'toggle'],
                    ['key' => 'enable_lightbox', 'label' => 'Enable Fullscreen Presentation', 'type' => 'toggle'],
                    ['key' => 'max_items', 'label' => 'Max Projects Shown', 'type' => 'range', 'min' => 2, 'max' => 18],
                ],
                'defaults' => [
                    'eyebrow' => 'SELECTED ARCHIVE',
                    'heading' => 'Projects & Direction',
                    'columns' => '2',
                    'show_filter' => true,
                    'enable_lightbox' => true,
                    'max_items' => 8,
                ],
            ],

            'services_matrix' => [
                'type' => 'services_matrix',
                'label' => 'Services & Capabilities',
                'affinity' => ['business-corporate', 'portfolio-gallery'],
                'allow_duplicate' => true,
                'allow_delete' => true,
                'variants' => ['numbered-sheet', 'card-grid'],
                'fields' => [
                    ['key' => 'eyebrow', 'label' => 'Eyebrow Tag', 'type' => 'text', 'max' => 50],
                    ['key' => 'heading', 'label' => 'Section Title', 'type' => 'text', 'max' => 80],
                    ['key' => 'subcopy', 'label' => 'Intro Summary', 'type' => 'textarea', 'max' => 240],
                    ['key' => 'source_mode', 'label' => 'Data Source', 'type' => 'select', 'options' => ['auto', 'custom_items', 'live_db']],
                    ['key' => 'show_cta_on_items', 'label' => 'Show Request / Book CTA', 'type' => 'toggle'],
                    ['key' => 'items', 'label' => 'Fallback Services (when DB empty)', 'type' => 'items_list'],
                ],
                'defaults' => [
                    'eyebrow' => 'CAPABILITIES',
                    'heading' => 'End-to-End Execution',
                    'subcopy' => 'Manage live services directly in your Services & Team Manager or configure highlights below.',
                    'show_cta_on_items' => true,
                    'items' => [
                        ['title' => '01 / Strategy & Architecture', 'subtitle' => 'Comprehensive systems planning and commercial roadmap.'],
                        ['title' => '02 / Production & Engineering', 'subtitle' => 'Precision delivery backed by measurable SLAs.'],
                        ['title' => '03 / Dedicated Deployment', 'subtitle' => 'Ongoing optimization, analytics, and priority support.'],
                    ],
                ],
            ],

            'team_testimonials' => [
                'type' => 'team_testimonials',
                'label' => 'Team & Client Proof',
                'affinity' => ['business-corporate', 'portfolio-gallery'],
                'allow_duplicate' => true,
                'allow_delete' => true,
                'variants' => ['editorial-quotes', 'team-cards'],
                'fields' => [
                    ['key' => 'eyebrow', 'label' => 'Label', 'type' => 'text', 'max' => 50],
                    ['key' => 'heading', 'label' => 'Heading', 'type' => 'text', 'max' => 80],
                    ['key' => 'mode', 'label' => 'Display Mode', 'type' => 'select', 'options' => ['both', 'testimonials', 'team']],
                    ['key' => 'items', 'label' => 'Highlights List', 'type' => 'items_list'],
                ],
                'defaults' => [
                    'eyebrow' => 'TRUST & LEADERSHIP',
                    'heading' => 'Built by Specialists',
                    'mode' => 'both',
                    'items' => [
                        ['title' => 'Aarav Mehta — Director of Operations', 'subtitle' => 'Lead systems engineer across 40+ commercial deployments.'],
                        ['title' => '"Precision delivery exceeded our quarterly launch benchmark."', 'subtitle' => 'Verified Enterprise Partner'],
                    ],
                ],
            ],

            'story_split' => [
                'type' => 'story_split',
                'label' => 'Editorial Story / Feature Split',
                'affinity' => ['all'],
                'allow_duplicate' => true,
                'allow_delete' => true,
                'variants' => ['media-left', 'media-right'],
                'fields' => [
                    ['key' => 'eyebrow', 'label' => 'Eyebrow Tag', 'type' => 'text', 'max' => 50],
                    ['key' => 'heading', 'label' => 'Section Headline', 'type' => 'text', 'max' => 100],
                    ['key' => 'body', 'label' => 'Story Paragraphs', 'type' => 'textarea', 'max' => 600],
                    ['key' => 'image_url', 'label' => 'Feature Image', 'type' => 'image'],
                    ['key' => 'cta_label', 'label' => 'Button Label', 'type' => 'text', 'max' => 40],
                    ['key' => 'cta_url', 'label' => 'Button URL', 'type' => 'url'],
                ],
                'defaults' => [
                    'eyebrow' => 'ATELIER STANDARD',
                    'heading' => 'Materials, Intention & Craft',
                    'body' => 'Every edition is developed for enduring form and tactile presence, bridging visual restraint with everyday performance.',
                    'image_url' => '',
                    'cta_label' => 'Read Manifesto',
                    'cta_url' => '#collection',
                ],
            ],

            'stats_specs' => [
                'type' => 'stats_specs',
                'label' => 'Metrics & Telemetry Bar',
                'affinity' => ['all'],
                'allow_duplicate' => true,
                'allow_delete' => true,
                'variants' => ['four-column', 'minimal-border'],
                'fields' => [
                    ['key' => 'heading', 'label' => 'Optional Title', 'type' => 'text', 'max' => 80],
                    ['key' => 'items', 'label' => 'Metric Columns', 'type' => 'items_list'],
                ],
                'defaults' => [
                    'heading' => '',
                    'items' => [
                        ['title' => '48H', 'subtitle' => 'Express Dispatch Window'],
                        ['title' => '100%', 'subtitle' => 'Authentic Studio Provenance'],
                        ['title' => '24/7', 'subtitle' => 'Verified Concierge Support'],
                        ['title' => '04', 'subtitle' => 'Quality Checkpoints'],
                    ],
                ],
            ],

            'faq_accordion' => [
                'type' => 'faq_accordion',
                'label' => 'FAQ & Technical Answers',
                'affinity' => ['all'],
                'allow_duplicate' => true,
                'allow_delete' => true,
                'variants' => ['hairline-list', 'boxed-cards'],
                'fields' => [
                    ['key' => 'eyebrow', 'label' => 'Eyebrow Tag', 'type' => 'text', 'max' => 50],
                    ['key' => 'heading', 'label' => 'Heading', 'type' => 'text', 'max' => 80],
                    ['key' => 'items', 'label' => 'Questions & Answers', 'type' => 'items_list'],
                ],
                'defaults' => [
                    'eyebrow' => 'SPECIFICATIONS & CARE',
                    'heading' => 'Frequently Asked Questions',
                    'items' => [
                        ['title' => 'How quickly are orders dispatched?', 'subtitle' => 'All verified items dispatch within 24–48 business hours with tracking.'],
                        ['title' => 'Are sizing and variant adjustments supported?', 'subtitle' => 'Yes — every product connects directly to real-time variant stock and checkout.'],
                    ],
                ],
            ],

            'lead_enquiry' => [
                'type' => 'lead_enquiry',
                'label' => 'Contact & Lead Capture Form',
                'affinity' => ['all'],
                'allow_duplicate' => false,
                'allow_delete' => true,
                'variants' => ['split-contact', 'centered-card'],
                'fields' => [
                    ['key' => 'eyebrow', 'label' => 'Eyebrow', 'type' => 'text', 'max' => 50],
                    ['key' => 'heading', 'label' => 'Enquiry Heading', 'type' => 'text', 'max' => 90],
                    ['key' => 'subcopy', 'label' => 'Description', 'type' => 'textarea', 'max' => 240],
                    ['key' => 'submit_label', 'label' => 'Submit Button Text', 'type' => 'text', 'max' => 40],
                    ['key' => 'contact_email', 'label' => 'Contact Email', 'type' => 'text', 'max' => 120],
                    ['key' => 'whatsapp_number', 'label' => 'WhatsApp Number', 'type' => 'text', 'max' => 20],
                    ['key' => 'business_hours', 'label' => 'Opening Hours', 'type' => 'text', 'max' => 80],
                    ['key' => 'location_text', 'label' => 'Studio / Location Line', 'type' => 'text', 'max' => 100],
                ],
                'defaults' => [
                    'eyebrow' => 'DIRECT LINE',
                    'heading' => 'Start a Conversation',
                    'subcopy' => 'Submit a direct inquiry to receive tailored specifications, pricing, or project availability.',
                    'submit_label' => 'Send Enquiry',
                    'contact_email' => '',
                    'whatsapp_number' => '',
                    'business_hours' => 'Mon–Sat • 10:00 – 19:00',
                    'location_text' => '',
                ],
            ],

            'site_footer' => [
                'type' => 'site_footer',
                'label' => 'Site Footer',
                'affinity' => ['all'],
                'allow_duplicate' => false,
                'allow_delete' => false,
                'variants' => ['architectural', 'minimal-bar'],
                'fields' => [
                    ['key' => 'tagline', 'label' => 'Footer Brand Manifesto', 'type' => 'textarea', 'max' => 180],
                    ['key' => 'instagram_url', 'label' => 'Instagram URL', 'type' => 'url'],
                    ['key' => 'legal_note', 'label' => 'Copyright / Legal Line', 'type' => 'text', 'max' => 140],
                    ['key' => 'show_newsletter', 'label' => 'Show Newsletter Opt-in', 'type' => 'toggle'],
                    ['key' => 'links', 'label' => 'Footer Column Links', 'type' => 'links_list'],
                ],
                'defaults' => [
                    'tagline' => 'Designed and powered on K71 Storefront Infrastructure.',
                    'instagram_url' => '',
                    'legal_note' => 'All rights reserved.',
                    'show_newsletter' => true,
                    'links' => [
                        ['label' => 'Collection', 'url' => '#collection'],
                        ['label' => 'Enquire', 'url' => '#enquire'],
                    ],
                ],
            ],
        ];
    }

    public function buildEditorSchema(array $definition): array
    {
        $mainCategory = $definition['main_category'] ?? 'ecommerce-stores';
        $subcategory = $definition['subcategory'] ?? 'other-products';
        $schemas = $this->sectionSchemas();

        $compatibleSections = [];
        foreach ($schemas as $type => $meta) {
            if (in_array('all', $meta['affinity'], true) || in_array($mainCategory, $meta['affinity'], true) || in_array($subcategory, $meta['affinity'], true)) {
                $compatibleSections[] = [
                    'type' => $type,
                    'label' => $meta['label'],
                    'allow_duplicate' => $meta['allow_duplicate'],
                    'allow_delete' => $meta['allow_delete'],
                    'variants' => $meta['variants'],
                    'fields' => $meta['fields'],
                    'defaults' => $meta['defaults'],
                ];
            }
        }

        return [
            'engine_version' => '4.0',
            'main_category' => $mainCategory,
            'subcategory' => $subcategory,
            'layout_skin' => $definition['layout_skin'] ?? 'atelier-rail',
            'global_fields' => $this->globalTokenFields(),
            'section_schemas' => $schemas,
            'compatible_sections' => $compatibleSections,
        ];
    }

    public function hydrateConfig(array $savedConfig, array $definition, ?Vendor $vendor = null): array
    {
        $defaultTokens = array_merge([
            'brand_name' => $vendor?->shop_name ?: ($definition['name'] ?? 'K71 Studio'),
            'logo_url' => $vendor?->logo_path ? '/storage/' . ltrim($vendor->logo_path, '/') : '',
            'favicon_url' => '',
            'bg_color' => '#F7F5F2',
            'surface_color' => '#FFFFFF',
            'ink_color' => '#141414',
            'muted_color' => '#666666',
            'accent_color' => '#111111',
            'accent_ink_color' => '#FFFFFF',
            'appearance_mode' => 'theme-default',
            'heading_font' => 'Space Grotesk',
            'body_font' => 'Inter',
            'type_scale' => 'balanced',
            'content_width' => '1280px',
            'section_spacing' => 'balanced',
            'border_radius' => 12,
            'button_shape' => 'pill',
            'shadow_style' => 'subtle',
            'image_treatment' => 'natural',
            'animation_intensity' => 'full',
            'reduced_motion' => false,
            'disable_3d_mobile' => false,
        ], is_array($definition['tokens'] ?? null) ? $definition['tokens'] : []);

        // Support legacy flat v3 configs safely if saved previously
        $legacyMap = [];
        foreach (['brand_name', 'logo_url', 'favicon_url', 'heading_font', 'body_font', 'border_radius', 'appearance_mode', 'animation_intensity', 'reduced_motion', 'disable_3d_mobile'] as $k) {
            if (!empty($savedConfig[$k])) {
                $legacyMap[$k] = $savedConfig[$k];
            }
        }
        if (!empty($savedConfig['primary_color'])) $legacyMap['accent_color'] = $savedConfig['primary_color'];
        if (!empty($savedConfig['background_color'])) $legacyMap['bg_color'] = $savedConfig['background_color'];
        if (!empty($savedConfig['text_color'])) $legacyMap['ink_color'] = $savedConfig['text_color'];

        $tokens = array_merge($defaultTokens, $legacyMap, is_array($savedConfig['tokens'] ?? null) ? $savedConfig['tokens'] : []);

        $schemas = $this->sectionSchemas();
        $defaultSections = is_array($definition['sections'] ?? null) ? $definition['sections'] : [];
        $savedSections = is_array($savedConfig['sections'] ?? null) ? $savedConfig['sections'] : null;

        $sections = [];
        $warnings = [];

        $sourceSections = ($savedSections !== null && count($savedSections) > 0) ? $savedSections : $defaultSections;
        foreach ($sourceSections as $idx => $sec) {
            if (!is_array($sec)) continue;
            $type = (string) ($sec['type'] ?? '');
            if (!isset($schemas[$type])) {
                $warnings[] = "Skipped unsupported section type '{$type}'.";
                continue;
            }
            $schema = $schemas[$type];
            $defaults = $schema['defaults'];
            $matchingDef = collect($defaultSections)->firstWhere('type', $type);
            $mergedSettings = array_merge(
                $defaults,
                is_array($matchingDef['settings'] ?? null) ? $matchingDef['settings'] : [],
                is_array($sec['settings'] ?? null) ? $sec['settings'] : []
            );

            // Apply legacy headline override onto hero cleanly if coming from v3 draft
            if ($idx === 1 && $type === 'hero_stage' && !empty($savedConfig['hero_headline_override']) && empty($savedConfig['sections'])) {
                $mergedSettings['heading'] = $savedConfig['hero_headline_override'];
            }

            $sections[] = [
                'id' => preg_replace('/[^a-z0-9_\-]/i', '', (string) ($sec['id'] ?? "{$type}_{$idx}")) ?: "{$type}_{$idx}",
                'type' => $type,
                'label' => trim((string) ($sec['label'] ?? $schema['label'])) ?: $schema['label'],
                'enabled' => array_key_exists('enabled', $sec) ? (bool) $sec['enabled'] : true,
                'locked' => array_key_exists('locked', $sec) ? (bool) $sec['locked'] : !$schema['allow_delete'],
                'variant' => in_array((string) ($sec['variant'] ?? ''), $schema['variants'], true) ? (string) $sec['variant'] : $schema['variants'][0],
                'style' => array_merge([
                    'bg' => '',
                    'text' => '',
                    'align' => 'left',
                    'padding' => 'inherit',
                ], is_array($sec['style'] ?? null) ? $sec['style'] : []),
                'settings' => $mergedSettings,
            ];
        }

        return [
            'schema_version' => 4,
            'theme_id' => $definition['theme_id'] ?? ($savedConfig['theme_id'] ?? ''),
            'layout_skin' => $definition['layout_skin'] ?? 'atelier-rail',
            'tokens' => $tokens,
            'sections' => $sections,
            'seo' => [
                'title' => (string) ($savedConfig['seo']['title'] ?? $savedConfig['seo_title'] ?? ($tokens['brand_name'] ?: ($definition['name'] ?? ''))),
                'description' => (string) ($savedConfig['seo']['description'] ?? $savedConfig['seo_description'] ?? ($definition['tagline'] ?? '')),
            ],
            'compatibility_warnings' => $warnings,
        ];
    }

    public function sanitizeConfig(array $input, array $definition, ?Vendor $vendor = null): array
    {
        $hydrated = $this->hydrateConfig($input, $definition, $vendor);
        $schemas = $this->sectionSchemas();

        $str = fn ($val, int $max = 160): string => mb_substr(trim(strip_tags((string) $val)), 0, $max);
        $color = fn ($val, string $fallback = ''): string => preg_match('/^#[0-9a-fA-F]{3,8}$/', trim((string) $val))
            ? strtoupper(trim((string) $val))
            : $fallback;
        $safeUrl = function ($val): string {
            $u = trim((string) $val);
            if ($u === '' || str_starts_with($u, '#')) {
                return mb_substr($u, 0, 120);
            }
            if (str_starts_with($u, '/') && !str_starts_with($u, '//') && !str_contains($u, '..')) {
                return mb_substr($u, 0, 400);
            }
            if (preg_match('#^https?://#i', $u) && filter_var($u, FILTER_VALIDATE_URL)) {
                return mb_substr($u, 0, 400);
            }
            return '';
        };

        $t = $hydrated['tokens'];
        $cleanTokens = [
            'brand_name' => $str($t['brand_name'] ?? '', 80) ?: ($vendor?->shop_name ?: 'Studio Store'),
            'logo_url' => $safeUrl($t['logo_url'] ?? ''),
            'favicon_url' => $safeUrl($t['favicon_url'] ?? ''),
            'bg_color' => $color($t['bg_color'] ?? '', '#F7F5F2'),
            'surface_color' => $color($t['surface_color'] ?? '', '#FFFFFF'),
            'ink_color' => $color($t['ink_color'] ?? '', '#141414'),
            'muted_color' => $color($t['muted_color'] ?? '', '#666666'),
            'accent_color' => $color($t['accent_color'] ?? '', '#111111'),
            'accent_ink_color' => $color($t['accent_ink_color'] ?? '', '#FFFFFF'),
            'appearance_mode' => in_array($t['appearance_mode'] ?? '', ['theme-default', 'light', 'dark'], true) ? $t['appearance_mode'] : 'theme-default',
            'heading_font' => in_array($t['heading_font'] ?? '', ThemeMarketplaceRegistry::ALLOWED_HEADING_FONTS, true) ? $t['heading_font'] : 'Space Grotesk',
            'body_font' => in_array($t['body_font'] ?? '', ThemeMarketplaceRegistry::ALLOWED_BODY_FONTS, true) ? $t['body_font'] : 'Inter',
            'type_scale' => in_array($t['type_scale'] ?? '', ['compact', 'balanced', 'editorial'], true) ? $t['type_scale'] : 'balanced',
            'content_width' => in_array($t['content_width'] ?? '', ['1120px', '1280px', '1440px', '100%'], true) ? $t['content_width'] : '1280px',
            'section_spacing' => in_array($t['section_spacing'] ?? '', ['compact', 'balanced', 'spacious'], true) ? $t['section_spacing'] : 'balanced',
            'border_radius' => max(0, min(36, (int) ($t['border_radius'] ?? 12))),
            'button_shape' => in_array($t['button_shape'] ?? '', ['pill', 'soft', 'sharp'], true) ? $t['button_shape'] : 'pill',
            'shadow_style' => in_array($t['shadow_style'] ?? '', ['none', 'subtle', 'elevated'], true) ? $t['shadow_style'] : 'subtle',
            'image_treatment' => in_array($t['image_treatment'] ?? '', ['natural', 'rounded', 'editorial-tint', 'grayscale-hover'], true) ? $t['image_treatment'] : 'natural',
            'animation_intensity' => in_array($t['animation_intensity'] ?? '', ['full', 'subtle', 'reduced'], true) ? $t['animation_intensity'] : 'full',
            'reduced_motion' => filter_var($t['reduced_motion'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'disable_3d_mobile' => filter_var($t['disable_3d_mobile'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ];

        $cleanSections = [];
        foreach (array_slice($hydrated['sections'], 0, 24) as $idx => $sec) {
            $type = $sec['type'] ?? '';
            if (!isset($schemas[$type])) continue;
            $schema = $schemas[$type];
            $rawSet = is_array($sec['settings'] ?? null) ? $sec['settings'] : [];
            $cleanSet = [];

            foreach ($schema['fields'] as $field) {
                $k = $field['key'];
                $val = $rawSet[$k] ?? ($schema['defaults'][$k] ?? null);
                $cleanSet[$k] = match ($field['type']) {
                    'text', 'textarea' => $str($val ?? '', (int) ($field['max'] ?? 320)),
                    'image', 'url' => $safeUrl($val ?? ''),
                    'color' => $color($val ?? ''),
                    'toggle' => filter_var($val ?? false, FILTER_VALIDATE_BOOLEAN),
                    'range' => max((int) ($field['min'] ?? 0), min((int) ($field['max'] ?? 100000), (int) $val)),
                    'select' => in_array((string) $val, array_map('strval', $field['options'] ?? []), true)
                        ? (string) $val
                        : (string) ($schema['defaults'][$k] ?? ($field['options'][0] ?? '')),
                    'links_list' => $this->sanitizeLinks($val, $safeUrl, $str),
                    'items_list' => $this->sanitizeItems($val, $safeUrl, $str),
                    'colourways_list' => $this->sanitizeColourways($val, $safeUrl, $color, $str),
                    default => $str($val ?? '', 200),
                };
            }

            $rawStyle = is_array($sec['style'] ?? null) ? $sec['style'] : [];
            $cleanStyle = [
                'bg' => $color($rawStyle['bg'] ?? ''),
                'text' => $color($rawStyle['text'] ?? ''),
                'align' => in_array($rawStyle['align'] ?? '', ['left', 'center', 'right'], true) ? $rawStyle['align'] : 'left',
                'padding' => in_array($rawStyle['padding'] ?? '', ['inherit', 'compact', 'balanced', 'spacious'], true) ? $rawStyle['padding'] : 'inherit',
            ];

            $cleanSections[] = [
                'id' => preg_replace('/[^a-z0-9_\-]/i', '', (string) ($sec['id'] ?? "sec_{$idx}")) ?: "sec_{$idx}",
                'type' => $type,
                'label' => $str($sec['label'] ?? $schema['label'], 60) ?: $schema['label'],
                'enabled' => filter_var($sec['enabled'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'locked' => filter_var($sec['locked'] ?? !$schema['allow_delete'], FILTER_VALIDATE_BOOLEAN),
                'variant' => in_array($sec['variant'] ?? '', $schema['variants'], true) ? $sec['variant'] : $schema['variants'][0],
                'style' => $cleanStyle,
                'settings' => $cleanSet,
            ];
        }

        return [
            'schema_version' => 4,
            'theme_id' => $hydrated['theme_id'],
            'layout_skin' => array_key_exists($hydrated['layout_skin'], self::LAYOUT_SKINS) ? $hydrated['layout_skin'] : 'atelier-rail',
            'tokens' => $cleanTokens,
            'sections' => $cleanSections,
            'seo' => [
                'title' => $str($hydrated['seo']['title'] ?? $cleanTokens['brand_name'], 80),
                'description' => $str($hydrated['seo']['description'] ?? '', 180),
            ],
        ];
    }

    protected function sanitizeLinks(mixed $val, callable $safeUrl, callable $str): array
    {
        if (!is_array($val)) return [];
        $out = [];
        foreach (array_slice($val, 0, 12) as $row) {
            if (!is_array($row)) continue;
            $label = $str($row['label'] ?? '', 40);
            if ($label === '') continue;
            $out[] = ['label' => $label, 'url' => $safeUrl($row['url'] ?? '#') ?: '#'];
        }
        return $out;
    }

    protected function sanitizeItems(mixed $val, callable $safeUrl, callable $str): array
    {
        if (!is_array($val)) return [];
        $out = [];
        foreach (array_slice($val, 0, 16) as $row) {
            if (!is_array($row)) continue;
            $title = $str($row['title'] ?? '', 120);
            if ($title === '') continue;
            $out[] = [
                'title' => $title,
                'subtitle' => $str($row['subtitle'] ?? '', 260),
                'image_url' => $safeUrl($row['image_url'] ?? ''),
                'badge' => $str($row['badge'] ?? '', 40),
            ];
        }
        return $out;
    }

    protected function sanitizeColourways(mixed $val, callable $safeUrl, callable $color, callable $str): array
    {
        if (!is_array($val)) return [];
        $out = [];
        foreach (array_slice($val, 0, 12) as $row) {
            if (!is_array($row)) continue;
            $name = $str($row['name'] ?? '', 40);
            if ($name === '') continue;
            $out[] = [
                'name' => $name,
                'hex' => $color($row['hex'] ?? '', '#EC8961'),
                'bg_to' => $color($row['bg_to'] ?? '', '#FBCDAA'),
                'tag' => $str($row['tag'] ?? $name, 60),
                'price' => preg_replace('/[^0-9.]/', '', (string) ($row['price'] ?? '4999')) ?: '4999',
                'image_url' => $safeUrl($row['image_url'] ?? ''),
            ];
        }
        return $out;
    }
}
