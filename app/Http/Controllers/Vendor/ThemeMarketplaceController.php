<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorThemeRequest;
use Illuminate\Http\Request;

class ThemeMarketplaceController extends Controller
{
    public function index(Request $request)
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor) {
            return redirect()->route('vendor.register');
        }

        return view('vendor.themes.under-construction', [
            'vendor' => $vendor,
        ]);
    }

    public function preview(Request $request, string $themeId)
    {
        return $this->index($request);
    }

    public function previewFrame(Request $request, string $themeId)
    {
        return $this->index($request);
    }

    public function customize(Request $request, string $themeId)
    {
        return $this->index($request);
    }

    public function requestAccess(Request $request, string $themeId)
    {
        return redirect()->route('vendor.themes.index')->with('info', 'Theme Marketplace is currently under construction.');
    }

    public function cancelRequest(VendorThemeRequest $themeRequest)
    {
        return redirect()->route('vendor.themes.index')->with('info', 'Theme Marketplace is currently under construction.');
    }

    public function saveDraft(Request $request, string $themeId)
    {
        return redirect()->route('vendor.themes.index')->with('info', 'Theme Marketplace is currently under construction.');
    }

    public function resetDraft(string $themeId)
    {
        return redirect()->route('vendor.themes.index')->with('info', 'Theme Marketplace is currently under construction.');
    }

    public function publish(string $themeId)
    {
        return redirect()->route('vendor.themes.index')->with('info', 'Theme Marketplace is currently under construction.');
    }
}
