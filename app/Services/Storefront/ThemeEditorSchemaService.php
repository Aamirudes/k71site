<?php

namespace App\Services\Storefront;

class ThemeEditorSchemaService
{
    public function buildSchemaForTheme(string $mainCategory, string $subcategory, array $capabilities = []): array
    {
        $supports3d = in_array('three', $capabilities, true) || in_array('canvas', $capabilities, true);
        $supportsMotion = in_array('gsap', $capabilities, true) || $supports3d;

        $sections = [
            [
                'key' => 'global_branding',
                'label' => 'Logo, Brand & Colors',
                'fields' => [
                    ['key' => 'brand_name', 'label' => 'Your Brand / Wordmark Text', 'type' => 'text', 'max' => 80],
                    ['key' => 'brand_tagline', 'label' => 'Short Brand Tagline', 'type' => 'text', 'max' => 120],
                    ['key' => 'logo_url', 'label' => 'Upload Logo Image (overrides text wordmark)', 'type' => 'image_upload'],
                    ['key' => 'logo_height', 'label' => 'Logo Height (px)', 'type' => 'range', 'min' => 18, 'max' => 76],
                    ['key' => 'favicon_url', 'label' => 'Favicon Image', 'type' => 'image_upload'],
                    ['key' => 'primary_color', 'label' => 'Primary Accent Color', 'type' => 'color'],
                    ['key' => 'background_color', 'label' => 'Background Override (optional)', 'type' => 'color'],
                    ['key' => 'text_color', 'label' => 'Text Color Override (optional)', 'type' => 'color'],
                    ['key' => 'heading_font', 'label' => 'Heading Font', 'type' => 'select', 'options' => ThemeMarketplaceRegistry::ALLOWED_HEADING_FONTS],
                    ['key' => 'body_font', 'label' => 'Body Font', 'type' => 'select', 'options' => ThemeMarketplaceRegistry::ALLOWED_BODY_FONTS],
                    ['key' => 'border_radius', 'label' => 'Corner Radius (px)', 'type' => 'range', 'min' => 0, 'max' => 32],
                    ['key' => 'appearance_mode', 'label' => 'Appearance Preference', 'type' => 'select', 'options' => ['theme-default', 'light', 'dark']],
                ],
            ],
            [
                'key' => 'tagged_products_sec',
                'label' => 'Tag Your Products',
                'fields' => [],
            ],
            [
                'key' => 'text_swaps_sec',
                'label' => 'Replace Any Text',
                'fields' => [],
            ],
            [
                'key' => 'header_announcement',
                'label' => 'Header & Announcement',
                'fields' => [
                    ['key' => 'announcement_enabled', 'label' => 'Show Announcement Bar', 'type' => 'toggle'],
                    ['key' => 'announcement_text', 'label' => 'Announcement Text', 'type' => 'text', 'max' => 140],
                    ['key' => 'announcement_link', 'label' => 'Announcement Link', 'type' => 'url'],
                    ['key' => 'hero_headline_override', 'label' => 'Hero Headline Override', 'type' => 'text', 'max' => 100],
                    ['key' => 'hero_subcopy_override', 'label' => 'Hero Subtitle Override', 'type' => 'textarea', 'max' => 240],
                    ['key' => 'cta_label_override', 'label' => 'Primary Button Label', 'type' => 'text', 'max' => 40],
                    ['key' => 'cta_url_override', 'label' => 'Primary Button Link', 'type' => 'url'],
                ],
            ],
            [
                'key' => 'dock_integrations',
                'label' => 'K71 Platform Dock & Contact',
                'fields' => [
                    ['key' => 'show_k71_dock', 'label' => 'Show Interactive Store / Enquiry Dock', 'type' => 'toggle'],
                    ['key' => 'dock_position', 'label' => 'Dock Position', 'type' => 'select', 'options' => ['bottom-right', 'bottom-left']],
                    ['key' => 'contact_email', 'label' => 'Contact Email', 'type' => 'text', 'max' => 120],
                    ['key' => 'whatsapp_number', 'label' => 'WhatsApp Number (digits)', 'type' => 'text', 'max' => 20],
                    ['key' => 'instagram_url', 'label' => 'Instagram URL', 'type' => 'url'],
                    ['key' => 'footer_note', 'label' => 'Custom Footer Note', 'type' => 'text', 'max' => 160],
                ],
            ],
            [
                'key' => 'seo',
                'label' => 'SEO & Metadata',
                'fields' => [
                    ['key' => 'seo_title', 'label' => 'SEO Page Title', 'type' => 'text', 'max' => 80],
                    ['key' => 'seo_description', 'label' => 'SEO Meta Description', 'type' => 'textarea', 'max' => 160],
                ],
            ],
        ];

        if ($supportsMotion) {
            $sections[] = [
                'key' => 'motion_accessibility',
                'label' => 'Animation & 3D Performance',
                'fields' => [
                    ['key' => 'animation_intensity', 'label' => 'Animation Intensity', 'type' => 'select', 'options' => ['full', 'subtle', 'reduced']],
                    ['key' => 'reduced_motion', 'label' => 'Force Reduced Motion', 'type' => 'toggle'],
                    ['key' => 'disable_3d_mobile', 'label' => 'Pause Heavy 3D on Mobile', 'type' => 'toggle'],
                ],
            ];
        }

        $module = match ($mainCategory) {
            'portfolio-gallery' => [
                'key' => 'portfolio_module',
                'label' => 'Portfolio & Case Studies',
                'fields' => [
                    ['key' => 'show_projects_drawer', 'label' => 'Show Live Projects & Case Studies', 'type' => 'toggle'],
                    ['key' => 'show_enquiry_button', 'label' => 'Show Hire / Enquiry Button', 'type' => 'toggle'],
                    ['key' => 'portfolio_heading', 'label' => 'Projects Heading', 'type' => 'text', 'max' => 60],
                ],
            ],
            'business-corporate' => [
                'key' => 'business_module',
                'label' => 'Services, Team & Leads',
                'fields' => [
                    ['key' => 'show_services_drawer', 'label' => 'Show Live Services & Team', 'type' => 'toggle'],
                    ['key' => 'show_enquiry_button', 'label' => 'Enable Lead Capture Form', 'type' => 'toggle'],
                    ['key' => 'business_hours', 'label' => 'Opening Hours', 'type' => 'text', 'max' => 80],
                ],
            ],
            default => [
                'key' => 'commerce_module',
                'label' => 'K71 Store & Cart Integration',
                'fields' => [
                    ['key' => 'show_live_catalog', 'label' => 'Connect Real Store Catalog & Cart', 'type' => 'toggle'],
                    ['key' => 'show_prices', 'label' => 'Show Product Prices', 'type' => 'toggle'],
                    ['key' => 'show_quick_buy', 'label' => 'Show Quick Shop / Cart CTA', 'type' => 'toggle'],
                    ['key' => 'catalog_heading', 'label' => 'Store Drawer Heading', 'type' => 'text', 'max' => 60],
                ],
            ],
        };

        $sections[] = $module;

        return [
            'version' => '1.0',
            'main_category' => $mainCategory,
            'subcategory' => $subcategory,
            'supports_3d' => $supports3d,
            'supports_motion' => $supportsMotion,
            'sections' => $sections,
        ];
    }

