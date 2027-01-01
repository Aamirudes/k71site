<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StorefrontTheme;
use App\Models\VendorThemeDraft;
use App\Models\VendorThemeEntitlement;
use App\Models\VendorThemeRequest;
use App\Services\Storefront\ThemeMarketplaceRegistry;
use App\Services\Storefront\ThemeMarketplaceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ThemeMarketplaceController extends Controller
{
    public function __construct(
        protected ThemeMarketplaceRegistry $registry,
        protected ThemeMarketplaceService $service
    ) {}

    public function index(Request $request)
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor) {
            return redirect()->route('vendor.register');
        }

        $this->service->ensureSynced();

        $activeCategory = strtolower(trim((string) $request->input('category', 'all')));
        $search = trim((string) $request->input('q', ''));

        $dbThemes = StorefrontTheme::where('is_visible_in_catalogue', true)
            ->orderBy('sort_order')
            ->get()
            ->keyBy('theme_id');

        $entitlements = VendorThemeEntitlement::where('vendor_id', $vendor->id)
            ->get()
            ->keyBy('theme_id');

        $requests = VendorThemeRequest::where('vendor_id', $vendor->id)
            ->whereNotIn('status', [VendorThemeRequest::STATUS_CANCELLED, VendorThemeRequest::STATUS_DECLINED])
            ->latest()
            ->get()
            ->keyBy('theme_id');

        $shelves = $this->registry->getCategoryShelves();
        $activeThemeId = $this->service->resolvePublicThemeId($vendor);

        $filteredShelves = [];
        foreach ($shelves as $slug => $shelf) {
            if ($activeCategory !== 'all' && $activeCategory !== $slug) {
                continue;
            }

            if ($search !== '') {
                $needle = mb_strtolower($search);
                $shelf['themes'] = array_values(array_filter($shelf['themes'], function ($t) use ($needle, $shelf) {
                    return str_contains(mb_strtolower($t['name'] ?? ''), $needle)
                        || str_contains(mb_strtolower($t['tagline'] ?? ''), $needle)
                        || str_contains(mb_strtolower($shelf['label']), $needle);
                }));
                if (empty($shelf['themes']) && !str_contains(mb_strtolower($shelf['label']), $needle)) {
                    continue;
                }
            }

            foreach ($shelf['themes'] as &$themeItem) {
                $tid = $themeItem['id'];
                $dbModel = $dbThemes->get($tid);
                $themeItem['db'] = $dbModel;
                $themeItem['is_free'] = $dbModel ? (bool) $dbModel->is_free : (bool) ($themeItem['is_free'] ?? true);
                $themeItem['formatted_price'] = $dbModel ? $dbModel->formatted_price : 'Included';
                $themeItem['is_entitled'] = $this->service->isVendorEntitled($vendor, $tid);
                $themeItem['is_active'] = ($activeThemeId === $tid);
                $themeItem['entitlement'] = $entitlements->get($tid);
                $themeItem['open_request'] = $requests->get($tid);
            }
            unset($themeItem);

            $filteredShelves[$slug] = $shelf;
        }

        $htmlThemesQuery = StorefrontTheme::where('source_type', 'html_source')
            ->where('is_visible_in_catalogue', true)
            ->where('is_disabled', false);
        if ($search !== '') {
            $like = '%' . mb_strtolower($search) . '%';
            $htmlThemesQuery->where(function ($sub) use ($like) {
                $sub->whereRaw("LOWER(name) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(tagline, '')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(subcategory_slug, '')) LIKE ?", [$like]);
            });
        }
        $htmlSourceThemes = $htmlThemesQuery->orderByDesc('is_featured')->orderBy('sort_order')->get();
        $mainCategories = \App\Models\ThemeCategory::where('is_active', true)->orderBy('sort_order')->get();

        return view('vendor.themes.index', [
            'vendor' => $vendor,
            'shelves' => $filteredShelves,
            'allCategories' => ThemeMarketplaceRegistry::CATEGORY_LABELS,
            'mainCategories' => $mainCategories,
            'htmlSourceThemes' => $htmlSourceThemes,
            'entitlements' => $entitlements,
            'openRequests' => $requests,
            'activeCategory' => $activeCategory,
            'search' => $search,
            'activeThemeId' => $activeThemeId,
            'totalLiveThemes' => $dbThemes->count(),
            'targetPerCategory' => ThemeMarketplaceRegistry::CATEGORY_TARGET_THEMES,
        ]);
    }

    public function preview(Request $request, string $themeId)
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor) {
            return redirect()->route('vendor.register');
        }

        $cleanId = strtolower(trim($themeId));
        $dbHtml = StorefrontTheme::where('theme_id', $cleanId)->where('source_type', 'html_source')->first();
        if ($dbHtml) {
            return redirect()->route('vendor.themes.preview_frame', [
                'themeId' => $cleanId,
                'mode' => $request->input('mode') === 'demo' ? 'demo' : 'live',
            ]);
        }
        $manifest = $this->registry->getManifest($cleanId);
        if (!$manifest) {
            return redirect()->route('vendor.themes.index')->with('error', 'Theme not found.');
        }

        // Open real storefront preview in new tab directly on the authenticated dashboard origin
        // so wildcard subdomain cookie/proxy differences can NEVER fall back to default Velora.
        $mode = $request->input('mode') === 'demo' ? 'demo' : 'live';
        return redirect()->route('vendor.themes.preview_frame', [
            'themeId' => $cleanId,
            'mode' => $mode,
            'demo' => $mode === 'demo' ? 1 : 0,
        ]);
    }

    public function previewFrame(Request $request, string $themeId)
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor) {
            abort(403);
        }

        $cleanId = strtolower(trim($themeId));
        $dbHtml = StorefrontTheme::where('theme_id', $cleanId)->where('source_type', 'html_source')->first();
        if ($dbHtml) {
            $draft = VendorThemeDraft::where('vendor_id', $vendor->id)->where('theme_id', $cleanId)->first();
            $mode = $request->input('mode', 'live');
            return app(\App\Services\Storefront\ThemeSourceRendererService::class)
                ->renderResponse($dbHtml, $mode === 'demo' ? null : $vendor, $draft?->config_data ?? [], true);
        }
        $viewName = 'storefront.themes.' . $cleanId . '.home';
        $isRegistered = $this->registry->isNewTheme($cleanId);
        $viewExists = view()->exists($viewName);
        $bladeFile = resource_path('views/storefront/themes/' . $cleanId . '/home.blade.php');
        $fileExists = is_file($bladeFile);
        if (!$isRegistered || !$viewExists) {
            \Illuminate\Support\Facades\Log::warning('Theme previewFrame 404', [
                'theme_id' => $cleanId,
                'vendor_id' => $vendor->id,
                'is_registered' => $isRegistered,
                'view_exists' => $viewExists,
                'file_exists' => $fileExists,
                'blade_file' => $bladeFile,
            ]);
            return response(
                "<!doctype html><html><body style='font-family:system-ui,sans-serif;background:#0f172a;color:#e2e8f0;padding:40px;'>"
                . "<h2 style='margin:0 0 12px;'>Theme Preview Not Found (404)</h2>"
                . "<p style='color:#94a3b8;'>Diagnostic: theme=<strong>" . e($cleanId) . "</strong>"
                . " | registered=<strong>" . ($isRegistered ? 'yes' : 'no') . "</strong>"
                . " | viewExists=<strong>" . ($viewExists ? 'yes' : 'no') . "</strong>"
                . " | fileExists=<strong>" . ($fileExists ? 'yes' : 'no') . "</strong></p>"
                . "<p><a href='" . e(route('vendor.themes.index')) . "' style='color:#38bdf8;'>← Back to Theme Marketplace</a></p>"
                . "</body></html>",
                404
            )->header('X-K71-Preview-Reason', "reg=" . ($isRegistered ? 1 : 0) . ",view=" . ($viewExists ? 1 : 0) . ",file=" . ($fileExists ? 1 : 0));
        }

        $draft = VendorThemeDraft::where('vendor_id', $vendor->id)->where('theme_id', $cleanId)->first();
        $config = $this->registry->resolveEffectiveConfig($cleanId, $draft?->config_data, $vendor);

        $mode = $request->input('mode', 'live');
        $products = Product::with(['images', 'category', 'variants'])
            ->where('vendor_id', $vendor->id)
            ->where('status', 'active')
            ->latest()
            ->take(24)
            ->get();

        $vendorCategories = \App\Models\Category::whereIn(
            'id',
            Product::where('vendor_id', $vendor->id)->where('status', 'active')->whereNotNull('category_id')->distinct()->pluck('category_id')
        )->get();

        $forceDemo = ($mode === 'demo') || $products->isEmpty();

        return response()->view('storefront.themes.preview_shell', [
            'vendor' => $vendor,
            'themeId' => $cleanId,
            'themeView' => $viewName,
            'config' => $config,
            'products' => $products,
            'vendorCategories' => $vendorCategories,
            'forceDemo' => $forceDemo,
            'previewMode' => $mode,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
          ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function customize(Request $request, string $themeId)
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor) {
            return redirect()->route('vendor.register');
        }

        $cleanId = strtolower(trim($themeId));
        $this->service->ensureSynced();

        $dbTheme = StorefrontTheme::with('sourceImport')->where('theme_id', $cleanId)->first();
        if ($dbTheme && $dbTheme->isHtmlSource()) {
            if (!$this->service->isVendorEntitled($vendor, $cleanId)) {
                return redirect()->route('vendor.themes.index')->with('error', 'Unlock this theme first before customizing.');
            }
            $draft = VendorThemeDraft::where('vendor_id', $vendor->id)->where('theme_id', $cleanId)->first();
            $schema = $dbTheme->editor_schema ?: app(\App\Services\Storefront\ThemeEditorSchemaService::class)
                ->buildSchemaForTheme($dbTheme->main_category_slug ?: 'ecommerce-stores', $dbTheme->subcategory_slug ?: 'other-products', $dbTheme->capabilities ?? []);
            $configData = app(\App\Services\Storefront\ThemeEditorSchemaService::class)->sanitizeConfig($draft?->config_data ?? [
                'brand_name' => $vendor->shop_name,
                'brand_tagline' => $vendor->tagline ?? '',
                'logo_url' => $vendor->logo_path ? '/storage/' . ltrim($vendor->logo_path, '/') : '',
                'show_k71_dock' => true,
            ]);
            $vendorProducts = Product::with(['images'])
                ->where('vendor_id', $vendor->id)
                ->where('status', 'active')
                ->latest()
                ->take(80)
                ->get()
                ->map(fn (Product $p) => [
                    'id' => $p->id,
                    'title' => (string) $p->title,
                    'price' => round(($p->base_price ?? 0) / 100, 0),
                    'image' => $p->images->first()?->path
                        ? (str_starts_with($p->images->first()->path, 'http') || str_starts_with($p->images->first()->path, '/')
                            ? $p->images->first()->path
                            : '/storage/' . ltrim($p->images->first()->path, '/'))
                        : '/images/product-placeholder.svg',
                ])->values()->all();
            $originalBrandToken = \App\Services\Storefront\ThemeSourceRendererService::ORIGINAL_BRAND_TOKENS[$dbTheme->source_filename] ?? '';
            $revisions = \App\Models\VendorStorefrontRevision::where('vendor_id', $vendor->id)
                ->where('preset_key', $cleanId)
                ->latest()
                ->take(15)
                ->get();
            $activeThemeId = $this->service->resolvePublicThemeId($vendor);

            return view('vendor.themes.editor_studio', [
                'vendor' => $vendor,
                'theme' => $dbTheme,
                'themeId' => $cleanId,
                'schema' => $schema,
                'configData' => $configData,
                'vendorProducts' => $vendorProducts,
                'originalBrandToken' => $originalBrandToken,
                'revisions' => $revisions,
                'isActive' => ($activeThemeId === $cleanId),
            ]);
        }

        $manifest = $this->registry->getManifest($cleanId);
        if (!$manifest) {
            return redirect()->route('vendor.themes.index')->with('error', 'Theme not found.');
        }

        if (!$this->service->isVendorEntitled($vendor, $cleanId)) {
            return redirect()->route('vendor.themes.index')->with('error', 'Request access first before customizing this paid theme.');
        }

        $draft = VendorThemeDraft::where('vendor_id', $vendor->id)->where('theme_id', $cleanId)->first();
        $config = $this->registry->resolveEffectiveConfig($cleanId, $draft?->config_data, $vendor);

        $vendorProducts = Product::with(['images'])
            ->where('vendor_id', $vendor->id)
            ->where('status', 'active')
            ->latest()
            ->take(60)
            ->get();

        $activeThemeId = $this->service->resolvePublicThemeId($vendor);

        return view('vendor.themes.customize', [
            'vendor' => $vendor,
            'themeId' => $cleanId,
            'manifest' => $manifest,
            'config' => $config,
            'vendorProducts' => $vendorProducts,
            'isActive' => ($activeThemeId === $cleanId),
        ]);
    }

    public function saveDraft(Request $request, string $themeId)
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor) {
            abort(403);
        }

        $cleanId = strtolower(trim($themeId));
        $payload = $request->except(['_token', 'publish_now', 'look_files', 'aurora_hero_file', 'scarf_hero_file', 'tech_galaxy_hero_file', 'giftshop_hero_file', 'libas_hero_file', 'walfredo_hero_file', 'patike_hero_file', 'infinity_hero_file', 'atelier_motion_hero_file', 'atelier_motion_campaign_file', 'sole_motion_hero_file', 'studio_hero_file']);

        // Handle optional transparent PNG/WebP model cutout uploads per Odaline look slot (0..7)
        if ($cleanId === 'odaline' && $request->hasFile('look_files')) {
            $files = $request->file('look_files');
            if (is_array($files)) {
                foreach ($files as $idx => $file) {
                    if (!$file || !$file->isValid()) continue;
                    $ext = strtolower($file->getClientOriginalExtension() ?: 'webp');
                    if (!in_array($ext, ['png', 'webp', 'jpg', 'jpeg'], true)) continue;
                    $storedPath = $file->store("vendors/{$vendor->id}/themes/odaline", 'public');
                    if ($storedPath) {
                        $payload['theme_settings']['odaline']['looks'][(int) $idx]['model_image'] = '/storage/' . ltrim($storedPath, '/');
                    }
                }
            }
        }

        // Handle Aurora Image / Animated GIF hero upload (NO mp4/video allowed)
        if ($cleanId === 'aurora' && $request->hasFile('aurora_hero_file')) {
            $file = $request->file('aurora_hero_file');
            if ($file && $file->isValid()) {
                $ext = strtolower($file->getClientOriginalExtension() ?: 'webp');
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                    $storedPath = $file->store("vendors/{$vendor->id}/themes/aurora", 'public');
                    if ($storedPath) {
                        $payload['theme_settings']['aurora']['hero_bg_image'] = '/storage/' . ltrim($storedPath, '/');
                    }
                }
            }
        }

        // Handle Scarf footwear hero cutout upload
        if ($cleanId === 'scarf' && $request->hasFile('scarf_hero_file')) {
            $file = $request->file('scarf_hero_file');
            if ($file && $file->isValid()) {
                $ext = strtolower($file->getClientOriginalExtension() ?: 'webp');
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $storedPath = $file->store("vendors/{$vendor->id}/themes/scarf", 'public');
                    if ($storedPath) {
                        $payload['theme_settings']['scarf']['hero_shoe_image'] = '/storage/' . ltrim($storedPath, '/');
                    }
                }
            }
        }

        // Handle Tech Galaxy hero image upload
        if ($cleanId === 'tech-galaxy' && $request->hasFile('tech_galaxy_hero_file')) {
            $file = $request->file('tech_galaxy_hero_file');
            if ($file && $file->isValid()) {
                $ext = strtolower($file->getClientOriginalExtension() ?: 'webp');
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $storedPath = $file->store("vendors/{$vendor->id}/themes/tech-galaxy", 'public');
                    if ($storedPath) {
                        $payload['theme_settings']['tech-galaxy']['hero_image'] = '/storage/' . ltrim($storedPath, '/');
                    }
                }
            }
        }

        // Handle GiftBox Lavender hero banner upload
        if ($cleanId === 'giftshop' && $request->hasFile('giftshop_hero_file')) {
            $file = $request->file('giftshop_hero_file');
            if ($file && $file->isValid()) {
                $ext = strtolower($file->getClientOriginalExtension() ?: 'webp');
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $storedPath = $file->store("vendors/{$vendor->id}/themes/giftshop", 'public');
                    if ($storedPath) {
                        $payload['theme_settings']['giftshop']['hero_banner_image'] = '/storage/' . ltrim($storedPath, '/');
                    }
                }
            }
        }

        // Handle Libas Plum hero banner upload
        if ($cleanId === 'libas' && $request->hasFile('libas_hero_file')) {
            $file = $request->file('libas_hero_file');
            if ($file && $file->isValid()) {
                $ext = strtolower($file->getClientOriginalExtension() ?: 'webp');
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $storedPath = $file->store("vendors/{$vendor->id}/themes/libas", 'public');
                    if ($storedPath) {
                        $payload['theme_settings']['libas']['hero_banner_image'] = '/storage/' . ltrim($storedPath, '/');
                    }
                }
            }
        }

        // Handle Walfredo Cloud hero artwork upload
        if ($cleanId === 'walfredo' && $request->hasFile('walfredo_hero_file')) {
            $file = $request->file('walfredo_hero_file');
            if ($file && $file->isValid()) {
                $ext = strtolower($file->getClientOriginalExtension() ?: 'webp');
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                    $storedPath = $file->store("vendors/{$vendor->id}/themes/walfredo", 'public');
                    if ($storedPath) {
                        $payload['theme_settings']['walfredo']['hero_artwork_image'] = '/storage/' . ltrim($storedPath, '/');
                    }
                }
            }
        }

        // Handle Patike & Infinity hero image uploads
        foreach (['patike' => ['patike_hero_file', 'hero_bg_image'], 'infinity' => ['infinity_hero_file', 'hero_image']] as $tid => [$field, $key]) {
            if ($cleanId === $tid && $request->hasFile($field)) {
                $file = $request->file($field);
                if ($file && $file->isValid()) {
                    $ext = strtolower($file->getClientOriginalExtension() ?: 'webp');
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                        $storedPath = $file->store("vendors/{$vendor->id}/themes/{$tid}", 'public');
                        if ($storedPath) {
                            $payload['theme_settings'][$tid][$key] = '/storage/' . ltrim($storedPath, '/');
                        }
                    }
                }
            }
        }

        // Handle Atelier Motion hero & campaign image uploads
        if ($cleanId === 'atelier-motion') {
            foreach (['atelier_motion_hero_file' => 'hero_image', 'atelier_motion_campaign_file' => 'campaign_image'] as $field => $key) {
                if ($request->hasFile($field)) {
                    $file = $request->file($field);
                    if ($file && $file->isValid()) {
                        $ext = strtolower($file->getClientOriginalExtension() ?: 'webp');
                        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                            $storedPath = $file->store("vendors/{$vendor->id}/themes/atelier-motion", 'public');
                            if ($storedPath) {
                                $payload['theme_settings']['atelier-motion'][$key] = '/storage/' . ltrim($storedPath, '/');
                            }
                        }
                    }
                }
            }
        }

        // Handle Sole Motion hero shoe photo upload
        if ($cleanId === 'sole-motion' && $request->hasFile('sole_motion_hero_file')) {
            $file = $request->file('sole_motion_hero_file');
            if ($file && $file->isValid()) {
                $ext = strtolower($file->getClientOriginalExtension() ?: 'webp');
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $storedPath = $file->store("vendors/{$vendor->id}/themes/sole-motion", 'public');
                    if ($storedPath) {
                        $payload['theme_settings']['sole-motion']['hero_image'] = '/storage/' . ltrim($storedPath, '/');
                    }
                }
            }
        }

        // Handle Studio 3D hero photo upload for all 19 category-completing themes
        if ($request->hasFile('studio_hero_file') && preg_match('/^[a-z0-9-]+$/', $cleanId)) {
            $file = $request->file('studio_hero_file');
            if ($file && $file->isValid()) {
                $ext = strtolower($file->getClientOriginalExtension() ?: 'webp');
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $storedPath = $file->store("vendors/{$vendor->id}/themes/{$cleanId}", 'public');
                    if ($storedPath) {
                        $payload['theme_settings'][$cleanId]['hero_image'] = '/storage/' . ltrim($storedPath, '/');
                    }
                }
            }
        }

        // Normalize checkbox toggles for unchecked HTML inputs
        if ($cleanId === 'giftshop') {
            $payload['theme_settings']['giftshop']['show_gift_addons'] = $request->boolean('theme_settings.giftshop.show_gift_addons');
        }
        if ($cleanId === 'libas') {
            $payload['theme_settings']['libas']['flash_bar_enabled'] = $request->boolean('theme_settings.libas.flash_bar_enabled');
        }
        if ($cleanId === 'odaline') {
            foreach (['show_prices', 'show_wishlist', 'show_buy_complete_look', 'show_film_grain'] as $toggleKey) {
                $payload['theme_settings']['odaline'][$toggleKey] = $request->boolean("theme_settings.odaline.{$toggleKey}");
            }
        }

        $this->service->saveDraft($vendor, $cleanId, $payload);

        if ($request->boolean('publish_now')) {
            \App\Models\VendorStorefrontRevision::create([
                'vendor_id' => $vendor->id,
                'preset_key' => $cleanId,
                'config_data' => $payload,
                'summary' => 'Published live',
                'created_by' => auth()->id(),
            ]);
            $this->service->publishTheme($vendor, $cleanId);
            return redirect()->route('vendor.themes.customize', $cleanId)
                ->with('success', 'Theme settings saved and published live to your storefront!');
        }

        return redirect()->route('vendor.themes.customize', $cleanId)
            ->with('success', 'Theme draft saved cleanly. Click Preview or Publish Live whenever ready.');
    }

    public function autosaveDraft(Request $request, string $themeId)
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 403);
        }

        $cleanId = strtolower(trim($themeId));
        try {
            $payload = $request->input('config', $request->except(['_token']));
            if (!is_array($payload)) {
                return response()->json(['ok' => false, 'message' => 'Invalid payload'], 422);
            }
            $draft = $this->service->saveDraft($vendor, $cleanId, $payload);

            return response()->json([
                'ok' => true,
                'saved_at' => now()->toIso8601String(),
                'theme_id' => $draft->theme_id,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function uploadMedia(Request $request, string $themeId)
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 403);
        }

        $cleanId = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim($themeId)));
        if ($cleanId === '') {
            return response()->json(['ok' => false, 'message' => 'Invalid theme ID'], 422);
        }

        $request->validate([
            'file' => 'required|file|mimes:png,jpg,jpeg,webp,gif|max:4096',
        ]);

        $file = $request->file('file');
        $path = $file->store("vendors/{$vendor->id}/themes/{$cleanId}", 'public');
        if (!$path) {
            return response()->json(['ok' => false, 'message' => 'Upload failed'], 500);
        }

        return response()->json([
            'ok' => true,
            'url' => '/storage/' . ltrim($path, '/'),
        ]);
    }

    public function revisions(string $themeId)
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor) {
            return response()->json(['ok' => false], 403);
        }

        $items = \App\Models\VendorStorefrontRevision::where('vendor_id', $vendor->id)
            ->where('preset_key', strtolower(trim($themeId)))
            ->latest()
            ->take(20)
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'summary' => $r->summary,
                'created_at' => $r->created_at?->format('d M Y, H:i'),
            ]);

        return response()->json(['ok' => true, 'revisions' => $items]);
    }

    public function restoreRevision(string $themeId, \App\Models\VendorStorefrontRevision $revision)
    {
        $vendor = auth()->user()?->vendor;
        abort_unless($vendor && (int) $revision->vendor_id === (int) $vendor->id, 403);

        $cleanId = strtolower(trim($themeId));
        $this->service->saveDraft($vendor, $cleanId, is_array($revision->config_data) ? $revision->config_data : []);

        return redirect()->route('vendor.themes.customize', $cleanId)
            ->with('success', 'Revision restored into your draft. Preview and click Publish when ready.');
    }

    public function resetDraft(string $themeId)
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor) {
            abort(403);
        }

        $cleanId = strtolower(trim($themeId));
        $this->service->resetDraft($vendor, $cleanId);

        return redirect()->route('vendor.themes.customize', $cleanId)
            ->with('success', 'Reset theme settings cleanly back to Studio defaults.');
    }

    public function publish(string $themeId)
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor) {
            abort(403);
        }

        $cleanId = strtolower(trim($themeId));
        try {
            $this->service->publishTheme($vendor, $cleanId);
            return redirect()->route('vendor.themes.index')
                ->with('success', ucfirst($cleanId) . ' is now LIVE on your storefront!');
        } catch (\Throwable $e) {
            return redirect()->route('vendor.themes.index')
                ->with('error', $e->getMessage());
        }
    }

    public function requestAccess(Request $request, string $themeId)
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor) {
            return redirect()->route('vendor.register');
        }

        $cleanId = strtolower(trim($themeId));
        try {
            $req = $this->service->createRequest($vendor, $cleanId, $request->input('note'));
            return redirect()->route('vendor.themes.index')
                ->with('success', "Theme access request ({$req->reference_code}) submitted. Admin will review and activate shortly.");
        } catch (\Throwable $e) {
            return redirect()->route('vendor.themes.index')->with('error', $e->getMessage());
        }
    }

    public function cancelRequest(VendorThemeRequest $themeRequest)
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor || (int) $themeRequest->vendor_id !== (int) $vendor->id) {
            abort(403);
        }

        try {
            $this->service->cancelRequest($themeRequest, $vendor);
            return redirect()->route('vendor.themes.index')->with('success', 'Theme request cancelled.');
        } catch (\Throwable $e) {
            return redirect()->route('vendor.themes.index')->with('error', $e->getMessage());
        }
    }
}
