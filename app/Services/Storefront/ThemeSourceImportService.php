<?php

namespace App\Services\Storefront;

use App\Models\StorefrontTheme;
use App\Models\ThemeSourceImport;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use ZipArchive;

class ThemeSourceImportService
{
    public const STORAGE_ROOT = 'k71_theme_sources';

    /**
     * Explicit source-to-category mapping for every design in K71 web themes.zip.
     * [main_category_slug, subcategory_slug, industry, visual_style, tagline]
     */
    public const SOURCE_MAPPING = [
        '3d-jack-portfolio-hero.html' => ['portfolio-gallery', '3d-experiences', 'Creative', 'Interactive 3D', 'Expressive 3D creator portfolio hero with spatial character centerpiece.'],
        'alpine-tower-ride.html' => ['business-corporate', 'real-estate', 'Real Estate', 'Scroll Story', 'Vertical architectural residence showcase with alpine tower scroll ride.'],
        'axon.html' => ['business-corporate', 'saas-technology', 'Technology', 'Futuristic 3D', 'Next-gen hardware and AI studio hero with procedural 3D visual core.'],
        'bakery-tour.html' => ['business-corporate', 'restaurants-cafes', 'Hospitality', 'Interactive Tour', 'Immersive showroom walkthrough with GSAP scroll-scrubbed spatial storytelling.'],
        'bike-lineup-configurator.html' => ['ecommerce-stores', 'sports-equipment', 'Mobility', 'Configurator', 'Interactive folding bike lineup configurator with live spec & colourway switching.'],
        'bird-migration.html' => ['portfolio-gallery', 'digital-art', 'Editorial', 'WebGL Art', 'Three.js and GSAP ambient data-art migration experience.'],
        'book-library.html' => ['ecommerce-stores', 'books', 'Publishing', 'Editorial Shelf', 'Tactile interactive book shelf and reader library with GSAP shelf choreography.'],
        'boutique-rail.html' => ['ecommerce-stores', 'luxury-clothing', 'Fashion', 'Interactive Rail', 'Boutique garment rail browsing experience with refined editorial spacing.'],
        'clothes-rail.html' => ['ecommerce-stores', 'kids-clothing', 'Kids Fashion', 'Playful Rail', 'Warm children’s wardrobe rail storefront crafted for effortless browsing.'],
        'clothing-rail.html' => ['ecommerce-stores', 'streetwear', 'Fashion', 'Minimal Rail', 'Minimal independent apparel rail storefront with rapid piece inspection.'],
        'coastal-cards.html' => ['business-corporate', 'hospitality', 'Travel', 'Card Deck', 'Coastal tide narrative with layered motion cards and ambient video backdrop.'],
        'coffee-spiral-scroll.html' => ['ecommerce-stores', 'coffee-beverages', 'Food & Drink', '3D Spiral', 'Three.js and GSAP spiral coffee roast storefront built for sensory storytelling.'],
        'cold-brew-can-slider.html' => ['ecommerce-stores', 'coffee-beverages', 'Beverages', 'Can Slider', 'Interactive cold-brew flavour slider with crisp video staging.'],
        'cookie-tin.html' => ['ecommerce-stores', 'bakery', 'Food & Drink', '3D Packaging', 'Playful 3D tin and cafe storefront powered by Three.js and GSAP scroll reveals.'],
        'crt-dive.html' => ['portfolio-gallery', 'experimental-websites', 'Digital Culture', 'Retro 3D CRT', 'CRT phosphor tunnel dive combining Three.js, GSAP, and archival video culture.'],
        'custom-spaces.html' => ['business-corporate', 'architecture-interior-design', 'Architecture', 'Minimal Studio', 'Clean bespoke architecture studio landing with spatial minimalism.'],
        'dress-rail.html' => ['ecommerce-stores', 'womens-fashion', 'Fashion', 'Editorial Rail', 'Modern occasionwear dress rail storefront with fluid piece transitions.'],
        'energy-fibres.html' => ['business-corporate', 'manufacturing', 'Energy Tech', 'Data Visual', 'Next-generation energy network showcase with interactive fibre canvas visual.'],
        'experiments-gallery.html' => ['portfolio-gallery', 'experimental-websites', 'Creative Lab', '3D Gallery', 'Interactive WebGL experiments archive built for creative technologists.'],
        'fernhollow.html' => ['ecommerce-stores', 'plants-gardening', 'Botanical', '3D Garden', 'Rich botanical 3D greenhouse experience with layered GSAP storytelling.'],
        'forge-gate.html' => ['business-corporate', 'manufacturing', 'Industrial', 'Dark Canvas', 'Dramatic foundry and industrial craft gateway with ember particle canvas.'],
        'freight-services-hero.html' => ['business-corporate', 'logistics-freight', 'Logistics', 'Corporate Video', 'Enterprise freight and supply-chain flagship with full-bleed motion video hero.'],
        'honey-jar.html' => ['ecommerce-stores', 'health-foods', 'Artisan Food', 'Editorial Video', 'Raw artisan honey storefront paired with warm amber storytelling video.'],
        'jacket-try-on.html' => ['ecommerce-stores', 'mens-fashion', 'Outerwear', 'Try-On Stage', 'Interactive outerwear try-on storefront with crisp studio garment staging.'],
        'kaya-jars.html' => ['ecommerce-stores', 'packaged-food', 'Food & Drink', '3D Jar Stage', 'Three.js interactive jar showcase for gourmet spreads and packaged goods.'],
        'kids-store.html' => ['ecommerce-stores', 'kids-clothing', 'Kids Fashion', 'Playful Minimal', 'Soft, tactile kids clothing and essentials boutique with gentle motion.'],
        'knitwear.html' => ['ecommerce-stores', 'knitwear', 'Fashion', 'Textured Canvas', 'Tactile knitwear storefront with ambient weave canvas aesthetics.'],
        'laptop-portfolio (1).html' => ['portfolio-gallery', 'creative-designer-portfolio', 'Art Direction', '3D Device Reel', 'Art direction portfolio framed inside an animated GSAP laptop showcase.'],
        'laptop-portfolio.html' => ['portfolio-gallery', 'motion-design', 'Motion Design', '3D Device Reel', 'Motion design portfolio presenting video reels inside an interactive laptop frame.'],
        'living-portrait-hero.html' => ['portfolio-gallery', 'personal-portfolio', 'Creative', 'Interactive Portrait', 'Personal 3D creator hero with reactive canvas living portrait.'],
        'lookbook.html' => ['ecommerce-stores', 'fashion-lookbooks', 'Fashion', 'Editorial Lookbook', 'Full-bleed GSAP editorial lookbook built for seasonal apparel campaigns.'],
        'mint-tin.html' => ['ecommerce-stores', 'snacks', 'CPG', 'GSAP Packaging', 'Compact confectionery storefront with tactile tin reveal choreography.'],
        'mitten-shop.html' => ['ecommerce-stores', 'fashion-accessories', 'Accessories', 'Configurator', 'Interactive colourway trio builder for cold-weather mittens and accessories.'],
        'nature-portfolio.html' => ['portfolio-gallery', 'photography', 'Photography', 'Cinema Video', 'Atmospheric wildlife and landscape photography portfolio with video backdrop.'],
        'outfit-carousel (1).html' => ['ecommerce-stores', 'eyewear', 'Eyewear', 'Carousel Try-On', 'Interactive eyewear frame carousel designed for quick optical comparison.'],
        'outfit-carousel (2).html' => ['ecommerce-stores', 'plants-gardening', 'Home & Garden', 'Carousel Builder', 'Planter and foliage pairing carousel storefront for modern interiors.'],
        'outfit-carousel (3).html' => ['ecommerce-stores', 'perfumes-fragrances', 'Fragrance', 'Carousel Discovery', 'Olfactory note discovery carousel for niche perfumery houses.'],
        'outfit-carousel.html' => ['ecommerce-stores', 'fashion-lookbooks', 'Fashion', 'Carousel Try-On', 'Interactive runway outfit carousel allowing shoppers to mix full looks.'],
        'oval-fragrance-store.html' => ['ecommerce-stores', 'perfumes-fragrances', 'Beauty', 'Editorial Minimal', 'Sculptural fragrance library storefront with serene luxury composition.'],
        'pendant-lamp.html' => ['ecommerce-stores', 'lighting', 'Interior Lighting', 'Studio Minimal', 'Architectural pendant lamp product showcase with warm ambient lighting feel.'],
        'plush-shelf.html' => ['ecommerce-stores', 'toys-collectibles', 'Collectibles', 'Shelf Gallery', 'Tactile collectible plush shelf storefront crafted for playful drops.'],
        'poke-builder.html' => ['ecommerce-stores', 'packaged-food', 'Food & Drink', 'Interactive Builder', 'Live bowl builder with GSAP layer animations and canvas ingredient staging.'],
        'print-gallery (1).html' => ['portfolio-gallery', 'art-gallery', 'Fine Art', '3D Gallery Room', 'Three.js silk print room inviting visitors to explore curated framed artworks.'],
        'print-gallery (2).html' => ['portfolio-gallery', 'illustration', 'Illustration', '3D Gallery Room', 'Three.js exhibition hall tailored for illustrated posters and limited prints.'],
        'print-gallery.html' => ['portfolio-gallery', 'art-gallery', 'Art Exhibition', '3D Gallery Room', 'Three.js lantern-lit gallery hall for atmospheric print collections.'],
        'print-ring.html' => ['portfolio-gallery', 'photography', 'Night Photography', 'Orbital Ring', 'Night portrait photography gallery arranged in a responsive orbital canvas ring.'],
        'protein-bars.html' => ['ecommerce-stores', 'health-foods', 'Nutrition', '3D Product Launch', 'Plant protein flagship powered by Three.js bar geometry and motion video.'],
        'protein-snap-shop.html' => ['ecommerce-stores', 'snacks', 'Nutrition', 'Bold Pop', 'High-contrast snap-action protein snack storefront designed for impulse conversions.'],
        'rain-gear.html' => ['ecommerce-stores', 'casual-wear', 'Technical Apparel', 'Atmospheric Canvas', 'Weatherproof field gear storefront featuring atmospheric rain canvas visuals.'],
        'record-wall.html' => ['ecommerce-stores', 'music-vinyl', 'Music', 'Interactive Wall', 'Browsable vinyl record sleeve wall built for audiophiles and independent labels.'],
        'reelmark-v2.html' => ['business-corporate', 'saas-technology', 'SaaS Video', 'GSAP Motion', 'Short-form video SaaS landing page with GSAP reels showcase.'],
        'renaissance-film.html' => ['portfolio-gallery', 'film-video', 'Cinema', 'Editorial Film', 'Classical cinema showcase blending full-bleed film loops and canvas texture.'],
        'runway-look.html' => ['ecommerce-stores', 'luxury-clothing', 'Luxury Fashion', 'Shop the Look', 'Nocturnal editorial lookbook storefront with direct shop-the-look pieces.'],
        'sky-tear.html' => ['business-corporate', 'saas-technology', 'B2B SaaS', 'GSAP Hero Tear', 'Interactive CRM launch page featuring a signature sky-tear scroll reveal.'],
        'smoothie-slider.html' => ['ecommerce-stores', 'coffee-beverages', 'Beverages', 'GSAP Slider', 'Vibrant real-fruit smoothie flavour slider with fluid GSAP transitions.'],
        'sneaker-colourway-selector.html' => ['ecommerce-stores', 'sneakers', 'Footwear', 'Colourway Selector', 'Precision sneaker storefront featuring live colourway switching and studio framing.'],
        'streetwear-drop-landing.html' => ['ecommerce-stores', 'streetwear', 'Streetwear', 'Drop Flagship', 'Urban skate streetwear drop landing crafted for high-energy limited releases.'],
        'style-studio.html' => ['ecommerce-stores', 'customised-gifts', 'Personalisation', 'Character Studio', 'Interactive character and style builder ideal for customised merchandise.'],
        'superbike-showroom.html' => ['business-corporate', 'company-websites', 'Automotive', 'Dark Showroom', 'High-contrast superbike showroom flagship with dynamic canvas reflections.'],
        'toy-crowd.html' => ['ecommerce-stores', 'toys-collectibles', 'Vinyl Toys', 'Drop Showcase', 'Street vinyl figure showcase displaying an interactive crowd of collectibles.'],
        'travel-booking.html' => ['business-corporate', 'hospitality', 'Travel', 'GSAP Guide', 'Editorial destination booking experience with rich GSAP card choreography.'],
        'vante-ribbon-hero.html' => ['portfolio-gallery', 'product-showcase', 'Craft & Design', '3D Ribbon', 'Minimal Three.js flowing ribbon craft hero for flagship launches.'],
        'vasari-vhs-hero (1).html' => ['ecommerce-stores', 'snacks', 'Confectionery', 'Retro GSAP', 'Playful gummy candy drop storefront styled with retro tactile GSAP motion.'],
        'vasari-vhs-hero.html' => ['portfolio-gallery', 'film-video', 'Film Director', 'VHS GSAP Archive', 'Director filmography portfolio styled around interactive VHS tape sleeves.'],
        'vell-lookbook.html' => ['ecommerce-stores', 'womens-fashion', 'Fashion', 'Minimal Lookbook', 'Quiet modern apparel lookbook designed for boutique fashion houses.'],
        'velorah-hero.html' => ['business-corporate', 'landing-pages', 'Luxury Brand', 'Cinema Hero', 'Focused full-bleed motion video hero template for premium launches.'],
        'vhs-archive.html' => ['portfolio-gallery', 'film-video', 'Film Archive', 'VHS GSAP Archive', 'Curated VHS cinema archive experience with scroll-linked tape inspection.'],
        'virtual-fitting (1).html' => ['ecommerce-stores', 'luxury-clothing', 'Fashion Tech', 'Fitting Canvas', 'Refined digital fitting room storefront with canvas garment preview.'],
        'virtual-fitting.html' => ['ecommerce-stores', 'casual-wear', 'Fashion Tech', 'Spatial Try-On', 'Spatial try-on e-commerce interface designed for interactive apparel pairing.'],
        'workwear-store.html' => ['ecommerce-stores', 'workwear', 'Menswear', 'Utilitarian Grid', 'Structured men’s workwear storefront with grounded utilitarian typography.'],
    ];

