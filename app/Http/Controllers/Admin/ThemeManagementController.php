<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StorefrontTheme;
use App\Models\Vendor;
use App\Models\VendorThemeEntitlement;
use App\Models\VendorThemeRequest;
use App\Services\Storefront\ThemeMarketplaceRegistry;
use App\Services\Storefront\ThemeMarketplaceService;
use Illuminate\Http\Request;

class ThemeManagementController extends Controller
{
    public function __construct(
        protected ThemeMarketplaceRegistry $registry,
        protected ThemeMarketplaceService $service
    ) {}

    public function index(Request $request)
    {
        $this->service->ensureSynced();

        $themes = StorefrontTheme::orderBy('sort_order')->get();
        $shelves = $this->registry->getCategoryShelves();
        $pendingRequestsCount = VendorThemeRequest::whereIn('status', [
            VendorThemeRequest::STATUS_REQUESTED,
            VendorThemeRequest::STATUS_PENDING_REVIEW,
            VendorThemeRequest::STATUS_PAYMENT_AWAITING,
            VendorThemeRequest::STATUS_PAYMENT_CONFIRMED,
        ])->count();

        return view('admin.themes.index', [
            'themes' => $themes,
            'shelves' => $shelves,
            'pendingRequestsCount' => $pendingRequestsCount,
            'whatsappNumber' => $this->service->getAdminWhatsAppNumber(),
            'revocationPolicy' => $this->service->getRevocationPolicy(),
            'recentRequests' => VendorThemeRequest::with(['vendor', 'theme'])->latest()->take(15)->get(),
        ]);
    }

    public function updateTheme(Request $request, StorefrontTheme $theme)
    {
        $validated = $request->validate([
            'price_inr' => 'nullable|numeric|min:0|max:999999',
            'is_free' => 'nullable|boolean',
            'is_visible_in_catalogue' => 'nullable|boolean',
            'is_available_for_request' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'is_preview_enabled' => 'nullable|boolean',
        ]);

        $priceInr = $validated['price_inr'] ?? ($theme->price_paise ? $theme->price_paise / 100 : 1999);
        $this->service->updateThemePricingAndAvailability($theme, [
            'is_free' => $request->boolean('is_free'),
            'price_paise' => (int) round(((float) $priceInr) * 100),
            'is_visible_in_catalogue' => $request->boolean('is_visible_in_catalogue', true),
            'is_available_for_request' => $request->boolean('is_available_for_request', true),
            'is_featured' => $request->boolean('is_featured'),
            'is_preview_enabled' => $request->boolean('is_preview_enabled', true),
        ], auth()->user());

        return redirect()->route('admin.themes.index')->with('success', "Updated catalogue settings for {$theme->name}.");
    }

    public function destroyTheme(StorefrontTheme $theme)
    {
        return redirect()->route('admin.themes.index')->with('info', 'Registered category themes can be hidden via catalogue visibility instead of deleting.');
    }

    public function previewTheme(Request $request, string $themeId)
    {
        $cleanId = strtolower(trim($themeId));
        $manifest = $this->registry->getManifest($cleanId);
        if (!$manifest) {
            abort(404);
        }

        return view('storefront.themes.preview_shell', [
            'vendor' => null,
            'themeView' => 'storefront.themes.' . $cleanId . '.home',
            'config' => $this->registry->getDefaultConfig($cleanId, null),
            'products' => collect(),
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
        return redirect()->route('admin.themes.index')->with('success', 'Theme Marketplace settings updated.');
    }

    public function requests(Request $request)
    {
        return redirect()->route('admin.themes.index');
    }

    public function updateRequestStatus(Request $request, VendorThemeRequest $themeRequest)
    {
        $this->service->updateRequestStatus($themeRequest, $request->input('status', 'pending_review'), auth()->user(), $request->input('notes'));
        return redirect()->route('admin.themes.index')->with('success', 'Request status updated.');
    }

    public function confirmPayment(Request $request, VendorThemeRequest $themeRequest)
    {
        $this->service->confirmPayment($themeRequest, auth()->user(), $request->input('payment_reference'), $request->input('notes'));
        return redirect()->route('admin.themes.index')->with('success', 'Payment confirmed.');
    }

    public function grantFromRequest(Request $request, VendorThemeRequest $themeRequest)
    {
        $vendor = Vendor::findOrFail($themeRequest->vendor_id);
        $this->service->grantEntitlement($vendor, $themeRequest->theme_id, auth()->user(), $themeRequest, $request->input('notes'));
        return redirect()->route('admin.themes.index')->with('success', 'Theme entitlement granted.');
    }

    public function declineRequest(Request $request, VendorThemeRequest $themeRequest)
    {
        $this->service->declineRequest($themeRequest, auth()->user(), $request->input('reason'));
        return redirect()->route('admin.themes.index')->with('success', 'Theme request declined.');
    }

    public function entitlements(Request $request)
    {
        return redirect()->route('admin.themes.index');
    }

    public function directGrant(Request $request)
    {
        $vendor = Vendor::findOrFail($request->input('vendor_id'));
        $this->service->grantEntitlement($vendor, (string) $request->input('theme_id'), auth()->user(), null, 'Direct admin grant.');
        return redirect()->route('admin.themes.index')->with('success', 'Theme granted directly.');
    }

    public function revokeEntitlement(Request $request, VendorThemeEntitlement $entitlement)
    {
        $this->service->revokeEntitlement($entitlement, auth()->user(), $request->input('reason'));
        return redirect()->route('admin.themes.index')->with('success', 'Entitlement revoked.');
    }

    public function auditLogs(Request $request)
    {
        return redirect()->route('admin.themes.index');
    }
}
