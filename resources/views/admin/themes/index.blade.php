<x-layouts.admin title="Theme Marketplace Governance">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white rounded-2xl border border-zinc-200 p-6">
            <div>
                <h1 class="text-xl font-extrabold text-zinc-950">K71 Theme Marketplace — 3 Themes Per Category</h1>
                <p class="text-xs text-zinc-500 mt-1">Control Free vs Paid tiers, preview themes, and approve vendor access requests.</p>
            </div>
            <span class="px-3.5 py-1.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold">
                {{ $themes->count() }} Active Themes · {{ $pendingRequestsCount }} Pending Requests
            </span>
        </div>

        @foreach(['success' => 'bg-emerald-50 border-emerald-200 text-emerald-900', 'info' => 'bg-sky-50 border-sky-200 text-sky-900'] as $k => $cls)
            @if(session($k))
                <div class="rounded-xl border px-4 py-3 text-sm font-semibold {{ $cls }}">{{ session($k) }}</div>
            @endif
        @endforeach

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            @foreach($themes as $theme)
                <div class="bg-white rounded-2xl border border-zinc-200 p-5 space-y-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <span class="px-2.5 py-0.5 rounded-full bg-zinc-100 text-zinc-700 text-[10px] font-bold uppercase">{{ $theme->category }}</span>
                            <h2 class="text-base font-extrabold text-zinc-950 mt-1">{{ $theme->name }}</h2>
                            <p class="text-xs text-zinc-500 mt-0.5">{{ $theme->tagline }}</p>
                        </div>
                        <a href="{{ route('admin.themes.preview', $theme->theme_id) }}" target="_blank"
                           class="px-3 py-1.5 rounded-lg bg-zinc-900 text-white text-xs font-bold shrink-0">
                            Preview ↗
                        </a>
                    </div>

                    <form method="POST" action="{{ route('admin.themes.catalogue.update', $theme) }}" class="grid grid-cols-2 sm:grid-cols-3 gap-3 pt-3 border-t border-zinc-100 items-end">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-[11px] font-bold text-zinc-600 mb-1">Price (₹)</label>
                            <input type="number" name="price_inr" step="1" min="0" value="{{ (int) (($theme->price_paise ?? 0) / 100) }}"
                                   class="w-full px-3 py-1.5 rounded-lg border border-zinc-200 text-xs">
                        </div>
                        <label class="flex items-center gap-2 text-xs font-bold text-zinc-700 pb-2">
                            <input type="checkbox" name="is_free" value="1" {{ $theme->is_free ? 'checked' : '' }}>
                            Free (Instant Install)
                        </label>
                        <label class="flex items-center gap-2 text-xs font-bold text-zinc-700 pb-2">
                            <input type="checkbox" name="is_visible_in_catalogue" value="1" {{ $theme->is_visible_in_catalogue ? 'checked' : '' }}>
                            Visible in Catalog
                        </label>
                        <input type="hidden" name="is_available_for_request" value="1">
                        <input type="hidden" name="is_preview_enabled" value="1">
                        <button type="submit" class="col-span-2 sm:col-span-3 px-4 py-2 rounded-xl bg-zinc-950 text-white text-xs font-bold">
                            Save Pricing & Visibility
                        </button>
                    </form>
                </div>
            @endforeach
        </div>

        @if($recentRequests->isNotEmpty())
            <div class="bg-white rounded-2xl border border-zinc-200 p-5 space-y-3">
                <h2 class="text-sm font-extrabold text-zinc-950 uppercase tracking-wider">Recent Vendor Theme Requests</h2>
                <div class="divide-y divide-zinc-100">
                    @foreach($recentRequests as $req)
                        <div class="py-3 flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div>
                                <span class="font-bold text-zinc-900">{{ $req->vendor?->shop_name ?? 'Vendor #' . $req->vendor_id }}</span>
                                <span class="text-zinc-500">requested</span>
                                <span class="font-bold uppercase">{{ $req->theme_id }}</span>
                                <span class="ml-2 px-2 py-0.5 rounded bg-zinc-100">{{ $req->status }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                @if(!$req->isPaymentConfirmed() && in_array($req->status, ['requested', 'pending_review', 'payment_awaiting'], true))
                                    <form method="POST" action="{{ route('admin.themes.requests.confirm_payment', $req) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-sky-600 text-white font-bold">Confirm Payment</button>
                                    </form>
                                @endif
                                @if($req->isPaymentConfirmed() && $req->status !== 'access_granted')
                                    <form method="POST" action="{{ route('admin.themes.requests.grant', $req) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-bold">Grant Access</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-layouts.admin>