    public function __construct(
        protected ThemeEditorSchemaService $schemaService,
        protected ThemeTaxonomySeederService $taxonomySeeder
    ) {}

    /**
     * Import all HTML files from a local directory (idempotent, deduplicates exact SHA-256).
     */
    public function importFromDirectory(string $directory, ?User $admin = null, ?int $limit = null): array
    {
        $this->taxonomySeeder->seed();

        $files = glob(rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . '*.html') ?: [];
        sort($files, SORT_NATURAL | SORT_FLAG_CASE);
        if ($limit !== null && $limit > 0) {
            $files = array_slice($files, 0, $limit);
        }

        $stats = ['total' => count($files), 'converted' => 0, 'duplicates' => 0, 'errors' => 0, 'items' => []];
        $seenHashes = [];

        // Load already-imported hashes so re-running stays accurate
        foreach (ThemeSourceImport::where('status', 'converted')->get(['source_filename', 'sha256']) as $row) {
            $seenHashes[$row->sha256] = $row->source_filename;
        }

        $sortBase = 100;
        foreach ($files as $idx => $path) {
            try {
                $res = $this->importSingleHtmlFile(basename($path), (string) file_get_contents($path), $seenHashes, $admin, $sortBase + $idx);
                if ($res['status'] === 'duplicate') {
                    $stats['duplicates']++;
                } else {
                    $stats['converted']++;
                }
                $stats['items'][] = $res;
            } catch (\Throwable $e) {
                $stats['errors']++;
                $stats['items'][] = ['file' => basename($path), 'status' => 'error', 'message' => $e->getMessage()];
            }
        }

        return $stats;
    }

