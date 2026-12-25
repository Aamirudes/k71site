<x-layouts.admin title="Theme Marketplace Command Center">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-white rounded-2xl border border-zinc-200 p-6">
            <div>
                <h1 class="text-2xl font-extrabold text-zinc-950">K71 Theme Marketplace Governance</h1>
                <p class="text-xs text-zinc-500 mt-1">Manage all native &amp; imported HTML themes, dynamic categories, ZIP imports, pricing, entitlements, and source mappings.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('themes.marketplace.index') }}" target="_blank" class="px-4 py-2 rounded-xl bg-zinc-100 hover:bg-zinc-200 text-zinc-900 text-xs font-bold">Public Marketplace ↗</a>
            </div>
        </div>

        {{-- Real Database Metrics --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3">
            @foreach([
                ['Total Themes', $metrics['total_themes']],
                ['Native Blade', $metrics['native_themes']],
                ['HTML Archive', $metrics['html_themes']],
                ['Source Files', $metrics['source_files'] . ' (' . $metrics['duplicates'] . ' dup)'],
                ['Asset Flags', $metrics['flagged_assets']],
                ['Live Stores', $metrics['live_stores']],
            ] as [$lbl, $val])
                <div class="bg-white rounded-2xl border border-zinc-200 p-4">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-zinc-500">{{ $lbl }}</div>
                    <div class="text-lg font-black text-zinc-950 mt-1">{{ $val }}</div>
                </div>
            @endforeach
        </div>

        @foreach(['success' => 'bg-emerald-50 border-emerald-200 text-emerald-900', 'error' => 'bg-rose-50 border-rose-200 text-rose-900', 'info' => 'bg-sky-50 border-sky-200 text-sky-900'] as $k => $cls)
            @if(session($k))
                <div class="rounded-xl border px-4 py-3 text-sm font-semibold {{ $cls }}">{{ session($k) }}</div>
            @endif
        @endforeach

        {{-- Tabs --}}
        <div class="flex flex-wrap gap-2 bg-white p-2 rounded-2xl border border-zinc-200">
            @foreach([
                'catalogue' => 'Catalogue (' . $metrics['total_themes'] . ')',
                'categories' => 'Categories (' . $categories->count() . ')',
                'imports' => 'ZIP Import & Source Map (' . $metrics['source_files'] . ')',
                'requests' => 'Requests (' . $metrics['pending_requests'] . ')',
                'entitlements' => 'Entitlements (' . $metrics['entitlements'] . ')',
                'audit' => 'Audit & Settings',
            ] as $tabKey => $tabLabel)
                <a href="{{ route('admin.themes.index', ['tab' => $tabKey]) }}"
                   class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $activeTab === $tabKey ? 'bg-zinc-950 text-white' : 'text-zinc-600 hover:bg-zinc-100' }}">
                    {{ $tabLabel }}
                </a>
            @endforeach
        </div>

        {{-- TAB 1: CATALOGUE --}}
        @if($activeTab === 'catalogue')
            <form method="GET" action="{{ route('admin.themes.index') }}" class="flex flex-wrap gap-2 bg-white p-4 rounded-2xl border border-zinc-200">
                <input type="hidden" name="tab" value="catalogue">
                <input type="search" name="q" value="{{ $search }}" placeholder="Search theme name, ID, file…" class="flex-1 min-w-[200px] px-3.5 py-2 rounded-xl border border-zinc-200 text-xs">
                <select name="source" class="px-3 py-2 rounded-xl border border-zinc-200 text-xs bg-white">
                    <option value="all">All Sources</option>
                    <option value="native" {{ $sourceFilter === 'native' ? 'selected' : '' }}>Native Blade</option>
                    <option value="html_source" {{ $sourceFilter === 'html_source' ? 'selected' : '' }}>HTML Archive</option>
                </select>
                <select name="main_category" class="px-3 py-2 rounded-xl border border-zinc-200 text-xs bg-white">
                    <option value="all">All Main Categories</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->slug }}" {{ $catFilter === $c->slug ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-4 py-2 rounded-xl bg-zinc-950 text-white text-xs font-bold">Filter</button>
            </form>

            <form method="POST" action="{{ route('admin.themes.bulk_update') }}" class="space-y-4">
                @csrf
                <div class="flex flex-wrap items-center gap-2 bg-zinc-900 text-white px-4 py-2.5 rounded-2xl text-xs">
                    <span class="font-bold">Bulk Action:</span>
                    <select name="bulk_action" class="px-2.5 py-1.5 rounded-lg bg-zinc-800 border border-zinc-700 text-white text-xs">
                        <option value="publish">Publish Selected</option>
                        <option value="unpublish">Hide Selected</option>
                        <option value="feature">Feature Selected</option>
                        <option value="unfeature">Unfeature Selected</option>
                        <option value="make_free">Mark Free</option>
                        <option value="disable">Disable Selected</option>
                    </select>
                    <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-white text-black font-bold">Apply</button>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    @foreach($themes as $theme)
                        <div class="bg-white rounded-2xl border border-zinc-200 p-4 space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <label class="flex items-start gap-2.5 min-w-0">
                                    <input type="checkbox" name="theme_ids[]" value="{{ $theme->id }}" class="mt-1">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap gap-1.5 mb-1">
                                            <span class="px-2 py-0.5 rounded bg-zinc-100 text-zinc-700 text-[10px] font-bold uppercase">{{ $theme->main_category_label }}</span>
                                            <span class="px-2 py-0.5 rounded {{ $theme->isHtmlSource() ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800' }} text-[10px] font-bold uppercase">{{ $theme->source_type }}</span>
                                            @if($theme->is_experimental)<span class="px-2 py-0.5 rounded bg-purple-100 text-purple-800 text-[10px] font-bold">Experimental</span>@endif
                                            @if($theme->is_disabled)<span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 text-[10px] font-bold">Disabled</span>@endif
                                        </div>
                                        <h2 class="text-sm font-extrabold text-zinc-950 truncate">{{ $theme->name }}</h2>
                                        <p class="text-[11px] text-zinc-500 line-clamp-1">{{ $theme->source_filename ?: $theme->theme_id }} · v{{ $theme->version }}</p>
                                    </div>
                                </label>
                                <a href="{{ route('admin.themes.preview', $theme->theme_id) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-zinc-900 text-white text-[11px] font-bold shrink-0">Preview ↗</a>
                            </div>

                            <form method="POST" action="{{ route('admin.themes.catalogue.update', $theme) }}" enctype="multipart/form-data" class="grid grid-cols-2 sm:grid-cols-3 gap-2 pt-2 border-t border-zinc-100 text-xs">
                                @csrf @method('PUT')
                                <input type="text" name="name" value="{{ $theme->name }}" class="col-span-2 sm:col-span-2 px-2.5 py-1.5 rounded-lg border border-zinc-200 text-xs" placeholder="Theme name">
                                <input type="number" name="price_inr" min="0" value="{{ (int) (($theme->price_paise ?? 0) / 100) }}" class="px-2.5 py-1.5 rounded-lg border border-zinc-200 text-xs" placeholder="Price ₹">
                                <select name="main_category_slug" class="px-2.5 py-1.5 rounded-lg border border-zinc-200 text-xs bg-white">
                                    @foreach($categories as $c)
                                        <option value="{{ $c->slug }}" {{ $theme->main_category_slug === $c->slug ? 'selected' : '' }}>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="subcategory_slug" value="{{ $theme->subcategory_slug }}" class="px-2.5 py-1.5 rounded-lg border border-zinc-200 text-xs" placeholder="Subcategory slug">
                                <input type="text" name="version" value="{{ $theme->version }}" class="px-2.5 py-1.5 rounded-lg border border-zinc-200 text-xs" placeholder="1.0.0">
                                <div class="col-span-2 sm:col-span-3 flex flex-wrap gap-3 text-[11px] font-semibold">
                                    <label class="flex items-center gap-1"><input type="checkbox" name="is_free" value="1" {{ $theme->is_free ? 'checked' : '' }}> Free</label>
                                    <label class="flex items-center gap-1"><input type="checkbox" name="is_visible_in_catalogue" value="1" {{ $theme->is_visible_in_catalogue ? 'checked' : '' }}> Visible</label>
                                    <label class="flex items-center gap-1"><input type="checkbox" name="is_featured" value="1" {{ $theme->is_featured ? 'checked' : '' }}> Featured</label>
                                    <label class="flex items-center gap-1"><input type="checkbox" name="is_experimental" value="1" {{ $theme->is_experimental ? 'checked' : '' }}> Experimental</label>
                                    <label class="flex items-center gap-1"><input type="checkbox" name="is_disabled" value="1" {{ $theme->is_disabled ? 'checked' : '' }}> Disabled</label>
                                </div>
                                <input type="hidden" name="is_available_for_request" value="1">
                                <input type="hidden" name="is_preview_enabled" value="1">
                                <button type="submit" class="col-span-2 sm:col-span-3 px-3 py-1.5 rounded-lg bg-zinc-950 text-white text-[11px] font-bold">Save Theme Settings</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </form>
            <div>{{ $themes->links() }}</div>
        @endif

        {{-- TAB 2: CATEGORIES & SUBCATEGORIES --}}
        @if($activeTab === 'categories')
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <form method="POST" action="{{ route('admin.themes.categories.store') }}" class="bg-white rounded-2xl border border-zinc-200 p-5 space-y-3">
                    @csrf
                    <h2 class="text-sm font-extrabold">Add Main Category</h2>
                    <div class="grid grid-cols-3 gap-2">
                        <input name="name" required placeholder="Category Name" class="col-span-2 px-3 py-2 rounded-xl border border-zinc-200 text-xs">
                        <input name="icon" placeholder="Icon ✦" class="px-3 py-2 rounded-xl border border-zinc-200 text-xs">
                    </div>
                    <input name="description" placeholder="Short description" class="w-full px-3 py-2 rounded-xl border border-zinc-200 text-xs">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-zinc-950 text-white text-xs font-bold">Create Main Category</button>
                </form>

                <form method="POST" action="{{ route('admin.themes.subcategories.store') }}" class="bg-white rounded-2xl border border-zinc-200 p-5 space-y-3">
                    @csrf
                    <h2 class="text-sm font-extrabold">Add Subcategory</h2>
                    <select name="category_id" required class="w-full px-3 py-2 rounded-xl border border-zinc-200 text-xs bg-white">
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                    <div class="grid grid-cols-2 gap-2">
                        <input name="name" required placeholder="Subcategory Name" class="px-3 py-2 rounded-xl border border-zinc-200 text-xs">
                        <input name="group_label" placeholder="Group (optional)" class="px-3 py-2 rounded-xl border border-zinc-200 text-xs">
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-zinc-950 text-white text-xs font-bold">Create Subcategory</button>
                </form>
            </div>

            <div class="space-y-4">
                @foreach($categories as $cat)
                    <div class="bg-white rounded-2xl border border-zinc-200 p-5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-base font-extrabold">{{ $cat->icon }} {{ $cat->name }} <span class="text-xs font-normal text-zinc-500">({{ $cat->subcategories->count() }} subcategories)</span></h3>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $cat->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-zinc-100 text-zinc-500' }}">{{ $cat->is_active ? 'Active' : 'Disabled' }}</span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @foreach($cat->subcategories as $sub)
                                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-zinc-100 text-xs font-semibold">
                                    <span>{{ $sub->name }}</span>
                                    <form method="POST" action="{{ route('admin.themes.subcategories.destroy', $sub) }}" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-rose-600 font-bold" title="Delete">×</button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- TAB 3: ZIP IMPORTER & SOURCE-TO-THEME MAPPING --}}
        @if($activeTab === 'imports')
            <form method="POST" action="{{ route('admin.themes.import') }}" enctype="multipart/form-data" class="bg-white rounded-2xl border border-zinc-200 p-5 space-y-3">
                @csrf
                <h2 class="text-sm font-extrabold">Secure ZIP Theme Importer</h2>
                <p class="text-xs text-zinc-500">Validates file types, blocks path traversal &amp; PHP/executables, detects SHA-256 duplicates, scans dependencies, and imports as <strong>QA Pending</strong> before publishing.</p>
                <div class="flex flex-wrap gap-3 items-center">
                    <input type="file" name="theme_zip" accept=".zip" required class="text-xs">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-xs font-bold">Scan &amp; Import ZIP</button>
                </div>
            </form>

            <div class="bg-white rounded-2xl border border-zinc-200 overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-zinc-50 text-zinc-500 uppercase text-[10px]">
                        <tr>
                            <th class="p-3">Source File</th>
                            <th class="p-3">Mapped Theme</th>
                            <th class="p-3">Status</th>
                            <th class="p-3">Category</th>
                            <th class="p-3">Flags</th>
                            <th class="p-3">SHA-256</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach($sourceImports as $imp)
                            <tr>
                                <td class="p-3 font-mono text-[11px]">{{ $imp->source_filename }}</td>
                                <td class="p-3 font-bold">{{ $imp->theme_id ?: ('→ dup of ' . $imp->duplicate_of_filename) }}</td>
                                <td class="p-3">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $imp->status === 'converted' ? 'bg-emerald-100 text-emerald-800' : ($imp->status === 'duplicate' ? 'bg-zinc-100 text-zinc-600' : 'bg-amber-100 text-amber-800') }}">{{ $imp->status }}</span>
                                </td>
                                <td class="p-3 text-zinc-600">{{ $imp->assigned_main_category ? $imp->assigned_main_category . ' / ' . $imp->assigned_subcategory : '—' }}</td>
                                <td class="p-3 space-x-1">
                                    @if($imp->has_threejs)<span class="px-1.5 py-0.5 rounded bg-violet-100 text-violet-800 text-[9px] font-bold">3D</span>@endif
                                    @if($imp->has_gsap)<span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 text-[9px] font-bold">GSAP</span>@endif
                                    @if($imp->has_video)<span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 text-[9px] font-bold">VID</span>@endif
                                    @if(!empty($imp->relative_asset_refs))<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-bold">REL:{{ count($imp->relative_asset_refs) }}</span>@endif
                                </td>
                                <td class="p-3 font-mono text-[10px] text-zinc-400">{{ substr($imp->sha256, 0, 12) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        {{-- TAB 4: REQUESTS --}}
        @if($activeTab === 'requests')
            <div class="bg-white rounded-2xl border border-zinc-200 p-5 space-y-3">
                <h2 class="text-sm font-extrabold uppercase tracking-wider">Vendor Theme Requests</h2>
                <div class="divide-y divide-zinc-100">
                    @forelse($recentRequests as $req)
                        <div class="py-3 flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div>
                                <span class="font-bold">{{ $req->vendor?->shop_name ?? 'Vendor #' . $req->vendor_id }}</span>
                                <span class="text-zinc-500">requested</span>
                                <span class="font-bold uppercase">{{ $req->theme_id }}</span>
                                <span class="ml-2 px-2 py-0.5 rounded bg-zinc-100">{{ $req->status }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                @if(!$req->isPaymentConfirmed() && in_array($req->status, ['requested', 'pending_review', 'payment_awaiting'], true))
                                    <form method="POST" action="{{ route('admin.themes.requests.confirm_payment', $req) }}">@csrf<button class="px-3 py-1.5 rounded-lg bg-sky-600 text-white font-bold">Confirm Payment</button></form>
                                @endif
                                @if($req->isPaymentConfirmed() && $req->status !== 'access_granted')
                                    <form method="POST" action="{{ route('admin.themes.requests.grant', $req) }}">@csrf<button class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-bold">Grant Access</button></form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-zinc-500 py-4">No theme requests yet.</p>
                    @endforelse
                </div>
            </div>
        @endif

        {{-- TAB 5: ENTITLEMENTS --}}
        @if($activeTab === 'entitlements')
            <form method="POST" action="{{ route('admin.themes.entitlements.direct_grant') }}" class="bg-white rounded-2xl border border-zinc-200 p-5 flex flex-wrap gap-2 items-end">
                @csrf
                <div>
                    <label class="block text-[10px] font-bold text-zinc-500 mb-1">Vendor</label>
                    <select name="vendor_id" class="px-3 py-2 rounded-xl border border-zinc-200 text-xs bg-white">
                        @foreach($vendorsList as $v)
                            <option value="{{ $v->id }}">{{ $v->shop_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-zinc-500 mb-1">Theme ID</label>
                    <input name="theme_id" required placeholder="odaline" class="px-3 py-2 rounded-xl border border-zinc-200 text-xs">
                </div>
                <button type="submit" class="px-4 py-2 rounded-xl bg-zinc-950 text-white text-xs font-bold">Direct Grant</button>
            </form>
            <div class="bg-white rounded-2xl border border-zinc-200 p-5 divide-y divide-zinc-100">
                @forelse($entitlementsList as $ent)
                    <div class="py-2.5 flex items-center justify-between text-xs">
                        <div><strong>{{ $ent->vendor?->shop_name }}</strong> → <span class="font-mono">{{ $ent->theme_id }}</span> <span class="ml-2 px-2 py-0.5 rounded bg-zinc-100">{{ $ent->status }}</span></div>
                        @if($ent->status === 'granted')
                            <form method="POST" action="{{ route('admin.themes.entitlements.revoke', $ent) }}">@csrf<button class="text-rose-600 font-bold">Revoke</button></form>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-zinc-500 py-4">No explicit entitlements recorded yet.</p>
                @endforelse
            </div>
        @endif

        {{-- TAB 6: AUDIT & SETTINGS --}}
        @if($activeTab === 'audit')
            <form method="POST" action="{{ route('admin.themes.settings.update') }}" class="bg-white rounded-2xl border border-zinc-200 p-5 grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                @csrf
                <div>
                    <label class="block text-[10px] font-bold text-zinc-500 mb-1">Admin WhatsApp Number</label>
                    <input name="whatsapp_number" value="{{ $whatsappNumber }}" placeholder="919876543210" class="w-full px-3 py-2 rounded-xl border border-zinc-200 text-xs">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-zinc-500 mb-1">Revocation Policy</label>
                    <select name="revocation_policy" class="w-full px-3 py-2 rounded-xl border border-zinc-200 text-xs bg-white">
                        <option value="fallback_to_velora" {{ $revocationPolicy === 'fallback_to_velora' ? 'selected' : '' }}>Fallback to Velora</option>
                        <option value="keep_live_flagged" {{ $revocationPolicy === 'keep_live_flagged' ? 'selected' : '' }}>Keep Live (Flagged)</option>
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 rounded-xl bg-zinc-950 text-white text-xs font-bold">Save Settings</button>
            </form>
            <div class="bg-white rounded-2xl border border-zinc-200 p-5 space-y-2">
                <h2 class="text-sm font-extrabold">Recent Theme Audit Logs</h2>
                @forelse($auditLogs as $log)
                    <div class="text-xs py-1.5 border-b border-zinc-100 flex justify-between gap-2">
                        <span><strong>{{ $log->action }}</strong> · {{ $log->theme_id }} <span class="text-zinc-400">({{ $log->notes }})</span></span>
                        <span class="text-zinc-400 shrink-0">{{ $log->created_at?->format('d M, H:i') }}</span>
                    </div>
                @empty
                    <p class="text-xs text-zinc-500">No audit events recorded yet.</p>
                @endforelse
            </div>
        @endif
    </div>
</x-layouts.admin>
