<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StorefrontTheme;
use App\Models\VendorThemeEntitlement;
use App\Models\VendorThemeRequest;
use Illuminate\Http\Request;

class ThemeManagementController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.themes.under-construction');
    }

    public function updateTheme(Request $request, StorefrontTheme $theme)
    {
        return redirect()->route('admin.themes.index')->with('info', 'Theme Marketplace is currently under construction.');
    }

    public function destroyTheme(StorefrontTheme $theme)
    {
        return redirect()->route('admin.themes.index')->with('info', 'Theme Marketplace is currently under construction.');
    }

    public function previewTheme(Request $request, string $themeId)
    {
        return view('admin.themes.under-construction');
    }

    public function previewThemeFrame(Request $request, string $themeId)
    {
        return view('admin.themes.under-construction');
    }

    public function updateSettings(Request $request)
    {
        return redirect()->route('admin.themes.index')->with('info', 'Theme Marketplace is currently under construction.');
    }

    public function requests(Request $request)
    {
        return view('admin.themes.under-construction');
    }

    public function updateRequestStatus(Request $request, VendorThemeRequest $themeRequest)
    {
        return redirect()->route('admin.themes.index')->with('info', 'Theme Marketplace is currently under construction.');
    }

    public function confirmPayment(Request $request, VendorThemeRequest $themeRequest)
    {
        return redirect()->route('admin.themes.index')->with('info', 'Theme Marketplace is currently under construction.');
    }

    public function grantFromRequest(Request $request, VendorThemeRequest $themeRequest)
    {
        return redirect()->route('admin.themes.index')->with('info', 'Theme Marketplace is currently under construction.');
    }

    public function declineRequest(Request $request, VendorThemeRequest $themeRequest)
    {
        return redirect()->route('admin.themes.index')->with('info', 'Theme Marketplace is currently under construction.');
    }

    public function entitlements(Request $request)
    {
        return view('admin.themes.under-construction');
    }

    public function directGrant(Request $request)
    {
        return redirect()->route('admin.themes.index')->with('info', 'Theme Marketplace is currently under construction.');
    }

    public function revokeEntitlement(Request $request, VendorThemeEntitlement $entitlement)
    {
        return redirect()->route('admin.themes.index')->with('info', 'Theme Marketplace is currently under construction.');
    }

    public function auditLogs(Request $request)
    {
        return view('admin.themes.under-construction');
    }
}