    /**
     * Securely import HTML theme(s) from an admin-uploaded ZIP file.
     */
    public function importFromZip(string $zipPath, ?User $admin = null): array
    {
        $this->taxonomySeeder->seed();

        if (!class_exists(ZipArchive::class)) {
            throw new \RuntimeException('PHP ZipArchive extension is required to import ZIP archives.');
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new \RuntimeException('Unable to open ZIP archive.');
        }

        $maxUncompressedBytes = 120 * 1024 * 1024; // 120 MB safety cap
        $maxSingleFileBytes = 20 * 1024 * 1024;    // 20 MB per HTML file
        $totalRead = 0;
        $stats = ['total' => 0, 'converted' => 0, 'duplicates' => 0, 'blocked' => 0, 'errors' => 0, 'items' => []];
        $seenHashes = [];

        foreach (ThemeSourceImport::where('status', 'converted')->get(['source_filename', 'sha256']) as $row) {
            $seenHashes[$row->sha256] = $row->source_filename;
        }

        $sortBase = (int) StorefrontTheme::max('sort_order') + 1;

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (!$stat) continue;
                $entryName = str_replace('\\', '/', (string) $stat['name']);

                // Block directory entries, macOS metadata, hidden files, and path traversal
                if (str_ends_with($entryName, '/') || str_contains($entryName, "\0") || str_contains($entryName, '..') || str_starts_with($entryName, '/') || str_contains($entryName, '__MACOSX/')) {
                    continue;
                }

                $ext = strtolower(pathinfo($entryName, PATHINFO_EXTENSION));
                $baseName = basename($entryName);
                if (str_starts_with($baseName, '.')) {
                    continue;
                }

                // Reject dangerous executable files
                if (in_array($ext, ['php', 'phtml', 'phar', 'exe', 'sh', 'bat', 'cmd', 'env', 'htaccess', 'sql'], true)) {
                    $stats['blocked']++;
                    $stats['items'][] = ['file' => $baseName, 'status' => 'blocked', 'message' => "Blocked unsafe file type .{$ext}"];
                    continue;
                }

                if ($ext !== 'html' && $ext !== 'htm') {
                    continue;
                }

                $stats['total']++;
                $size = (int) ($stat['size'] ?? 0);
                if ($size > $maxSingleFileBytes || ($totalRead + $size) > $maxUncompressedBytes) {
                    $stats['blocked']++;
                    $stats['items'][] = ['file' => $baseName, 'status' => 'blocked', 'message' => 'Exceeded maximum allowed size limit.'];
                    continue;
                }

                $raw = $zip->getFromIndex($i);
                if ($raw === false) {
                    $stats['errors']++;
                    continue;
                }
                $totalRead += strlen($raw);

                $res = $this->importSingleHtmlFile($baseName, $raw, $seenHashes, $admin, $sortBase + $i, true);
                if ($res['status'] === 'duplicate') {
                    $stats['duplicates']++;
                } else {
                    $stats['converted']++;
                }
                $stats['items'][] = $res;
            }
        } finally {
            $zip->close();
        }

        return $stats;
    }

    protected function importSingleHtmlFile(string $filename, string $raw, array &$seenHashes, ?User $admin, int $sortOrder, bool $requireReview = false): array
    {
        $safeFilename = basename(str_replace(['\\', "\0"], ['/', ''], $filename));
        $sha256 = hash('sha256', $raw);
        $byteSize = strlen($raw);
        $analysis = $this->analyzeHtml($raw);

        // Exact duplicate check (unless this exact filename was already the canonical one!)
        if (isset($seenHashes[$sha256]) && $seenHashes[$sha256] !== $safeFilename) {
            ThemeSourceImport::updateOrCreate(
                ['source_filename' => $safeFilename],
                [
                    'theme_id' => null,
                    'sha256' => $sha256,
                    'byte_size' => $byteSize,
                    'page_title' => $analysis['title'],
                    'status' => 'duplicate',
                    'duplicate_of_filename' => $seenHashes[$sha256],
                    'has_threejs' => $analysis['three'],
                    'has_gsap' => $analysis['gsap'],
                    'has_canvas' => $analysis['canvas'],
                    'has_video' => $analysis['video'],
                    'svg_count' => $analysis['svgs'],
                    'base64_asset_count' => $analysis['b64_assets'],
                    'has_dark_light_toggle' => $analysis['dark_light'],
                    'external_domains' => $analysis['domains'],
                    'relative_asset_refs' => $analysis['rel_refs'],
                    'fonts_detected' => $analysis['fonts'],
                    'notes' => 'Exact byte-for-byte duplicate (matching SHA-256) of ' . $seenHashes[$sha256],
                    'imported_by' => $admin?->id,
                ]
            );

            return ['file' => $safeFilename, 'status' => 'duplicate', 'duplicate_of' => $seenHashes[$sha256]];
        }

        $seenHashes[$sha256] = $safeFilename;

        $themeId = $this->buildThemeSlug($safeFilename);
        $meta = self::SOURCE_MAPPING[$safeFilename] ?? $this->guessMapping($safeFilename, $analysis);
        [$mainCat, $subCat, $industry, $visualStyle, $tagline] = $meta;

        // Preserve original HTML untouched inside isolated storage directory
        $destDir = storage_path('app/' . self::STORAGE_ROOT . '/' . $themeId);
        if (!File::isDirectory($destDir)) {
            File::makeDirectory($destDir, 0755, true);
        }
        File::put($destDir . '/index.html', $raw);

        $capabilities = [];
        if ($analysis['three']) $capabilities[] = 'three';
        if ($analysis['gsap']) $capabilities[] = 'gsap';
        if ($analysis['canvas']) $capabilities[] = 'canvas';
        if ($analysis['video']) $capabilities[] = 'video';
        if ($analysis['svgs'] > 0) $capabilities[] = 'svg';
        if ($analysis['dark_light']) $capabilities[] = 'dark_light';
        if (str_contains(strtolower($safeFilename . ' ' . $visualStyle), 'configurator') || str_contains(strtolower($safeFilename), 'selector') || str_contains(strtolower($safeFilename), 'builder') || str_contains(strtolower($safeFilename), 'carousel') || str_contains(strtolower($safeFilename), 'fitting')) {
            $capabilities[] = 'configurator';
        }
        if (!empty($analysis['rel_refs'])) {
            $capabilities[] = 'missing_assets';
        }

        $designAttrs = array_values(array_unique(array_filter([
            $visualStyle,
            $analysis['three'] ? 'Three.js 3D' : null,
            $analysis['gsap'] ? 'GSAP Motion' : null,
            $analysis['canvas'] ? 'Interactive Canvas' : null,
            $analysis['video'] ? 'Motion Video' : null,
            $analysis['dark_light'] ? 'Light / Dark' : null,
            in_array('configurator', $capabilities, true) ? 'Interactive Controls' : null,
        ])));

        $appearance = $analysis['dark_light'] ? 'both' : $this->detectAppearance($analysis['bg_hex']);
        $displayName = $this->buildDisplayName($safeFilename, $analysis['title']);
        $editorSchema = $this->schemaService->buildSchemaForTheme($mainCat, $subCat, $capabilities);

        $legacyCategoryMap = [
            'sneakers' => 'footwear',
            'mens-shoes' => 'footwear',
            'womens-shoes' => 'footwear',
            'perfumes-fragrances' => 'beauty',
            'skincare' => 'beauty',
            'bakery' => 'food',
            'coffee-beverages' => 'food',
            'packaged-food' => 'food',
            'snacks' => 'food',
            'health-foods' => 'food',
            'lighting' => 'furniture',
            'plants-gardening' => 'furniture',
            'customised-gifts' => 'gifts',
            'toys-collectibles' => 'gifts',
        ];
        $compatCategory = $legacyCategoryMap[$subCat] ?? ($mainCat === 'ecommerce-stores' ? 'clothing' : $mainCat);

        $dependenciesReport = [
            'external_domains' => $analysis['domains'],
            'fonts_detected' => $analysis['fonts'],
            'relative_asset_refs' => $analysis['rel_refs'],
            'has_missing_local_assets' => !empty($analysis['rel_refs']),
            'base64_asset_count' => $analysis['b64_assets'],
            'byte_size' => $byteSize,
        ];

        $existingTheme = StorefrontTheme::where('theme_id', $themeId)->first();
        $attrs = [
            'slug' => $themeId,
            'name' => $existingTheme?->name ?: $displayName,
            'category' => $compatCategory,
            'main_category_slug' => $mainCat,
            'subcategory_slug' => $subCat,
            'niche_tag' => $visualStyle,
            'compatible_categories' => array_values(array_unique([$compatCategory, $mainCat, $subCat, 'general'])),
            'design_attributes' => $designAttrs,
            'capabilities' => $capabilities,
            'tagline' => mb_substr($tagline, 0, 220),
            'description' => $tagline . (!empty($analysis['rel_refs']) ? ' Note: contains relative local asset references flagged in compatibility diagnostics.' : ''),
            'version' => $existingTheme?->version ?: '1.0.0',
            'is_legacy' => false,
            'source_type' => 'html_source',
            'source_filename' => $safeFilename,
            'source_sha256' => $sha256,
            'appearance' => $appearance,
            'visual_style' => $visualStyle,
            'industry' => $industry,
            'implementation_status' => $requireReview ? 'qa_pending' : 'ready',
            'qa_verified' => !$requireReview && empty($analysis['rel_refs']),
            'editor_schema' => $editorSchema,
            'dependencies_report' => $dependenciesReport,
        ];

        if (!$existingTheme) {
            $attrs['theme_id'] = $themeId;
            $attrs['is_free'] = true;
            $attrs['is_visible_in_catalogue'] = !$requireReview;
            $attrs['is_available_for_request'] = true;
            $attrs['is_featured'] = $analysis['three'] || $analysis['gsap'];
            $attrs['is_experimental'] = $subCat === 'experimental-websites';
            $attrs['is_disabled'] = false;
            $attrs['is_preview_enabled'] = true;
            $attrs['price_paise'] = $analysis['three'] ? 299900 : 199900;
            $attrs['currency'] = 'INR';
            $attrs['sort_order'] = $sortOrder;
            StorefrontTheme::create($attrs);
        } else {
            $existingTheme->update($attrs);
        }

        // Convert / synchronize structured Component Engine JSON definition
        $savedTheme = StorefrontTheme::where('theme_id', $themeId)->first();
        if ($savedTheme) {
            $converter = app(\App\Services\Storefront\Engine\ThemeSourceConverterService::class);
            $def = $converter->convertSingle($savedTheme, $raw);
            app(\App\Services\Storefront\Engine\ThemeDefinitionRepository::class)->saveDefinition($themeId, $def);
            $savedTheme->update([
                'conversion_mode' => $def['conversion_mode'],
                'layout_skin' => $def['layout_skin'],
                'engine_version' => '4.0',
            ]);
        }

        $status = $requireReview ? 'needs_review' : 'converted';
        ThemeSourceImport::updateOrCreate(
            ['source_filename' => $safeFilename],
            [
                'theme_id' => $themeId,
                'sha256' => $sha256,
                'byte_size' => $byteSize,
                'page_title' => $analysis['title'],
                'status' => $status,
                'duplicate_of_filename' => null,
                'assigned_main_category' => $mainCat,
                'assigned_subcategory' => $subCat,
                'has_threejs' => $analysis['three'],
                'has_gsap' => $analysis['gsap'],
                'has_canvas' => $analysis['canvas'],
                'has_video' => $analysis['video'],
                'svg_count' => $analysis['svgs'],
                'base64_asset_count' => $analysis['b64_assets'],
                'has_dark_light_toggle' => $analysis['dark_light'],
                'external_domains' => $analysis['domains'],
                'relative_asset_refs' => $analysis['rel_refs'],
                'fonts_detected' => $analysis['fonts'],
                'notes' => !empty($analysis['rel_refs'])
                    ? 'Imported with ' . count($analysis['rel_refs']) . ' relative asset reference(s) flagged for review.'
                    : 'Imported intact and verified self-contained/CDN-backed.',
                'imported_by' => $admin?->id,
            ]
        );

        return ['file' => $safeFilename, 'theme_id' => $themeId, 'status' => $status, 'main_category' => $mainCat, 'subcategory' => $subCat];
    }

    public function analyzeHtml(string $raw): array
    {
        $txt = mb_convert_encoding($raw, 'UTF-8', 'UTF-8');
        $title = '';
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $txt, $m)) {
            $title = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($m[1]))));
        }
        $bgHex = '';
        if (preg_match('/(?:background(?:-color)?\s*:\s*)(#[0-9a-fA-F]{3,8})/i', $txt, $bm)) {
            $bgHex = strtolower($bm[1]);
        }
        $fonts = [];
        if (preg_match_all('/fonts\.googleapis\.com\/css2\?[^"\'>\s]+/i', $txt, $fm)) {
            foreach ($fm[0] as $furl) {
                if (preg_match_all('/family=([^&:]+)/i', $furl, $ff)) {
                    foreach ($ff[1] as $fn) {
                        $fonts[] = urldecode(str_replace('+', ' ', $fn));
                    }
                }
            }
        }
        preg_match_all('/https?:\/\/[^\s"\'<>)]+/i', $txt, $dm);
        $domains = [];
        foreach (array_unique($dm[0] ?? []) as $u) {
            $host = parse_url($u, PHP_URL_HOST);
            if ($host) $domains[$host] = true;
        }
        $relRefs = [];
        if (preg_match_all('/(?:src|href)=["\']([^"\'#]+)["\']/i', $txt, $rm)) {
            foreach (array_unique($rm[1]) as $u) {
                if (!preg_match('/^(?:https?:|data:|mailto:|tel:|javascript:|\/\/|\{)/i', $u)) {
                    $relRefs[] = $u;
                }
            }
        }

        return [
            'title' => mb_substr($title, 0, 180),
            'three' => (bool) preg_match('/three(?:\.min|\.module)?\.js|THREE\.|new\s+THREE/i', $txt),
            'gsap' => (bool) preg_match('/gsap|ScrollTrigger/i', $txt),
            'canvas' => stripos($txt, '<canvas') !== false,
            'video' => stripos($txt, '<video') !== false,
            'svgs' => substr_count(strtolower($txt), '<svg'),
            'b64_assets' => preg_match_all('/data:(?:image|font|video|audio)\/[^;]+;base64,/i', $txt),
            'dark_light' => (bool) preg_match('/data-theme|prefers-color-scheme|theme-toggle|toggleTheme/i', $txt),
            'bg_hex' => $bgHex,
            'fonts' => array_values(array_unique(array_slice($fonts, 0, 8))),
            'domains' => array_slice(array_keys($domains), 0, 12),
            'rel_refs' => array_slice($relRefs, 0, 12),
        ];
    }

    public function buildThemeSlug(string $filename): string
    {
        $base = pathinfo($filename, PATHINFO_FILENAME);
        $slug = 'k71-' . Str::slug(str_replace(['(', ')'], ['-', ''], $base));
        return mb_substr(preg_replace('/-+/', '-', trim($slug, '-')), 0, 76);
    }

    protected function buildDisplayName(string $filename, string $pageTitle): string
    {
        $clean = trim(preg_replace('/\s*[-|—·]\s*.*/', '', $pageTitle));
        if ($clean !== '' && mb_strlen($clean) <= 50) {
            return $clean . ' — ' . Str::title(str_replace(['-', '_', '(', ')'], ' ', pathinfo($filename, PATHINFO_FILENAME)));
        }
        return Str::title(preg_replace('/\s+/', ' ', str_replace(['-', '_', '(', ')'], ' ', pathinfo($filename, PATHINFO_FILENAME))));
    }

    protected function detectAppearance(string $hex): string
    {
        if (!preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $hex, $m)) {
            return 'light';
        }
        $h = $m[1];
        if (strlen($h) === 3) {
            $h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
        }
        $r = hexdec(substr($h, 0, 2));
        $g = hexdec(substr($h, 2, 2));
        $b = hexdec(substr($h, 4, 2));
        $luma = (0.299 * $r + 0.587 * $g + 0.114 * $b);
        return $luma < 120 ? 'dark' : 'light';
    }

    protected function guessMapping(string $filename, array $analysis): array
    {
        $l = strtolower($filename . ' ' . $analysis['title']);
        if (str_contains($l, 'portfolio') || str_contains($l, 'gallery') || str_contains($l, 'film') || str_contains($l, 'art')) {
            return ['portfolio-gallery', 'creative-designer-portfolio', 'Creative', 'Editorial', 'Original creative portfolio and showcase design imported from archive.'];
        }
        if (str_contains($l, 'agency') || str_contains($l, 'saas') || str_contains($l, 'freight') || str_contains($l, 'studio') || str_contains($l, 'booking') || str_contains($l, 'crm')) {
            return ['business-corporate', 'company-websites', 'Business', 'Modern Corporate', 'Original business website imported from K71 archive.'];
        }
        return ['ecommerce-stores', 'other-products', 'Retail', 'Interactive Store', 'Original interactive storefront imported from K71 archive.'];
    }
}
