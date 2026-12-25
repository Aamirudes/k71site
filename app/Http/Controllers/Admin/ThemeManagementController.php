<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StorefrontTheme;
use App\Models\ThemeAuditLog;
use App\Models\ThemeCategory;
use App\Models\ThemeSourceImport;
use App\Models\ThemeSubcategory;
use App\Models\Vendor;
use App\Models\VendorStorefrontConfig;
use App\Models\VendorThemeEntitlement;
use App\Models\VendorThemeRequest;
use App\Services\Storefront\ThemeMarketplaceRegistry;
use App\Services\Storefront\ThemeMarketplaceService;
use App\Services\Storefront\ThemeSourceImportService;
use App\Services\Storefront\ThemeSourceRendererService;
use App\Services\Storefront\ThemeTaxonomySeederService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ThemeManagementController extends Controller
{
    public function __construct(
        protected ThemeMarketplaceRegistry $registry,
        protected ThemeMarketplaceService $service,
        protected ThemeSourceImportService $importer,
        protected ThemeSourceRendererService $sourceRenderer,
        protected ThemeTaxonomySeederService $taxonomySeeder
    ) {}

    public function index(Request $request)
    {
        $this->service->ensureSynced();
        if (ThemeCategory::count() === 0) {
            $this->taxonomySeeder->seed();
        }

        $activeTab = (string) $request->input('tab', 'catalogue');
        $search = trim((string) $request->input('q', ''));
        $sourceFilter = (string) $request->input('source', 'all');
        $catFilter = (string) $request->input('main_category', 'all');

        $themesQuery = StorefrontTheme::query();
        if ($search !== '') {
            $like = '%' . mb_strtolower($search) . '%';
            $themesQuery->where(function ($sub) use ($like) {
                $sub->whereRaw("LOWER(name) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(theme_id) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(source_filename, '')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(subcategory_slug, '')) LIKE ?", [$like]);
            });
        }
        if (in_array($sourceFilter, ['native', 'html_source'], true)) {
            $themesQuery->where('source_type', $sourceFilter);
        }
        if ($catFilter !== 'all' && $catFilter !== '') {
            $themesQuery->where('main_category_slug', $catFilter);
        }

        $themes = $themesQuery->orderBy('sort_order')->paginate(30)->withQueryString();
        $categories = ThemeCategory::with('subcategories')->orderBy('sort_order')->get();
        $sourceImports = ThemeSourceImport::orderBy('source_filename')->get();
        $auditLogs = ThemeAuditLog::latest()->take(25)->get();

        $metrics = [
            'total_themes' => StorefrontTheme::count(),
            'native_themes' => StorefrontTheme::where('source_type', 'native')->count(),
            'html_themes' => StorefrontTheme::where('source_type', 'html_source')->count(),
            'source_files' => ThemeSourceImport::count(),
            'duplicates' => ThemeSourceImport::where('status', 'duplicate')->count(),
            'flagged_assets' => ThemeSourceImport::whereNotNull('relative_asset_refs')->get()->filter(fn ($r) => !empty($r->relative_asset_refs))->count(),
            'live_stores' => VendorStorefrontConfig::whereNotNull('published_theme_id')->count(),
            'entitlements' => VendorThemeEntitlement::where('status', VendorThemeEntitlement::STATUS_GRANTED)->count(),
            'pending_requests' => VendorThemeRequest::whereIn('status', [
                VendorThemeRequest::STATUS_REQUESTED,
                VendorThemeRequest::STATUS_PENDING_REVIEW,
                VendorThemeRequest::STATUS_PAYMENT_AWAITING,
                VendorThemeRequest::STATUS_PAYMENT_CONFIRMED,
            ])->count(),
        ];

        return view('admin.themes.index', [
            'activeTab' => $activeTab,
            'search' => $search,
            'sourceFilter' => $sourceFilter,
            'catFilter' => $catFilter,
            'themes' => $themes,
            'categories' => $categories,
            'sourceImports' => $sourceImports,
            'auditLogs' => $auditLogs,
            'metrics' => $metrics,
            'pendingRequestsCount' => $metrics['pending_requests'],
            'whatsappNumber' => $this->service->getAdminWhatsAppNumber(),
            'revocationPolicy' => $this->service->getRevocationPolicy(),
            'recentRequests' => VendorThemeRequest::with(['vendor', 'theme'])->latest()->take(25)->get(),
            'entitlementsList' => VendorThemeEntitlement::with(['vendor', 'theme'])->latest()->take(25)->get(),
            'vendorsList' => Vendor::orderBy('shop_name')->take(100)->get(['id', 'shop_name']),
        ]);
    }

    public function updateTheme(Request $request, StorefrontTheme $theme)
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:120',
            'tagline' => 'nullable|string|max:220',
            'main_category_slug' => 'nullable|string|max:60',
            'subcategory_slug' => 'nullable|string|max:80',
            'version' => 'nullable|string|max:20',
            'price_inr' => 'nullable|numeric|min:0|max:999999',
            'implementation_status' => 'nullable|in:ready,qa_pending,draft,deprecated',
            'preview_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $priceInr = $validated['price_inr'] ?? ($theme->price_paise ? $theme->price_paise / 100 : 1999);
        $this->service->updateThemePricingAndAvailability($theme, [
            'is_free' => $request->boolean('is_free'),
            'price_paise' => (int) round(((float) $priceInr) * 100),
            'is_visible_in_catalogue' => $request->boolean('is_visible_in_catalogue'),
            'is_available_for_request' => $request->boolean('is_available_for_request', true),
            'is_featured' => $request->boolean('is_featured'),
            'is_preview_enabled' => $request->boolean('is_preview_enabled', true),
        ], auth()->user());

        $updates = [
            'is_experimental' => $request->boolean('is_experimental'),
            'is_disabled' => $request->boolean('is_disabled'),
        ];
        foreach (['name', 'tagline', 'main_category_slug', 'subcategory_slug', 'version', 'implementation_status'] as $field) {
            if (!empty($validated[$field])) {
                $updates[$field] = $validated[$field];
            }
        }
        if ($request->hasFile('preview_file')) {
            $path = $request->file('preview_file')->store('theme-previews', 'public');
            if ($path) {
                $updates['preview_thumbnail'] = '/storage/' . ltrim($path, '/');
            }
        }
        $theme->update($updates);

        return back()->with('success', "Updated {$theme->name}.");
    }

    public function bulkUpdate(Request $request)
    {
        $ids = (array) $request->input('theme_ids', []);
        $action = (string) $request->input('bulk_action', '');
        if (empty($ids)) {
            return back()->with('info', 'Select at least one theme first.');
        }

        $q = StorefrontTheme::whereIn('id', array_map('intval', $ids));
        match ($action) {
            'publish' => $q->update(['is_visible_in_catalogue' => true, 'is_disabled' => false, 'implementation_status' => 'ready']),
            'unpublish' => $q->update(['is_visible_in_catalogue' => false]),
            'feature' => $q->update(['is_featured' => true]),
            'unfeature' => $q->update(['is_featured' => false]),
            'make_free' => $q->update(['is_free' => true]),
            'disable' => $q->update(['is_disabled' => true]),
            default => null,
        };

        return back()->with('success', 'Bulk action applied to selected themes.');
    }

    public function importZip(Request $request)
    {
        $request->validate([
            'theme_zip' => 'required|file|mimes:zip|max:51200',
        ]);

        try {
            $stats = $this->importer->importFromZip($request->file('theme_zip')->getRealPath(), auth()->user());
            return redirect()->route('admin.themes.index', ['tab' => 'imports'])
                ->with('success', "ZIP processed: {$stats['converted']} imported (awaiting review), {$stats['duplicates']} duplicate(s), {$stats['blocked']} blocked.");
        } catch (\Throwable $e) {
            return redirect()->route('admin.themes.index', ['tab' => 'imports'])
                ->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'icon' => 'nullable|string|max:16',
            'description' => 'nullable|string|max:300',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);
        ThemeCategory::create([
            'slug' => Str::slug($data['name']) . '-' . substr(uniqid(), -3),
            'name' => $data['name'],
            'icon' => $data['icon'] ?? '◈',
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 10),
            'is_active' => true,
        ]);
        return redirect()->route('admin.themes.index', ['tab' => 'categories'])->with('success', 'Main category added.');
    }

    public function updateCategory(Request $request, ThemeCategory $category)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);
        $category->update([
            'name' => $data['name'],
            'sort_order' => (int) ($data['sort_order'] ?? $category->sort_order),
            'is_active' => $request->boolean('is_active'),
        ]);
        return redirect()->route('admin.themes.index', ['tab' => 'categories'])->with('success', 'Category updated.');
    }

    public function destroyCategory(ThemeCategory $category)
    {
        $category->delete();
        return redirect()->route('admin.themes.index', ['tab' => 'categories'])->with('success', 'Category removed.');
    }

    public function storeSubcategory(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'required|exists:theme_categories,id',
            'name' => 'required|string|max:120',
            'group_label' => 'nullable|string|max:80',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);
        ThemeSubcategory::updateOrCreate(
            ['category_id' => $data['category_id'], 'slug' => Str::slug($data['name'])],
            [
                'name' => $data['name'],
                'group_label' => $data['group_label'] ?? null,
                'sort_order' => (int) ($data['sort_order'] ?? 100),
                'is_active' => true,
            ]
        );
        return redirect()->route('admin.themes.index', ['tab' => 'categories'])->with('success', 'Subcategory saved.');
    }

    public function updateSubcategory(Request $request, ThemeSubcategory $subcategory)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'group_label' => 'nullable|string|max:80',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);
        $subcategory->update([
            'name' => $data['name'],
            'group_label' => $data['group_label'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? $subcategory->sort_order),
            'is_active' => $request->boolean('is_active'),
        ]);
        return redirect()->route('admin.themes.index', ['tab' => 'categories'])->with('success', 'Subcategory updated.');
    }

    public function destroySubcategory(ThemeSubcategory $subcategory)
    {
        $subcategory->delete();
        return redirect()->route('admin.themes.index', ['tab' => 'categories'])->with('success', 'Subcategory deleted.');
    }

    public function destroyTheme(StorefrontTheme $theme)
    {
        if ($theme->isHtmlSource()) {
            $theme->update(['is_disabled' => true, 'is_visible_in_catalogue' => false]);
            return back()->with('success', "Disabled {$theme->name} cleanly.");
        }
        return back()->with('info', 'Registered native themes can be hidden via catalogue visibility instead of deleting.');
    }

    public function previewTheme(Request $request, string $themeId)
    {
        $cleanId = strtolower(trim($themeId));
        $dbHtml = StorefrontTheme::where('theme_id', $cleanId)->where('source_type', 'html_source')->first();
        if ($dbHtml) {
            return $this->sourceRenderer->renderResponse($dbHtml, null, [], true);
        }

        $manifest = $this->registry->getManifest($cleanId);
        if (!$manifest) {
            abort(404);
        }

        return view('storefront.themes.preview_shell', [
            'vendor' => null,
            'themeId' => $cleanId,
            'themeView' => 'storefront.themes.' . $cleanId . '.home',
            'config' => $this->registry->getDefaultConfig($cleanId, null),
            'products' => collect(),
            'vendorCategories' => collect(),
            'forceDemo' => true,
        ]);
    }

    public function previewThemeFrame(Request $request, string $themeId)
    {
        return $this->previewTheme($request, $themeId);
    }

    public function updateSettings(Request $request)
    {
        $this->service->updateMarketplaceSettings($request->only(['whatsapp_number', 'revocation_policy']), auth()->user());
        return redirect()->route('admin.themes.index', ['tab' => 'settings'])->with('success', 'Theme Marketplace settings updated.');
    }

    public function requests(Request $request)
    {
        return redirect()->route('admin.themes.index', ['tab' => 'requests']);
    }

    public function updateRequestStatus(Request $request, VendorThemeRequest $themeRequest)
    {
        $this->service->updateRequestStatus($themeRequest, $request->input('status', 'pending_review'), auth()->user(), $request->input('notes'));
        return back()->with('success', 'Request status updated.');
    }

    public function confirmPayment(Request $request, VendorThemeRequest $themeRequest)
    {
        $this->service->confirmPayment($themeRequest, auth()->user(), $request->input('payment_reference'), $request->input('notes'));
        return back()->with('success', 'Payment confirmed.');
    }

    public function grantFromRequest(Request $request, VendorThemeRequest $themeRequest)
    {
        $vendor = Vendor::findOrFail($themeRequest->vendor_id);
        $this->service->grantEntitlement($vendor, $themeRequest->theme_id, auth()->user(), $themeRequest, $request->input('notes'));
        return back()->with('success', 'Theme entitlement granted.');
    }

    public function declineRequest(Request $request, VendorThemeRequest $themeRequest)
    {
        $this->service->declineRequest($themeRequest, auth()->user(), $request->input('reason'));
        return back()->with('success', 'Theme request declined.');
    }

    public function entitlements(Request $request)
    {
        return redirect()->route('admin.themes.index', ['tab' => 'entitlements']);
    }

    public function directGrant(Request $request)
    {
        $vendor = Vendor::findOrFail($request->input('vendor_id'));
        $this->service->grantEntitlement($vendor, (string) $request->input('theme_id'), auth()->user(), null, 'Direct admin grant.');
        return back()->with('success', 'Theme granted directly.');
    }

    public function revokeEntitlement(Request $request, VendorThemeEntitlement $entitlement)
    {
        $this->service->revokeEntitlement($entitlement, auth()->user(), $request->input('reason'));
        return back()->with('success', 'Entitlement revoked.');
    }

    public function auditLogs(Request $request)
    {
        return redirect()->route('admin.themes.index', ['tab' => 'audit']);
    }
}
