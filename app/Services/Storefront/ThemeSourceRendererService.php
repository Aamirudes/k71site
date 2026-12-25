<?php

namespace App\Services\Storefront;

use App\Models\Category;
use App\Models\Product;
use App\Models\StorefrontTheme;
use App\Models\Vendor;
use App\Models\VendorBusinessItem;
use App\Models\VendorPortfolioItem;
use App\Services\Storefront\Engine\ThemeComponentRegistry;
use App\Services\Storefront\Engine\ThemeDefinitionRepository;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

class ThemeSourceRendererService
{
    public function __construct(
        protected ThemeEditorSchemaService $schemaService,
        protected ThemeComponentRegistry $componentRegistry,
        protected ThemeDefinitionRepository $definitions
    ) {}

    public function resolveSourcePath(StorefrontTheme|string $themeOrId): ?string
    {
        $themeId = $themeOrId instanceof StorefrontTheme ? $themeOrId->theme_id : (string) $themeOrId;
        $safe = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim($themeId)));
        if ($safe !== '') {
            $stored = storage_path('app/' . ThemeSourceImportService::STORAGE_ROOT . '/' . $safe . '/index.html');
            if (File::isFile($stored)) {
                return $stored;
            }
        }
        if ($themeOrId instanceof StorefrontTheme && $themeOrId->source_filename) {
            $bundled = base_path('themes/_html_sources/' . basename($themeOrId->source_filename));
            if (File::isFile($bundled)) {
                return $bundled;
            }
        }
        return null;
    }

    public function sourceFileExists(string $themeId): bool
    {
        return $this->definitions->exists($themeId) || $this->resolveSourcePath($themeId) !== null;
    }

    public function renderResponse(
        StorefrontTheme $theme,
        ?Vendor $vendor = null,
        array $rawConfig = [],
        bool $isPreview = true,
        bool $editorMode = false
    ): Response {
        $definition = $this->definitions->getDefinition($theme);
        $config = $this->componentRegistry->hydrateConfig($rawConfig, $definition, $vendor);

        $products = collect();
        $vendorCategories = collect();
        $portfolioItems = collect();
        $businessItems = collect();

        if ($vendor) {
            $products = Product::with(['images', 'variants', 'category'])
                ->where('vendor_id', $vendor->id)
                ->where('status', 'active')
                ->latest()
                ->take(24)
                ->get();

            $catIds = $products->pluck('category_id')->filter()->unique()->values();
            if ($catIds->isNotEmpty()) {
                $vendorCategories = Category::whereIn('id', $catIds)->orderBy('name')->get();
            }

            $portfolioItems = VendorPortfolioItem::where('vendor_id', $vendor->id)
                ->where('is_published', true)
                ->orderBy('sort_order')
                ->orderByDesc('id')
                ->take(18)
                ->get();

            $businessItems = VendorBusinessItem::where('vendor_id', $vendor->id)
                ->where('is_published', true)
                ->orderBy('sort_order')
                ->orderByDesc('id')
                ->take(24)
                ->get();
        }

        // Demo data appears ONLY in preview when vendor has no content yet or on public showcase demo
        $forceDemo = $isPreview && (
            ($vendor === null)
            || ($products->isEmpty() && $portfolioItems->isEmpty() && $businessItems->isEmpty())
        );

        $html = view('storefront.engine.render', [
            'theme' => $theme,
            'definition' => $definition,
            'vendor' => $vendor,
            'config' => $config,
            'tokens' => $config['tokens'],
            'sections' => $config['sections'],
            'layoutSkin' => $config['layout_skin'] ?? ($theme->layout_skin ?: 'atelier-rail'),
            'products' => $products,
            'vendorCategories' => $vendorCategories,
            'portfolioItems' => $portfolioItems,
            'businessItems' => $businessItems,
            'isPreview' => $isPreview,
            'editorMode' => $editorMode,
            'forceDemo' => $forceDemo,
        ])->render();

        $response = response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Robots-Tag', $isPreview ? 'noindex, nofollow' : 'index, follow');
        $response->headers->set('Cache-Control', $isPreview ? 'no-store, no-cache, must-revalidate, max-age=0' : 'public, max-age=90');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        return $response;
    }
}
