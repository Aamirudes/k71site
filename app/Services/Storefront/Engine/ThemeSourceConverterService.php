<?php

namespace App\Services\Storefront\Engine;

use App\Models\StorefrontTheme;
use App\Services\Storefront\ThemeMarketplaceRegistry;
use App\Services\Storefront\ThemeSourceImportService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ThemeSourceConverterService
{
    public function __construct(
        protected ThemeComponentRegistry $componentRegistry,
        protected ThemeDefinitionRepository $definitions
    ) {}

    public function convertAllFromDatabaseAndDisk(): array
    {
        $sourceDir = base_path('themes/_html_sources');
        $sourceFiles = File::isDirectory($sourceDir) ? File::files($sourceDir) : [];
        $fileMap = [];
        foreach ($sourceFiles as $file) {
            if (strtolower($file->getExtension()) === 'html') {
                $slug = $this->slugFromFilename($file->getFilename());
                $fileMap[$slug] = $file->getPathname();
            }
        }

        $themes = StorefrontTheme::where('source_type', 'html_source')->get();
        $stats = ['total' => $themes->count(), 'converted' => 0, 'flagships' => 0, 'thumbnails_linked' => 0];

        foreach ($themes as $theme) {
            $htmlPath = $fileMap[$theme->theme_id]
                ?? ($theme->source_filename && File::isFile(base_path('themes/_html_sources/' . basename($theme->source_filename)))
                    ? base_path('themes/_html_sources/' . basename($theme->source_filename))
                    : null);

            $rawHtml = $htmlPath && File::isFile($htmlPath) ? (string) File::get($htmlPath) : '';
            $definition = $this->convertSingle($theme, $rawHtml);

            $this->definitions->saveDefinition($theme->theme_id, $definition);

            $archiveThumb = 'themes/archive/' . $theme->theme_id . '.jpg';
            $baseThumb = 'themes/archive/' . preg_replace('/-\d+$/', '', $theme->theme_id) . '.jpg';
            $thumbUrl = File::isFile(public_path($archiveThumb))
                ? '/' . $archiveThumb
                : (File::isFile(public_path($baseThumb)) ? '/' . $baseThumb : $theme->preview_thumbnail);
            if ($thumbUrl) {
                $stats['thumbnails_linked']++;
            }

            $editorSchema = $this->componentRegistry->buildEditorSchema($definition);

            $theme->update([
                'conversion_mode' => $definition['conversion_mode'],
                'layout_skin' => $definition['layout_skin'],
                'engine_version' => '4.0',
                'is_featured' => $theme->is_featured || ($definition['is_flagship'] ?? false),
                'preview_thumbnail' => $thumbUrl,
                'editor_schema' => $editorSchema,
            ]);

            $stats['converted']++;
            if ($definition['is_flagship'] ?? false) {
                $stats['flagships']++;
            }
        }

        return $stats;
    }

    public function convertSingle(StorefrontTheme $theme, string $rawHtml): array
    {
        $themeId = $theme->theme_id;
        $mainCat = $theme->main_category_slug ?: 'ecommerce-stores';
        $subCat = $theme->subcategory_slug ?: 'other-products';
        $caps = is_array($theme->capabilities) ? $theme->capabilities : [];

        $extracted = $this->extractDesignSignals($rawHtml, $theme);
        $skin = $this->resolveSkin($themeId, $mainCat, $subCat, $extracted);
        $tokens = $this->buildInitialTokens($theme, $skin, $extracted);

        // Build base sections adapted to main category, subcategory & original HTML capabilities
        $sections = $this->buildSectionsForTheme($theme, $skin, $extracted, $tokens);

        $flagships = $this->flagshipOverrides();
        $isFlagship = isset($flagships[$themeId]);
        if ($isFlagship) {
            $override = $flagships[$themeId];
            $skin = $override['layout_skin'] ?? $skin;
            $tokens = array_merge($tokens, $override['tokens'] ?? []);
            if (!empty($override['sections'])) {
                $sections = $this->mergeFlagshipSections($sections, $override['sections']);
            }
        }

        $conversionMode = 'component_native';

        return [
            'schema_version' => 4,
            'theme_id' => $themeId,
            'name' => $theme->name,
            'tagline' => $theme->tagline,
            'main_category' => $mainCat,
            'subcategory' => $subCat,
            'layout_skin' => $skin,
            'conversion_mode' => $conversionMode,
            'is_flagship' => $isFlagship,
            'capabilities' => $caps,
            'extracted_source' => [
                'original_title' => $extracted['title'],
                'detected_fonts' => $extracted['fonts'],
                'detected_palette' => $extracted['palette'],
                'extracted_images_count' => count($extracted['images']),
                'has_webgl_stage' => in_array('three', $caps, true) || in_array('canvas', $caps, true),
                'has_gsap_timeline' => in_array('gsap', $caps, true),
            ],
            'tokens' => $tokens,
            'sections' => $sections,
        ];
    }

    protected function extractDesignSignals(string $raw, StorefrontTheme $theme): array
    {
        if ($raw === '') {
            return [
                'title' => $theme->name,
                'description' => $theme->tagline ?: '',
                'headline' => $theme->name,
                'subcopy' => $theme->tagline ?: '',
                'cta' => 'Explore',
                'fonts' => [],
                'palette' => [],
                'images' => [],
                'is_dark' => ($theme->appearance === 'dark'),
                'aspect_hint' => 'landscape',
            ];
        }

        // Strip bulky inline base64 font blocks so regex extraction is fast & clean
        $slim = preg_replace('/url\(data:font\/[^)]+\)/i', 'url(inline-font)', $raw) ?? $raw;
        $slim = preg_replace('/src:\s*url\(inline-font\)\s*format\([^)]+\)/i', '', $slim) ?? $slim;

        $title = '';
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $slim, $m)) {
            $title = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($m[1]))));
        }
        $metaDesc = '';
        if (preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']+)["\']/i', $slim, $m)) {
            $metaDesc = trim(html_entity_decode($m[1]));
        }

        $bodyHtml = $slim;
        if (preg_match('/<body[^>]*>(.*?)<\/body>/is', $slim, $m)) {
            $bodyHtml = $m[1];
        }
        $noScript = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $bodyHtml) ?? $bodyHtml;
        $noScript = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $noScript) ?? $noScript;

        $headline = '';
        if (preg_match('/<h1[^>]*>(.*?)<\/h1>/is', $noScript, $m)) {
            $headline = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($m[1]))));
        } elseif (preg_match('/<h2[^>]*>(.*?)<\/h2>/is', $noScript, $m)) {
            $headline = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($m[1]))));
        }

        $subcopy = '';
        if (preg_match_all('/<p[^>]*>(.*?)<\/p>/is', $noScript, $pm)) {
            foreach ($pm[1] as $rawP) {
                $cleanP = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($rawP))));
                if (mb_strlen($cleanP) >= 24 && !str_contains($cleanP, '${')) {
                    $subcopy = mb_substr($cleanP, 0, 260);
                    break;
                }
            }
        }

        $cta = '';
        if (preg_match('/<(?:a|button)[^>]*class=["\'][^"\']*(?:cta|btn|hero|primary|shop|explore)[^"\']*["\'][^>]*>(.*?)<\/(?:a|button)>/is', $noScript, $cm)) {
            $candidateCta = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($cm[1]))));
            if ($candidateCta !== '' && mb_strlen($candidateCta) <= 32) {
                $cta = $candidateCta;
            }
        }

        // Extract fonts from @font-face or Google Fonts URLs
        $fonts = [];
        if (preg_match_all('/font-family\s*:\s*["\']?([a-zA-Z0-9 \-]+)["\']?/i', $slim, $ffm)) {
            foreach ($ffm[1] as $fn) {
                $clean = trim($fn);
                if ($clean !== '' && !in_array(strtolower($clean), ['inherit', 'sans-serif', 'serif', 'monospace', 'system-ui'], true)) {
                    $fonts[] = $clean;
                }
            }
        }

        // Extract hex palette from styles
        preg_match_all('/#([0-9a-fA-F]{6})\b/', $slim, $hm);
        $hexCounts = array_count_values(array_map('strtoupper', $hm[0] ?? []));
        arsort($hexCounts);
        $palette = array_slice(array_keys($hexCounts), 0, 10);

        // Extract valid external HTTPS image assets (prefer product/hero photos)
        preg_match_all('/https:\/\/[^\s"\'<>()]+\.(?:jpg|jpeg|png|webp|avif)/i', $raw, $im);
        $images = [];
        foreach (array_unique($im[0] ?? []) as $imgUrl) {
            if (strlen($imgUrl) <= 350 && !str_contains($imgUrl, '${')) {
                $images[] = $imgUrl;
            }
        }
        // Also extract higgs / cloudfront dynamic photo URLs even without extension
        if (empty($images)) {
            preg_match_all('/https:\/\/(?:d[a-z0-9]+\.cloudfront\.net|images\.higgs\.ai|images\.unsplash\.com)[^\s"\'<>)]+/i', $raw, $im2);
            foreach (array_unique($im2[0] ?? []) as $imgUrl) {
                if (strlen($imgUrl) <= 350 && !str_contains($imgUrl, '${')) {
                    $images[] = $imgUrl;
                }
            }
        }

        $bgHex = '';
        if (preg_match('/(?:--(?:bg|page|background|surface)|background(?:-color)?)\s*:\s*(#[0-9a-fA-F]{6})/i', $slim, $bm)) {
            $bgHex = strtoupper($bm[1]);
        } elseif (!empty($palette[0])) {
            $bgHex = $palette[0];
        }

        $isDark = $bgHex !== '' ? ($this->hexLuma($bgHex) < 120) : ($theme->appearance === 'dark');

        return [
            'title' => mb_substr($title ?: $theme->name, 0, 80),
            'description' => mb_substr($metaDesc ?: ($theme->tagline ?: ''), 0, 220),
            'headline' => mb_substr($headline ?: $theme->name, 0, 96),
            'subcopy' => mb_substr($subcopy ?: ($metaDesc ?: ($theme->tagline ?: '')), 0, 260),
            'cta' => $cta ?: ($theme->main_category_slug === 'portfolio-gallery' ? 'View Selected Works' : 'Explore Collection'),
            'fonts' => array_values(array_unique(array_slice($fonts, 0, 6))),
            'palette' => $palette,
            'images' => array_slice($images, 0, 14),
            'bg_hex' => $bgHex,
            'is_dark' => $isDark,
        ];
    }

    protected function resolveSkin(string $themeId, string $mainCat, string $subCat, array $extracted): string
    {
        $l = strtolower($themeId . ' ' . $subCat);

        if (str_contains($l, 'sneaker') || str_contains($l, 'shoe') || str_contains($l, 'footwear') || str_contains($l, 'superbike') || str_contains($l, 'bike-lineup')) {
            return 'footwear-stage';
        }
        if (str_contains($l, 'oval') || str_contains($l, 'fragrance') || str_contains($l, 'serum') || str_contains($l, 'perfume') || str_contains($l, 'vell') || str_contains($l, 'lookbook')) {
            return 'oval-editorial';
        }
        if (str_contains($l, 'jack') || str_contains($l, 'axon') || str_contains($l, 'crt') || str_contains($l, 'vhs') || str_contains($l, 'experiment') || str_contains($l, 'sky-tear') || str_contains($l, 'print-ring')) {
            return 'brutal-kinetic';
        }
        if (str_contains($l, 'freight') || str_contains($l, 'forge') || str_contains($l, 'tower') || str_contains($l, 'spaces') || str_contains($l, 'laptop') || str_contains($l, 'travel') || $mainCat === 'business-corporate') {
            return 'industrial-scroll';
        }
        if (str_contains($l, 'bakery') || str_contains($l, 'coffee') || str_contains($l, 'brew') || str_contains($l, 'cookie') || str_contains($l, 'honey') || str_contains($l, 'kaya') || str_contains($l, 'mint') || str_contains($l, 'smoothie') || str_contains($l, 'protein') || str_contains($l, 'poke') || str_contains($l, 'toy') || str_contains($l, 'plush') || str_contains($l, 'lamp') || str_contains($l, 'record')) {
            return 'craft-tactile';
        }
        return $mainCat === 'portfolio-gallery' ? 'brutal-kinetic' : 'atelier-rail';
    }

    protected function buildInitialTokens(StorefrontTheme $theme, string $skin, array $extracted): array
    {
        $isDark = $extracted['is_dark'] ?? ($theme->appearance === 'dark');
        $palette = $extracted['palette'] ?? [];

        // Pick dominant non-neutral accent color from extracted palette when available
        $accent = $isDark ? '#F5F4F0' : '#111111';
        foreach ($palette as $hex) {
            if ($this->hexSaturation($hex) > 0.25 && $this->hexLuma($hex) > 45 && $this->hexLuma($hex) < 225) {
                $accent = $hex;
                break;
            }
        }

        $bg = !empty($extracted['bg_hex']) ? $extracted['bg_hex'] : ($isDark ? '#0B0B0D' : '#F7F5F2');
        // Ensure bg and skin luminance harmony
        if ($isDark && $this->hexLuma($bg) > 130) $bg = '#0B0B0D';
        if (!$isDark && $this->hexLuma($bg) < 120) $bg = '#F7F5F2';

        $surface = $isDark ? '#141418' : '#FFFFFF';
        $ink = $isDark ? '#F5F4F0' : '#161412';
        $muted = $isDark ? '#9B9993' : '#65605A';
        $accentInk = $this->hexLuma($accent) > 145 ? '#111111' : '#FFFFFF';

        [$headingFont, $bodyFont] = $this->mapFonts($extracted['fonts'] ?? [], $skin);

        $skinDefaults = match ($skin) {
            'oval-editorial' => ['type_scale' => 'editorial', 'border_radius' => 24, 'button_shape' => 'pill', 'image_treatment' => 'editorial-tint'],
            'brutal-kinetic' => ['type_scale' => 'editorial', 'border_radius' => 4, 'button_shape' => 'sharp', 'image_treatment' => 'grayscale-hover'],
            'footwear-stage' => ['type_scale' => 'editorial', 'border_radius' => 16, 'button_shape' => 'pill', 'image_treatment' => 'natural'],
            'industrial-scroll' => ['type_scale' => 'editorial', 'border_radius' => 6, 'button_shape' => 'sharp', 'image_treatment' => 'natural'],
            'craft-tactile' => ['type_scale' => 'balanced', 'border_radius' => 20, 'button_shape' => 'pill', 'image_treatment' => 'rounded'],
            default => ['type_scale' => 'balanced', 'border_radius' => 10, 'button_shape' => 'soft', 'image_treatment' => 'natural'],
        };

        $caps = is_array($theme->capabilities) ? $theme->capabilities : [];

        return [
            'brand_name' => $theme->name,
            'logo_url' => '',
            'favicon_url' => '',
            'bg_color' => $bg,
            'surface_color' => $surface,
            'ink_color' => $ink,
            'muted_color' => $muted,
            'accent_color' => $accent,
            'accent_ink_color' => $accentInk,
            'appearance_mode' => 'theme-default',
            'heading_font' => $headingFont,
            'body_font' => $bodyFont,
            'type_scale' => $skinDefaults['type_scale'],
            'content_width' => '1280px',
            'section_spacing' => 'balanced',
            'border_radius' => $skinDefaults['border_radius'],
            'button_shape' => $skinDefaults['button_shape'],
            'shadow_style' => $isDark ? 'none' : 'subtle',
            'image_treatment' => $skinDefaults['image_treatment'],
            'animation_intensity' => in_array('gsap', $caps, true) || in_array('three', $caps, true) ? 'full' : 'subtle',
            'reduced_motion' => false,
            'disable_3d_mobile' => false,
        ];
    }

    protected function buildSectionsForTheme(StorefrontTheme $theme, string $skin, array $extracted, array $tokens): array
    {
        $schemas = $this->componentRegistry->sectionSchemas();
        $mainCat = $theme->main_category_slug ?: 'ecommerce-stores';
        $subCat = $theme->subcategory_slug ?: 'other-products';
        $caps = is_array($theme->capabilities) ? $theme->capabilities : [];
        $imgs = $extracted['images'] ?? [];
        $localArchiveHero = '/themes/archive/' . $theme->theme_id . '.jpg';
        if (!File::isFile(public_path(ltrim($localArchiveHero, '/')))) {
            $baseArch = '/themes/archive/' . preg_replace('/-\d+$/', '', $theme->theme_id) . '.jpg';
            $localArchiveHero = File::isFile(public_path(ltrim($baseArch, '/'))) ? $baseArch : '';
        }
        $heroImg = $localArchiveHero ?: ($imgs[0] ?? '');
        $storyImg = $imgs[0] ?? $localArchiveHero;

        $sectionTypes = match (true) {
            $skin === 'footwear-stage' => ['header_nav', 'hero_stage', 'colourway_configurator', 'marquee_ticker', 'product_catalogue', 'story_split', 'faq_accordion', 'lead_enquiry', 'site_footer'],
            in_array($subCat, ['perfumes-fragrances', 'skincare', 'cosmetics', 'haircare', 'personal-care'], true) => ['header_nav', 'hero_stage', 'fragrance_notes', 'product_catalogue', 'story_split', 'faq_accordion', 'lead_enquiry', 'site_footer'],
            $skin === 'atelier-rail' => ['header_nav', 'hero_stage', 'lookbook_rail', 'marquee_ticker', 'product_catalogue', 'story_split', 'lead_enquiry', 'site_footer'],
            $mainCat === 'portfolio-gallery' => ['header_nav', 'hero_stage', 'marquee_ticker', 'portfolio_gallery', 'services_matrix', 'story_split', 'lead_enquiry', 'site_footer'],
            $mainCat === 'business-corporate' => ['header_nav', 'hero_stage', 'stats_specs', 'services_matrix', 'team_testimonials', 'faq_accordion', 'lead_enquiry', 'site_footer'],
            default => ['header_nav', 'hero_stage', 'marquee_ticker', 'product_catalogue', 'stats_specs', 'story_split', 'faq_accordion', 'lead_enquiry', 'site_footer'],
        };

        $heroVariant = match ($skin) {
            'footwear-stage' => 'footwear-cutout',
            'oval-editorial' => 'oval-framed',
            'brutal-kinetic' => 'kinetic-stage',
            'industrial-scroll' => 'industrial-fullbleed',
            'craft-tactile' => 'packaging-hero',
            default => 'editorial-split',
        };

        $sections = [];
        foreach ($sectionTypes as $idx => $type) {
            $schema = $schemas[$type];
            $set = $schema['defaults'];
            $variant = $schema['variants'][0];

            if ($type === 'hero_stage') {
                $variant = $heroVariant;
                $set['eyebrow'] = strtoupper(str_replace('-', ' ', $subCat));
                $set['heading'] = $extracted['headline'] ?: $theme->name;
                $set['subheading'] = $extracted['subcopy'] ?: ($theme->tagline ?: $set['subheading']);
                $set['watermark'] = strtoupper(Str::before($theme->name, ' ') ?: 'STUDIO');
                $set['image_url'] = $heroImg;
                $set['cta_label'] = $extracted['cta'] ?: $set['cta_label'];
                $set['cta_url'] = $mainCat === 'portfolio-gallery' ? '#works' : ($mainCat === 'business-corporate' ? '#services' : '#collection');
                $set['enable_webgl'] = in_array('three', $caps, true);
            } elseif ($type === 'product_catalogue') {
                $set['eyebrow'] = strtoupper(str_replace('-', ' ', $subCat));
                $set['heading'] = $theme->name . ' — Collection';
                $set['card_ratio'] = $skin === 'oval-editorial' ? 'oval' : ($skin === 'atelier-rail' ? 'portrait' : 'square');
                $variant = $skin === 'oval-editorial' ? 'oval-cards' : ($skin === 'industrial-scroll' ? 'minimal-spec' : 'editorial-grid');
            } elseif ($type === 'portfolio_gallery') {
                $variant = $skin === 'brutal-kinetic' ? 'stacked-sheets' : 'editorial-grid';
                $set['heading'] = 'Selected Works & Visual Studies';
            } elseif ($type === 'story_split') {
                $set['heading'] = $extracted['title'] ?: ($theme->name . ' Architecture');
                $set['body'] = $extracted['description'] ?: ($theme->description ?: $set['body']);
                $set['image_url'] = $storyImg;
            } elseif ($type === 'lookbook_rail' && count($imgs) > 0) {
                foreach ($set['items'] as $k => &$item) {
                    if (!empty($imgs[$k])) $item['image_url'] = $imgs[$k];
                }
                unset($item);
            } elseif ($type === 'site_footer') {
                $set['tagline'] = $theme->tagline ?: $set['tagline'];
                $set['legal_note'] = '© ' . date('Y') . ' ' . $tokens['brand_name'] . '. Built with K71 Engine.';
            }

            $sections[] = [
                'id' => "{$type}_{$idx}",
                'type' => $type,
                'label' => $schema['label'],
                'enabled' => true,
                'locked' => !$schema['allow_delete'],
                'variant' => $variant,
                'style' => ['bg' => '', 'text' => '', 'align' => 'left', 'padding' => 'inherit'],
                'settings' => $set,
            ];
        }

        return $sections;
    }

    protected function mergeFlagshipSections(array $baseSections, array $overrides): array
    {
        foreach ($overrides as $type => $overSettings) {
            foreach ($baseSections as &$sec) {
                if ($sec['type'] === $type) {
                    $sec['settings'] = array_merge($sec['settings'], $overSettings['settings'] ?? []);
                    if (isset($overSettings['variant'])) {
                        $sec['variant'] = $overSettings['variant'];
                    }
                    if (isset($overSettings['label'])) {
                        $sec['label'] = $overSettings['label'];
                    }
                }
            }
            unset($sec);
        }
        return $baseSections;
    }

    protected function flagshipOverrides(): array
    {
        return [
            'k71-3d-jack-portfolio-hero' => [
                'layout_skin' => 'brutal-kinetic',
                'tokens' => [
                    'bg_color' => '#0C0C0C',
                    'surface_color' => '#141416',
                    'ink_color' => '#FFFFFF',
                    'muted_color' => '#A3A3A8',
                    'accent_color' => '#FF3D7F',
                    'accent_ink_color' => '#FFFFFF',
                    'heading_font' => 'Space Grotesk',
                    'body_font' => 'Inter',
                    'appearance_mode' => 'theme-default',
                    'border_radius' => 6,
                    'button_shape' => 'pill',
                ],
                'sections' => [
                    'hero_stage' => [
                        'variant' => 'kinetic-stage',
                        'settings' => [
                            'eyebrow' => 'DIGITAL ARCHITECT & 3D CREATOR',
                            'heading' => 'Kinetic 3D Worlds & Interactive Art Direction',
                            'subheading' => 'Crafting spatial WebGL brand experiences, tactile interfaces, and high-impact editorial systems.',
                            'watermark' => 'CREATOR',
                            'enable_webgl' => true,
                            'cta_label' => 'Explore Selected Works',
                            'cta_url' => '#works',
                            'secondary_cta_label' => 'Book Studio Call',
                            'secondary_cta_url' => '#enquire',
                        ],
                    ],
                    'marquee_ticker' => [
                        'settings' => [
                            'items_text' => 'THREE.JS WORLDS, CREATIVE DIRECTION, SPATIAL WEBGL, BRAND SYSTEMS, MOTION ARCHITECTURE',
                        ],
                    ],
                    'portfolio_gallery' => [
                        'variant' => 'stacked-sheets',
                        'settings' => [
                            'eyebrow' => 'CURATED PROJECTS',
                            'heading' => 'Featured Case Studies & 3D Scenes',
                        ],
                    ],
                    'services_matrix' => [
                        'variant' => 'numbered-sheet',
                        'settings' => [
                            'eyebrow' => 'DISCIPLINES',
                            'heading' => 'Studio Scope & Capabilities',
                            'items' => [
                                ['title' => '01 / 3D Product Visuals & Shaders', 'subtitle' => 'Interactive WebGL models, lighting rigs, and real-time product stages.'],
                                ['title' => '02 / Brand Systems & Motion Identity', 'subtitle' => 'Kinetic typography, launch campaigns, and responsive design languages.'],
                                ['title' => '03 / Fullstack Creative Websites', 'subtitle' => 'Fast performance-engineered digital flagships built to convert.'],
                            ],
                        ],
                    ],
                ],
            ],

            'k71-sneaker-colourway-selector' => [
                'layout_skin' => 'footwear-stage',
                'tokens' => [
                    'bg_color' => '#EC8961',
                    'surface_color' => '#FFF7F2',
                    'ink_color' => '#2A1A14',
                    'muted_color' => '#5A3426',
                    'accent_color' => '#3A1D0E',
                    'accent_ink_color' => '#FFF7F2',
                    'heading_font' => 'Space Grotesk',
                    'body_font' => 'Inter',
                    'appearance_mode' => 'theme-default',
                    'border_radius' => 18,
                    'button_shape' => 'pill',
                ],
                'sections' => [
                    'hero_stage' => [
                        'variant' => 'footwear-cutout',
                        'settings' => [
                            'eyebrow' => 'EDITION 06 • PERFORMANCE KNIT',
                            'heading' => 'Aero Drift',
                            'subheading' => 'Featherlight knit upper on a sculpted foam sole. Built for long runs and everyday city miles.',
                            'watermark' => 'AERO DRIFT',
                            'cta_label' => 'Configure Colourway',
                            'cta_url' => '#colourways',
                            'secondary_cta_label' => 'Browse Full Drop',
                            'secondary_cta_url' => '#collection',
                        ],
                    ],
                    'colourway_configurator' => [
                        'settings' => [
                            'heading' => 'Interactive Colourway Lab',
                            'category_badge' => 'SNEAKERS • RUNNING EDITION',
                            'free_shipping_threshold' => 2999,
                            'colourways' => [
                                ['name' => 'Ember', 'hex' => '#EC8961', 'bg_to' => '#FBCDAA', 'tag' => 'Aero Drift', 'price' => '4999', 'image_url' => '/themes/archive/k71-sneaker-colourway-selector.jpg'],
                                ['name' => 'Volt', 'hex' => '#C8F04A', 'bg_to' => '#2B2D2A', 'tag' => 'Volt Surge', 'price' => '5299', 'image_url' => '/themes/archive/k71-sneaker-colourway-selector.jpg'],
                                ['name' => 'Glacier', 'hex' => '#9AA8BD', 'bg_to' => '#E2E8F1', 'tag' => 'Polar Glide', 'price' => '4999', 'image_url' => '/themes/archive/k71-sneaker-colourway-selector.jpg'],
                                ['name' => 'Navy', 'hex' => '#22305E', 'bg_to' => '#3E5191', 'tag' => 'Dusk Racer', 'price' => '5499', 'image_url' => '/themes/archive/k71-sneaker-colourway-selector.jpg'],
                            ],
                        ],
                    ],
                    'product_catalogue' => [
                        'variant' => 'editorial-grid',
                        'settings' => [
                            'eyebrow' => 'FOOTWEAR DROPS',
                            'heading' => 'Available Silhouettes & Sizes',
                            'columns' => '3',
                            'card_ratio' => 'square',
                        ],
                    ],
                ],
            ],

            'k71-oval-fragrance-store' => [
                'layout_skin' => 'oval-editorial',
                'tokens' => [
                    'bg_color' => '#F7F2EF',
                    'surface_color' => '#EFE5DE',
                    'ink_color' => '#241B15',
                    'muted_color' => '#6C533D',
                    'accent_color' => '#6C533D',
                    'accent_ink_color' => '#F7F2EF',
                    'heading_font' => 'Cinzel',
                    'body_font' => 'Inter',
                    'appearance_mode' => 'theme-default',
                    'border_radius' => 28,
                    'button_shape' => 'pill',
                ],
                'sections' => [
                    'hero_stage' => [
                        'variant' => 'oval-framed',
                        'settings' => [
                            'eyebrow' => 'ORVEL FRAGRANCE LIBRARY',
                            'heading' => 'Quiet Botanical Perfumery',
                            'subheading' => 'A quiet fragrance house where every bottle opens to reveal its pure botanical extracts and longevity.',
                            'watermark' => 'EXTRAIT',
                            'cta_label' => 'Explore Scent Notes',
                            'cta_url' => '#fragrance-notes',
                            'secondary_cta_label' => 'Shop Collection',
                            'secondary_cta_url' => '#collection',
                        ],
                    ],
                    'product_catalogue' => [
                        'variant' => 'oval-cards',
                        'settings' => [
                            'eyebrow' => 'CURATED FORMULATIONS',
                            'heading' => 'Perfumes, Elixirs & Oils',
                            'columns' => '3',
                            'card_ratio' => 'oval',
                        ],
                    ],
                ],
            ],

            'k71-freight-services-hero' => [
                'layout_skin' => 'industrial-scroll',
                'tokens' => [
                    'bg_color' => '#090D16',
                    'surface_color' => '#121826',
                    'ink_color' => '#F8FAFC',
                    'muted_color' => '#94A3B8',
                    'accent_color' => '#F59E0B',
                    'accent_ink_color' => '#090D16',
                    'heading_font' => 'Syne',
                    'body_font' => 'Inter',
                    'appearance_mode' => 'theme-default',
                    'border_radius' => 4,
                    'button_shape' => 'sharp',
                ],
                'sections' => [
                    'hero_stage' => [
                        'variant' => 'industrial-fullbleed',
                        'settings' => [
                            'eyebrow' => 'GLOBAL FREIGHT & HEAVY LOGISTICS',
                            'heading' => 'Built to Move Across Borders',
                            'subheading' => 'Precision multimodal cargo handling, cold-chain fleet dispatch, and custom bonded warehousing.',
                            'watermark' => 'CARGO',
                            'cta_label' => 'Request Freight Quote',
                            'cta_url' => '#enquire',
                            'secondary_cta_label' => 'Fleet Capabilities',
                            'secondary_cta_url' => '#services',
                        ],
                    ],
                    'stats_specs' => [
                        'settings' => [
                            'items' => [
                                ['title' => '99.4%', 'subtitle' => 'On-Time Corridor SLA'],
                                ['title' => '140+', 'subtitle' => 'Active Transport Routes'],
                                ['title' => '24H', 'subtitle' => 'Customs Clearance Desk'],
                                ['title' => 'GPS', 'subtitle' => 'Live Telemetry Tracking'],
                            ],
                        ],
                    ],
                    'services_matrix' => [
                        'variant' => 'card-grid',
                        'settings' => [
                            'eyebrow' => 'OPERATIONS',
                            'heading' => 'Logistics & Commercial Fleet Services',
                            'items' => [
                                ['title' => '01 / Air & Ocean Linehaul', 'subtitle' => 'Priority container allocation and port-to-door bonded transit.'],
                                ['title' => '02 / Express Road Corridors', 'subtitle' => 'Dedicated GPS-monitored Heavy Fleet across national corridors.'],
                                ['title' => '03 / Automated Fulfillment Hubs', 'subtitle' => 'Climate-controlled storage, pallet staging, and same-day dispatch.'],
                            ],
                        ],
                    ],
                ],
            ],

            'k71-streetwear-drop-landing' => [
                'layout_skin' => 'atelier-rail',
                'tokens' => [
                    'bg_color' => '#101012',
                    'surface_color' => '#1A1A1F',
                    'ink_color' => '#F4F4F5',
                    'muted_color' => '#9CA3AF',
                    'accent_color' => '#E5FF00',
                    'accent_ink_color' => '#101012',
                    'heading_font' => 'Space Grotesk',
                    'body_font' => 'Inter',
                    'appearance_mode' => 'theme-default',
                    'border_radius' => 6,
                    'button_shape' => 'sharp',
                ],
                'sections' => [
                    'hero_stage' => [
                        'variant' => 'editorial-split',
                        'settings' => [
                            'eyebrow' => 'CAPSULE DROP 04',
                            'heading' => 'Heavyweight Utility & Street Drop',
                            'subheading' => 'Engineered boxy cuts, washed heavyweight fleece, and technical hardware in limited numbered runs.',
                            'watermark' => 'DROP 04',
                            'cta_label' => 'Shop the Drop',
                            'cta_url' => '#collection',
                        ],
                    ],
                ],
            ],

            'k71-superbike-showroom' => [
                'layout_skin' => 'industrial-scroll',
                'tokens' => [
                    'bg_color' => '#0B0B0D',
                    'surface_color' => '#16161B',
                    'ink_color' => '#FFFFFF',
                    'muted_color' => '#9CA3AF',
                    'accent_color' => '#E11D48',
                    'accent_ink_color' => '#FFFFFF',
                    'heading_font' => 'Syne',
                    'body_font' => 'Inter',
                    'appearance_mode' => 'theme-default',
                    'border_radius' => 8,
                    'button_shape' => 'sharp',
                ],
            ],
        ];
    }

    protected function mapFonts(array $extractedFonts, string $skin): array
    {
        $allowedH = ThemeMarketplaceRegistry::ALLOWED_HEADING_FONTS;
        $allowedB = ThemeMarketplaceRegistry::ALLOWED_BODY_FONTS;

        $h = match ($skin) {
            'oval-editorial' => 'Cinzel',
            'industrial-scroll' => 'Syne',
            'brutal-kinetic' => 'Space Grotesk',
            'craft-tactile' => 'Plus Jakarta Sans',
            default => 'Space Grotesk',
        };
        $b = 'Inter';

        foreach ($extractedFonts as $ef) {
            foreach ($allowedH as $ah) {
                if (stripos($ef, $ah) !== false) {
                    $h = $ah;
                    break 2;
                }
            }
        }
        foreach ($extractedFonts as $ef) {
            foreach ($allowedB as $ab) {
                if (stripos($ef, $ab) !== false) {
                    $b = $ab;
                    break 2;
                }
            }
        }

        return [$h, $b];
    }

    protected function slugFromFilename(string $filename): string
    {
        $base = pathinfo($filename, PATHINFO_FILENAME);
        $slug = str_starts_with($base, 'k71-') ? $base : ('k71-' . Str::slug(str_replace(['(', ')'], ['-', ''], $base)));
        return mb_substr(preg_replace('/-+/', '-', trim($slug, '-')), 0, 76);
    }

    protected function hexLuma(string $hex): float
    {
        $h = ltrim($hex, '#');
        if (strlen($h) === 3) $h = $h[0].$h[0].$h[1].$h[1].$h[2].$h[2];
        if (strlen($h) !== 6) return 240.0;
        return 0.299 * hexdec(substr($h, 0, 2)) + 0.587 * hexdec(substr($h, 2, 2)) + 0.114 * hexdec(substr($h, 4, 2));
    }

    protected function hexSaturation(string $hex): float
    {
        $h = ltrim($hex, '#');
        if (strlen($h) !== 6) return 0.0;
        $r = hexdec(substr($h, 0, 2)) / 255;
        $g = hexdec(substr($h, 2, 2)) / 255;
        $b = hexdec(substr($h, 4, 2)) / 255;
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        return $max > 0 ? ($max - $min) / $max : 0.0;
    }
}
