<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorBusinessItem;
use App\Models\VendorPortfolioItem;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ThemeCmsController extends Controller
{
    public function portfolioIndex()
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor) return redirect()->route('vendor.register');

        $items = VendorPortfolioItem::where('vendor_id', $vendor->id)
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        return view('vendor.themes.cms_portfolio', compact('vendor', 'items'));
    }

    public function portfolioStore(Request $request)
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor) abort(403);

        $data = $request->validate([
            'title' => 'required|string|max:160',
            'category' => 'nullable|string|max:80',
            'client_name' => 'nullable|string|max:120',
            'year' => 'nullable|string|max:16',
            'summary' => 'nullable|string|max:320',
            'body' => 'nullable|string|max:5000',
            'cover_image' => 'nullable|url|max:500',
            'video_url' => 'nullable|url|max:500',
            'external_url' => 'nullable|url|max:500',
            'is_featured' => 'nullable|boolean',
            'is_published' => 'nullable|boolean',
        ]);

        $baseSlug = Str::slug($data['title']) ?: 'project';
        $slug = $baseSlug . '-' . substr(uniqid(), -4);

        VendorPortfolioItem::create([
            ...$data,
            'vendor_id' => $vendor->id,
            'slug' => $slug,
            'is_featured' => $request->boolean('is_featured'),
            'is_published' => $request->boolean('is_published', true),
        ]);

        return back()->with('success', 'Portfolio project saved.');
    }

    public function portfolioDestroy(VendorPortfolioItem $item)
    {
        $vendor = auth()->user()?->vendor;
        abort_unless($vendor && $item->vendor_id === $vendor->id, 403);
        $item->delete();

        return back()->with('success', 'Portfolio project removed.');
    }

    public function businessIndex()
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor) return redirect()->route('vendor.register');

        $items = VendorBusinessItem::where('vendor_id', $vendor->id)
            ->orderBy('type')
            ->orderBy('sort_order')
            ->get();

        return view('vendor.themes.cms_business', compact('vendor', 'items'));
    }

    public function businessStore(Request $request)
    {
        $vendor = auth()->user()?->vendor;
        if (!$vendor) abort(403);

        $data = $request->validate([
            'type' => 'required|in:service,team,testimonial,faq',
            'title' => 'required|string|max:160',
            'subtitle' => 'nullable|string|max:160',
            'description' => 'nullable|string|max:2000',
            'image_url' => 'nullable|url|max:500',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);

        VendorBusinessItem::create([
            ...$data,
            'vendor_id' => $vendor->id,
            'is_published' => true,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        return back()->with('success', 'Business content item added.');
    }

    public function businessDestroy(VendorBusinessItem $item)
    {
        $vendor = auth()->user()?->vendor;
        abort_unless($vendor && $item->vendor_id === $vendor->id, 403);
        $item->delete();

        return back()->with('success', 'Business item removed.');
    }
}
