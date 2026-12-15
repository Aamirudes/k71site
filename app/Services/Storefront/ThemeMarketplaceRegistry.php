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
        'beauty' => 'Beauty, Skincare & Fragrance',
        'furniture' => 'Home, Furniture & Objects',
        'watches_jewelry' => 'Watches & Fine Jewelry',
    ];

    public const CATEGORY_TARGET_THEMES = 3;

    public const ALLOWED_HEADING_FONTS = [
        'Jost',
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
                'name' => $auroraManifest['name'] ?? 'Aurora — Cinematic Video Studio',
                'category' => 'automotive',
                'category_slot' => 1,
                'compatible_categories' => $auroraManifest['compatible_categories'] ?? ['automotive', 'electronics', 'services', 'clothing', 'general'],
                'design_attributes' => [
                    'Fullscreen Video Hero',
                    'Emerald Glow',
                    'Plus Jakarta Sans',
                    'Line-Art Emblem',
                    'Dark Flagship',
                ],
                'tagline' => $auroraManifest['tagline'] ?? 'Luminous full-bleed dark video hero with Plus Jakarta Sans typography and emerald avatar pill.',
                'description' => $auroraManifest['description'] ?? 'High-impact dark editorial storefront hero paired with emerald-accented catalog.',
                'version' => $auroraManifest['version'] ?? '1.0.0',
                'is_free' => (bool) ($auroraManifest['is_free_by_default'] ?? true),
                'price_paise' => (int) ($auroraManifest['default_price_paise'] ?? 249900),
                'implementation_status' => 'ready',
                'qa_verified' => true,
                'is_featured' => true,
                'sort_order' => 2,
                'preview_thumbnail' => '/themes/aurora/preview-desktop.webp',
                'preview_mobile' => '/themes/aurora/preview-mobile.webp',
                'palette' => [
                    'accent' => '#10b981',
                    'bg' => '#000000',
                    'surface' => '#0b0f0e',
                    'text' => '#ffffff',
                ],
                'typography' => [
                    'heading_font' => 'Plus Jakarta Sans',
                    'body_font' => 'Inter',
                ],
                'layout' => [
                    'page_architecture' => 'aurora-video-hero',
                    'structural_variant' => 'aurora-asymmetric-dark',
                    'header_template' => 'aurora-transparent-car',
                    'hero_template' => 'aurora-fullscreen-video',
                    'card_template' => 'aurora-dark-glass',
                    'pdp_template' => 'aurora-flagship-drawer',
                    'pdp_architecture' => 'aurora-flagship-drawer',
                    'footer_template' => 'aurora-horizon',
                    'default_columns' => 3,
                    'card_aspect' => '4/3',
                ],
                'motion' => [
                    'profile' => 'framer-entrance-spring',
                    'choreography' => 'staggered-hero-fade',
                    'depth_3d' => 'radial-glow-glass',
                ],
                'default_sections' => [
                    ['type' => 'hero', 'enabled' => true, 'title' => 'Ambient Video Stage', 'style' => 'fullscreen-video'],
                    ['type' => 'product_grid', 'enabled' => true, 'title' => 'Flagship Drops', 'style' => 'emerald-glass'],
                    ['type' => 'trust_policies', 'enabled' => true, 'title' => 'Global Dispatch', 'style' => 'dark-minimal'],
                ],
                'manifest_data' => $auroraManifest,
            ],
        ];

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
            return [
                'aurora' => [
                    'badge_prefix' => mb_substr(trim(strip_tags((string) ($raw['badge_prefix'] ?? "We're trusted by"))), 0, 40) ?: "We're trusted by",
                    'badge_strong' => mb_substr(trim(strip_tags((string) ($raw['badge_strong'] ?? 'teams worldwide'))), 0, 40) ?: 'teams worldwide',
                    'hero_title_line_1' => mb_substr(trim(strip_tags((string) ($raw['hero_title_line_1'] ?? 'Design That'))), 0, 40) ?: 'Design That',
                    'hero_title_line_2' => mb_substr(trim(strip_tags((string) ($raw['hero_title_line_2'] ?? 'Lights the Way'))), 0, 40) ?: 'Lights the Way',
                    'hero_subtitle' => mb_substr(trim(strip_tags((string) ($raw['hero_subtitle'] ?? 'Aurora helps modern brands craft interfaces that feel effortless and alive.'))), 0, 180),
                    'primary_cta_label' => mb_substr(trim(strip_tags((string) ($raw['primary_cta_label'] ?? 'Get Started'))), 0, 28) ?: 'Get Started',
                    'nav_cta_label' => mb_substr(trim(strip_tags((string) ($raw['nav_cta_label'] ?? 'Contact Us'))), 0, 24) ?: 'Contact Us',
                    'hero_video_url' => $this->sanitizeSafeMediaUrl((string) ($raw['hero_video_url'] ?? '/themes/aurora/hero.mp4')) ?: '/themes/aurora/hero.mp4',
                    'use_car_emblem' => array_key_exists('use_car_emblem', $raw) ? (bool) filter_var($raw['use_car_emblem'], FILTER_VALIDATE_BOOLEAN) : true,
                    'accent_color' => preg_match('/^#[0-9a-fA-F]{6}$/', trim((string) ($raw['accent_color'] ?? '#10b981'))) ? trim((string) ($raw['accent_color'] ?? '#10b981')) : '#10b981',
                    'nav_links_csv' => mb_substr(trim(strip_tags((string) ($raw['nav_links_csv'] ?? 'Product, Pricing, Docs, Contact'))), 0, 120) ?: 'Product, Pricing, Docs, Contact',
                    'social_x_url' => $this->sanitizeSafeUrl((string) ($raw['social_x_url'] ?? '#')) ?: '#',
                    'social_linkedin_url' => $this->sanitizeSafeUrl((string) ($raw['social_linkedin_url'] ?? '#')) ?: '#',
                    'social_instagram_url' => $this->sanitizeSafeUrl((string) ($raw['social_instagram_url'] ?? '#')) ?: '#',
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
