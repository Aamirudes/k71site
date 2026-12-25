<?php

namespace App\Services\Storefront\Engine;

use App\Models\StorefrontTheme;
use Illuminate\Support\Facades\File;

class ThemeDefinitionRepository
{
    public const DEFINITIONS_DIR = 'themes/_definitions';

    protected array $memoryCache = [];

    public function __construct(
        protected ThemeComponentRegistry $registry
    ) {}

    public function definitionPath(string $themeId): string
    {
        $clean = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim($themeId)));
        return base_path(self::DEFINITIONS_DIR . '/' . $clean . '.json');
    }

    public function exists(string $themeId): bool
    {
        return File::isFile($this->definitionPath($themeId));
    }

    public function getDefinition(StorefrontTheme|string $themeOrId): array
    {
        $themeId = $themeOrId instanceof StorefrontTheme ? $themeOrId->theme_id : (string) $themeOrId;
        $clean = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim($themeId)));

        if (isset($this->memoryCache[$clean])) {
            return $this->memoryCache[$clean];
        }

        $path = $this->definitionPath($clean);
        if (File::isFile($path)) {
            $decoded = json_decode((string) File::get($path), true);
            if (is_array($decoded) && !empty($decoded['sections'])) {
                return $this->memoryCache[$clean] = $decoded;
            }
        }

        // Fallback structured synthesis from DB theme metadata if JSON not yet exported
        $theme = $themeOrId instanceof StorefrontTheme
            ? $themeOrId
            : StorefrontTheme::where('theme_id', $clean)->first();

        $mainCat = $theme?->main_category_slug ?: 'ecommerce-stores';
        $subCat = $theme?->subcategory_slug ?: 'other-products';
        $fallback = $this->synthesizeFallback($theme?->theme_id ?: $clean, $theme?->name ?: ucfirst($clean), $mainCat, $subCat, $theme?->tagline ?: '', $theme?->layout_skin ?: 'atelier-rail', $theme?->appearance ?: 'light');

        return $this->memoryCache[$clean] = $fallback;
    }

    public function saveDefinition(string $themeId, array $definition): string
    {
        $dir = base_path(self::DEFINITIONS_DIR);
        if (!File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }
        $path = $this->definitionPath($themeId);
        File::put($path, json_encode($definition, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        unset($this->memoryCache[strtolower(trim($themeId))]);
        return $path;
    }

    protected function synthesizeFallback(string $themeId, string $name, string $mainCat, string $subCat, string $tagline, string $skin, string $appearance): array
    {
        $isDark = $appearance === 'dark';
        $schemas = $this->registry->sectionSchemas();

        $types = match ($mainCat) {
            'portfolio-gallery' => ['header_nav', 'hero_stage', 'marquee_ticker', 'portfolio_gallery', 'services_matrix', 'story_split', 'lead_enquiry', 'site_footer'],
            'business-corporate' => ['header_nav', 'hero_stage', 'stats_specs', 'services_matrix', 'team_testimonials', 'faq_accordion', 'lead_enquiry', 'site_footer'],
            default => ['header_nav', 'hero_stage', 'marquee_ticker', 'product_catalogue', 'story_split', 'faq_accordion', 'lead_enquiry', 'site_footer'],
        };

        $sections = [];
        foreach ($types as $i => $type) {
            $s = $schemas[$type];
            $settings = $s['defaults'];
            if ($type === 'hero_stage') {
                $settings['heading'] = $name;
                $settings['subheading'] = $tagline ?: $settings['subheading'];
            }
            $sections[] = [
                'id' => "{$type}_{$i}",
                'type' => $type,
                'label' => $s['label'],
                'enabled' => true,
                'locked' => !$s['allow_delete'],
                'variant' => $s['variants'][0],
                'style' => ['bg' => '', 'text' => '', 'align' => 'left', 'padding' => 'inherit'],
                'settings' => $settings,
            ];
        }

        return [
            'theme_id' => $themeId,
            'name' => $name,
            'tagline' => $tagline,
            'main_category' => $mainCat,
            'subcategory' => $subCat,
            'layout_skin' => array_key_exists($skin, ThemeComponentRegistry::LAYOUT_SKINS) ? $skin : 'atelier-rail',
            'conversion_mode' => 'component_native',
            'tokens' => [
                'brand_name' => $name,
                'bg_color' => $isDark ? '#0B0B0D' : '#F7F5F2',
                'surface_color' => $isDark ? '#151519' : '#FFFFFF',
                'ink_color' => $isDark ? '#F5F4F0' : '#141414',
                'muted_color' => $isDark ? '#9A9892' : '#66635E',
                'accent_color' => $isDark ? '#FFFFFF' : '#111111',
                'accent_ink_color' => $isDark ? '#0B0B0D' : '#FFFFFF',
                'heading_font' => 'Space Grotesk',
                'body_font' => 'Inter',
                'appearance_mode' => $isDark ? 'dark' : 'light',
            ],
            'sections' => $sections,
        ];
    }
}
