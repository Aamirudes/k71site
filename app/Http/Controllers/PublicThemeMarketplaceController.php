<?php

namespace App\Http\Controllers;

use App\Models\StorefrontTheme;
use App\Models\ThemeCategory;
use App\Models\ThemeSubcategory;
use App\Services\Storefront\ThemeMarketplaceRegistry;
use App\Services\Storefront\ThemeMarketplaceService;
use App\Services\Storefront\ThemeSourceRendererService;
use App\Services\Storefront\ThemeTaxonomySeederService;
use Illuminate\Http\Request;

class PublicThemeMarketplaceController extends Controller
{
    public function __construct(
        protected ThemeMarketplaceRegistry $registry,
        protected ThemeMarketplaceService $marketplaceService,
        protected ThemeSourceRendererService $sourceRenderer,
        protected ThemeTaxonomySeederService $taxonomySeeder
    ) {}

    public function index(Request $request, ?string $categorySlug = null, ?string $subcategorySlug = null)
    {
        $this->marketplaceService->ensureSynced();
        if (ThemeCategory::count() === 0) {
            $this->taxonomySeeder->seed();
        }

        $activeCategory = strtolower(trim((string) ($categorySlug ?: $request->input('category', 'all'))));
        $activeSubcategory = strtolower(trim((string) ($subcategorySlug ?: $request->input('subcategory', ''))));
        $q = trim((string) $request->input('q', ''));
        $appearance = strtolower(trim((string) $request->input('appearance', 'all')));
        $capability = strtolower(trim((string) $request->input('capability', '')));
        $pricing = strtolower(trim((string) $request->input('pricing', 'all')));
        $sourceType = strtolower(trim((string) $request->input('source', 'all')));
        $sort = strtolower(trim((string) $request->input('sort', 'featured')));

        $query = StorefrontTheme::query()
            ->where('is_visible_in_catalogue', true)
            ->where('is_disabled', false);

        if ($activeCategory !== '' && $activeCategory !== 'all') {
            $query->where('main_category_slug', $activeCategory);
        }
        if ($activeSubcategory !== '') {
            $query->where('subcategory_slug', $activeSubcategory);
        }
        if ($q !== '') {
            $like = '%' . mb_strtolower($q) . '%';
            $query->where(function ($sub) use ($like) {
                $sub->whereRaw("LOWER(name) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(tagline, '')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(industry, '')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(visual_style, '')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(subcategory_slug, '')) LIKE ?", [$like]);
            });
        }
        if (in_array($appearance, ['light', 'dark', 'both'], true)) {
            $query->where(function ($sub) use ($appearance) {
                $sub->where('appearance', $appearance)->orWhere('appearance', 'both');
            });
        }
        if ($pricing === 'free') {
            $query->where('is_free', true);
        } elseif ($pricing === 'paid') {
            $query->where('is_free', false);
        }
        if (in_array($sourceType, ['native', 'html_source'], true)) {
            $query->where('source_type', $sourceType);
        }
        if ($capability !== '') {
            $query->whereRaw("LOWER(COALESCE(capabilities, '')) LIKE ?", ['%"' . strtolower($capability) . '"%']);
        }

        match ($sort) {
            'newest' => $query->orderByDesc('created_at')->orderByDesc('id'),
            'name' => $query->orderBy('name'),
            'price_low' => $query->orderByDesc('is_free')->orderBy('price_paise'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order'),
        };

        $themes = $query->paginate(24)->withQueryString();
        $categories = ThemeCategory::with('activeSubcategories')->where('is_active', true)->orderBy('sort_order')->get();

        $activeCatModel = $activeCategory !== 'all' ? $categories->firstWhere('slug', $activeCategory) : null;
        $subcategories = $activeCatModel ? $activeCatModel->activeSubcategories : collect();

        $categoryCounts = StorefrontTheme::query()
            ->where('is_visible_in_catalogue', true)
            ->where('is_disabled', false)
            ->selectRaw('main_category_slug, COUNT(*) as total')
            ->groupBy('main_category_slug')
            ->pluck('total', 'main_category_slug');

        $featured = StorefrontTheme::query()
            ->where('is_visible_in_catalogue', true)
            ->where('is_disabled', false)
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->take(6)
            ->get();

        $recentlyAdded = StorefrontTheme::query()
            ->where('is_visible_in_catalogue', true)
            ->where('is_disabled', false)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(4)
            ->get();

        $stats = [
            'total' => StorefrontTheme::where('is_visible_in_catalogue', true)->where('is_disabled', false)->count(),
            'three_d' => StorefrontTheme::where('is_visible_in_catalogue', true)->whereRaw("LOWER(COALESCE(capabilities, '')) LIKE ?", ['%"three"%'])->count(),
            'gsap' => StorefrontTheme::where('is_visible_in_catalogue', true)->whereRaw("LOWER(COALESCE(capabilities, '')) LIKE ?", ['%"gsap"%'])->count(),
            'subcategories' => ThemeSubcategory::where('is_active', true)->count(),
        ];

        return view('marketplace.themes.index', compact(
            'themes',
            'categories',
            'activeCategory',
            'activeSubcategory',
            'subcategories',
            'categoryCounts',
            'featured',
            'recentlyAdded',
            'stats',
            'q',
            'appearance',
            'capability',
            'pricing',
            'sourceType',
            'sort'
        ));
    }

    public function show(string $slug)
    {
        $this->marketplaceService->ensureSynced();
        $theme = StorefrontTheme::with('sourceImport')
            ->where('slug', $slug)
            ->orWhere('theme_id', $slug)
            ->firstOrFail();

        abort_if($theme->is_disabled && !auth()->user()?->isAdmin(), 404);

        $related = StorefrontTheme::where('is_visible_in_catalogue', true)
            ->where('is_disabled', false)
            ->where('id', '!=', $theme->id)
            ->where('main_category_slug', $theme->main_category_slug)
            ->orderByDesc('is_featured')
            ->take(4)
            ->get();

        $vendor = auth()->check() ? auth()->user()->vendor : null;
        $isEntitled = $vendor ? $this->marketplaceService->isVendorEntitled($vendor, $theme->theme_id) : false;

        return view('marketplace.themes.show', compact('theme', 'related', 'vendor', 'isEntitled'));
    }

    public function previewFrame(Request $request, string $slug)
    {
        $theme = StorefrontTheme::where('slug', $slug)->orWhere('theme_id', $slug)->firstOrFail();
        abort_if(!$theme->canBePreviewed() && !auth()->user()?->isAdmin(), 404);

        if ($theme->isHtmlSource()) {
            return $this->sourceRenderer->renderResponse($theme, null, [], true);
        }

        // Native Blade theme preview in safe demo mode
        $viewName = 'storefront.themes.' . $theme->theme_id . '.home';
        if (!view()->exists($viewName)) {
            abort(404);
        }

        return response()->view('storefront.themes.preview_shell', [
            'vendor' => null,
            'themeId' => $theme->theme_id,
            'themeView' => $viewName,
            'config' => $this->registry->getDefaultConfig($theme->theme_id, null),
            'products' => collect(),
            'vendorCategories' => collect(),
            'forceDemo' => true,
            'previewMode' => 'demo',
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
          ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