    public function sanitizeConfig(array $input): array
    {
        $str = fn ($k, $max = 160) => mb_substr(trim(strip_tags((string) ($input[$k] ?? ''))), 0, $max);
        $color = fn ($k) => preg_match('/^#[0-9a-fA-F]{6}$/', trim((string) ($input[$k] ?? ''))) ? strtoupper(trim((string) $input[$k])) : '';
        $url = function ($k) use ($input): string {
            $u = trim((string) ($input[$k] ?? ''));
            if ($u === '') return '';
            if (str_starts_with($u, '/') && !str_starts_with($u, '//') && !str_contains($u, '..')) return mb_substr($u, 0, 300);
            if (preg_match('#^https?://#i', $u) && filter_var($u, FILTER_VALIDATE_URL)) return mb_substr($u, 0, 300);
            return '';
        };
        $bool = fn ($k, $default = false) => array_key_exists($k, $input) ? filter_var($input[$k], FILTER_VALIDATE_BOOLEAN) : $default;

        $headingFont = in_array($str('heading_font', 40), ThemeMarketplaceRegistry::ALLOWED_HEADING_FONTS, true)
            ? $str('heading_font', 40) : '';
        $bodyFont = in_array($str('body_font', 40), ThemeMarketplaceRegistry::ALLOWED_BODY_FONTS, true)
            ? $str('body_font', 40) : '';
        $mode = in_array($str('appearance_mode', 20), ['theme-default', 'light', 'dark'], true)
            ? $str('appearance_mode', 20) : 'theme-default';
        $intensity = in_array($str('animation_intensity', 20), ['full', 'subtle', 'reduced'], true)
            ? $str('animation_intensity', 20) : 'full';
        $dockPos = in_array($str('dock_position', 20), ['bottom-right', 'bottom-left'], true)
            ? $str('dock_position', 20) : 'bottom-right';

        // Sanitize tagged real vendor products (array of {product_id, badge})
        $taggedRaw = $input['tagged_products'] ?? [];
        if (is_string($taggedRaw)) {
            $taggedRaw = json_decode($taggedRaw, true) ?: [];
        }
        $taggedClean = [];
        if (is_array($taggedRaw)) {
            foreach (array_slice($taggedRaw, 0, 20) as $row) {
                if (!is_array($row)) continue;
                $pid = (int) ($row['product_id'] ?? 0);
                if ($pid <= 0) continue;
                $badge = mb_substr(trim(strip_tags((string) ($row['badge'] ?? ''))), 0, 28);
                $taggedClean[] = ['product_id' => $pid, 'badge' => $badge];
            }
        }

        // Sanitize custom find->replace text pairs inside the HTML theme
        $swapsRaw = $input['text_replacements'] ?? [];
        if (is_string($swapsRaw)) {
            $swapsRaw = json_decode($swapsRaw, true) ?: [];
        }
        $swapsClean = [];
        if (is_array($swapsRaw)) {
            foreach (array_slice($swapsRaw, 0, 12) as $row) {
                if (!is_array($row)) continue;
                $find = mb_substr(trim(strip_tags((string) ($row['find'] ?? ''))), 0, 80);
                $replace = mb_substr(trim(strip_tags((string) ($row['replace'] ?? ''))), 0, 120);
                if ($find === '') continue;
                $swapsClean[] = ['find' => $find, 'replace' => $replace];
            }
        }

        return [
            'brand_name' => $str('brand_name', 80),
            'brand_tagline' => $str('brand_tagline', 120),
            'logo_url' => $url('logo_url'),
            'logo_height' => max(18, min(76, (int) ($input['logo_height'] ?? 32))),
            'favicon_url' => $url('favicon_url'),
            'tagged_products' => $taggedClean,
            'text_replacements' => $swapsClean,
            'primary_color' => $color('primary_color'),
            'background_color' => $color('background_color'),
            'text_color' => $color('text_color'),
            'heading_font' => $headingFont,
            'body_font' => $bodyFont,
            'border_radius' => max(0, min(32, (int) ($input['border_radius'] ?? 0))),
            'appearance_mode' => $mode,
            'announcement_enabled' => $bool('announcement_enabled', false),
            'announcement_text' => $str('announcement_text', 140),
            'announcement_link' => $url('announcement_link'),
            'hero_headline_override' => $str('hero_headline_override', 100),
            'hero_subcopy_override' => $str('hero_subcopy_override', 240),
            'cta_label_override' => $str('cta_label_override', 40),
            'cta_url_override' => $url('cta_url_override'),
            'show_k71_dock' => $bool('show_k71_dock', true),
            'dock_position' => $dockPos,
            'contact_email' => $str('contact_email', 120),
            'whatsapp_number' => preg_replace('/[^0-9]/', '', $str('whatsapp_number', 20)),
            'instagram_url' => $url('instagram_url'),
            'footer_note' => $str('footer_note', 160),
            'seo_title' => $str('seo_title', 80),
            'seo_description' => $str('seo_description', 160),
            'animation_intensity' => $intensity,
            'reduced_motion' => $bool('reduced_motion', false),
            'disable_3d_mobile' => $bool('disable_3d_mobile', false),
            'show_live_catalog' => $bool('show_live_catalog', true),
            'show_prices' => $bool('show_prices', true),
            'show_quick_buy' => $bool('show_quick_buy', true),
            'catalog_heading' => $str('catalog_heading', 60) ?: 'Shop Collection',
            'show_projects_drawer' => $bool('show_projects_drawer', true),
            'show_enquiry_button' => $bool('show_enquiry_button', true),
            'portfolio_heading' => $str('portfolio_heading', 60) ?: 'Selected Works',
            'show_services_drawer' => $bool('show_services_drawer', true),
            'business_hours' => $str('business_hours', 80),
        ];
    }
}
