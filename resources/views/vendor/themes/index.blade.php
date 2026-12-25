<x-layouts.vendor title="Theme Marketplace">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-8">
        {{-- Top Banner --}}
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-stone-950 via-stone-900 to-zinc-800 text-white p-6 sm:p-8 shadow-xl border border-stone-800">
            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-widest bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 mb-3">
                        ✦ K71 Studio Theme Marketplace · {{ $totalLiveThemes }} Active Themes
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white">
                        Category-Curated Flagship Themes
                    </h1>
                    <p class="mt-2 text-sm text-stone-300 leading-relaxed">
                        Built 3 themes per category cleanly—preview with sample studio photography or your real catalog, customize your lookbook settings, and publish live in one click without touching your default Store Design presets.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <div class="px-4 py-3 rounded-2xl bg-white/10 border border-white/15 backdrop-blur-sm">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-stone-300">Active On Store</div>
                        <div class="text-base font-black text-white mt-0.5 uppercase">{{ $activeThemeId }}</div>
                    </div>
                    <a href="{{ route('themes.marketplace.index') }}" target="_blank"
                       class="px-4 py-3 rounded-2xl bg-white/10 border border-white/20 text-white text-xs font-extrabold uppercase tracking-wider hover:bg-white/20 transition">
                        Public Marketplace ↗
                    </a>
                    <a href="{{ route('vendor.themes.cms.portfolio') }}"
                       class="px-4 py-3 rounded-2xl bg-white/10 border border-white/20 text-white text-xs font-extrabold uppercase tracking-wider hover:bg-white/20 transition">
                        Portfolio CMS
                    </a>
                    <a href="{{ route('vendor.themes.cms.business') }}"
                       class="px-4 py-3 rounded-2xl bg-white/10 border border-white/20 text-white text-xs font-extrabold uppercase tracking-wider hover:bg-white/20 transition">
                        Services CMS
                    </a>
                    <a href="{{ $vendor->storefront_url }}" target="_blank"
                       class="px-5 py-3 rounded-2xl bg-white text-stone-950 text-xs font-extrabold uppercase tracking-wider hover:bg-stone-100 transition">
                        Visit Storefront ↗
                    </a>
                </div>
            </div>
        </div>

        {{-- Alerts --}}
        @foreach(['success' => 'bg-emerald-50 border-emerald-200 text-emerald-900', 'error' => 'bg-rose-50 border-rose-200 text-rose-900', 'info' => 'bg-sky-50 border-sky-200 text-sky-900'] as $k => $cls)
            @if(session($k))
                <div class="rounded-2xl border px-4 py-3 text-sm font-semibold {{ $cls }}">{{ session($k) }}</div>
            @endif
        @endforeach

        {{-- Filter & Category Pills --}}
        <form method="GET" action="{{ route('vendor.themes.index') }}" class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('vendor.themes.index', ['category' => 'all', 'q' => $search]) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $activeCategory === 'all' ? 'bg-stone-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    All Categories
                </a>
                @foreach($allCategories as $cSlug => $cLabel)
                    <a href="{{ route('vendor.themes.index', ['category' => $cSlug, 'q' => $search]) }}"
                       class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $activeCategory === $cSlug ? 'bg-stone-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                        {{ $cLabel }}
                    </a>
                @endforeach
            </div>

            <div class="flex items-center gap-2">
                <input type="search" name="q" value="{{ $search }}" placeholder="Search themes..."
                       class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-900 w-48 focus:outline-none focus:ring-2 focus:ring-stone-900">
                <input type="hidden" name="category" value="{{ $activeCategory }}">
                <button type="submit" class="px-4 py-2 rounded-xl bg-stone-900 text-white text-xs font-bold">Filter</button>
            </div>
        </form>

        {{-- 3-Per-Category Shelves --}}
        <div class="space-y-10">
            @foreach($shelves as $slug => $shelf)
                <section class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3">
                        <div>
                            <h2 class="text-lg font-extrabold text-slate-900 tracking-tight">{{ $shelf['label'] }}</h2>
                            <p class="text-xs text-slate-500">
                                {{ $shelf['active_count'] }} of {{ $shelf['target_count'] }} studio themes published in this category
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-[11px] font-bold {{ $shelf['active_count'] > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                            {{ $shelf['active_count'] }}/{{ $shelf['target_count'] }} Live
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach($shelf['themes'] as $theme)
                            @php
                                $tid = $theme['id'];
                                $isActive = !empty($theme['is_active']);
                                $isEntitled = !empty($theme['is_entitled']);
                                $isFree = !empty($theme['is_free']);
                                $openReq = $theme['open_request'] ?? null;
                            @endphp
                            <article class="bg-white rounded-3xl border {{ $isActive ? 'border-emerald-500 ring-2 ring-emerald-500/20' : 'border-slate-200' }} overflow-hidden shadow-sm flex flex-col justify-between transition hover:shadow-md">
                                <div>
                                    {{-- Preview Image Stage --}}
                                    <div class="relative aspect-[16/10] bg-stone-900 overflow-hidden group">
                                        @if(!empty($theme['preview_thumbnail']) && file_exists(public_path(ltrim($theme['preview_thumbnail'], '/'))))
                                            <img src="{{ $theme['preview_thumbnail'] }}" alt="{{ $theme['name'] }}" class="w-full h-full object-cover transition duration-500 group-hover:scale-105">
                                        @else
                                            <div class="w-full h-full flex flex-col items-center justify-center p-4 text-center {{ $tid === 'thejealous' ? 'bg-zinc-950 text-white' : ($tid === 'scarf' ? 'bg-orange-500 text-white' : 'bg-[#FAF9F7] text-stone-900') }}">
                                                <span class="text-xs font-extrabold uppercase tracking-widest">{{ $theme['name'] }}</span>
                                                <span class="text-[10px] opacity-75 mt-1">{{ $theme['tagline'] }}</span>
                                            </div>
                                        @endif

                                        <div class="absolute top-3 left-3 flex flex-wrap gap-1.5">
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-black/75 text-white backdrop-blur-sm">
                                                Slot {{ $theme['category_slot'] ?? 1 }}/{{ $targetPerCategory }}
                                            </span>
                                            @if($isActive)
                                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-emerald-500 text-white">
                                                    ✓ Active Now
                                                </span>
                                            @endif
                                        </div>

                                        <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider {{ $isFree ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">
                                            {{ $theme['formatted_price'] ?? 'Included' }}
                                        </span>
                                    </div>

                                    {{-- Metadata --}}
                                    <div class="p-5 space-y-3">
                                        <div>
                                            <h3 class="text-base font-extrabold text-slate-900">{{ $theme['name'] }}</h3>
                                            <p class="mt-1 text-xs text-slate-600 leading-relaxed">{{ $theme['tagline'] }}</p>
                                        </div>

                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach(array_slice($theme['design_attributes'] ?? [], 0, 4) as $attr)
                                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-[10px] font-semibold">
                                                    {{ $attr }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                {{-- Actions Footer --}}
                                <div class="px-5 pb-5 pt-3 border-t border-slate-100 space-y-2.5">
                                    <div class="grid grid-cols-2 gap-2">
                                        <a href="{{ route('vendor.themes.preview_frame', ['themeId' => $tid, 'mode' => 'live']) }}"
                                           target="_blank"
                                           rel="noopener"
                                           class="inline-flex items-center justify-center px-3 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-900 text-xs font-bold transition">
                                            👁 Live Preview ↗
                                        </a>
                                        @if($isEntitled)
                                            <a href="{{ route('vendor.themes.customize', $tid) }}"
                                               class="inline-flex items-center justify-center px-3 py-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-900 text-xs font-bold transition">
                                                ⚙ Customize
                                            </a>
                                        @else
                                            <form method="POST" action="{{ route('vendor.themes.request', $tid) }}">
                                                @csrf
                                                <button type="submit" class="w-full px-3 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition">
                                                    Unlock Theme
                                                </button>
                                            </form>
                                        @endif
                                    </div>

                                    @if($isEntitled)
                                        <form method="POST" action="{{ route('vendor.themes.publish', $tid) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="w-full px-4 py-2.5 rounded-xl text-xs font-extrabold uppercase tracking-wider transition {{ $isActive ? 'bg-emerald-600 text-white' : 'bg-stone-900 hover:bg-stone-800 text-white' }}">
                                                {{ $isActive ? '✓ Live On Your Storefront (Re-sync)' : 'Install & Activate Live' }}
                                            </button>
                                        </form>
                                    @elseif($openReq)
                                        <div class="px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 text-[11px] font-semibold text-amber-900 flex items-center justify-between">
                                            <span>Request Pending ({{ $openReq->reference_code }})</span>
                                            <form method="POST" action="{{ route('vendor.themes.request.cancel', $openReq) }}">
                                                @csrf
                                                <button type="submit" class="underline text-rose-700 font-bold">Cancel</button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            </article>
                        @endforeach

                        {{-- Remaining Upcoming Slots (Completing 3-Theme Category Roadmap) --}}
                        @for($slot = $shelf['active_count'] + 1; $slot <= $shelf['target_count']; $slot++)
                            <div class="rounded-3xl border border-dashed border-slate-300 bg-slate-50/70 p-6 flex flex-col items-center justify-center text-center min-h-[260px]">
                                <span class="px-3 py-1 rounded-full bg-white border border-slate-200 text-[10px] font-bold uppercase tracking-widest text-slate-500 mb-3">
                                    Slot {{ $slot }} of {{ $shelf['target_count'] }}
                                </span>
                                <h3 class="text-sm font-extrabold text-slate-700">Upcoming {{ $shelf['label'] }} Theme</h3>
                                <p class="mt-1.5 text-xs text-slate-500 max-w-[230px]">
                                    Planned bespoke storefront architecture for this category slot.
                                </p>
                            </div>
                        @endfor
                    </div>
                </section>
            @endforeach

            {{-- Original HTML Archive Designs (70 Distinct Source Themes) --}}
            @if(isset($htmlSourceThemes) && $htmlSourceThemes->isNotEmpty())
                <section class="space-y-4 pt-6 border-t border-slate-200">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Original Archive Designs ({{ $htmlSourceThemes->count() }})</h2>
                            <p class="text-xs text-slate-500">Preserved HTML, Three.js 3D, GSAP &amp; interactive storefront experiences connected to K71 commerce, portfolio &amp; business modules.</p>
                        </div>
                        <a href="{{ route('themes.marketplace.index', ['source' => 'html_source']) }}" target="_blank" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">Filter &amp; Browse All ↗</a>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                        @foreach($htmlSourceThemes as $ht)
                            @php
                                $hActive = ($activeThemeId === $ht->theme_id);
                                $hEntitled = $ht->is_free || (($entitlements[$ht->theme_id]->status ?? null) === 'granted');
                            @endphp
                            <article class="bg-white rounded-3xl border {{ $hActive ? 'border-emerald-500 ring-2 ring-emerald-500/20' : 'border-slate-200' }} p-5 flex flex-col justify-between gap-4 hover:shadow-md transition">
                                <div class="space-y-2">
                                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                                        <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold uppercase">{{ $ht->main_category_label }}</span>
                                        <span class="px-2.5 py-0.5 rounded-full {{ $ht->is_free ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }} text-[10px] font-bold uppercase">{{ $ht->is_free ? 'Free' : $ht->formatted_price }}</span>
                                    </div>
                                    <h3 class="text-base font-extrabold text-slate-900 line-clamp-1">{{ $ht->name }}</h3>
                                    <p class="text-xs text-slate-600 line-clamp-2">{{ $ht->tagline }}</p>
                                    <div class="flex flex-wrap gap-1 pt-1">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">{{ $ht->subcategory_label }}</span>
                                        @if(in_array('three', $ht->capabilities ?? [], true))<span class="px-2 py-0.5 rounded bg-violet-100 text-violet-800 text-[10px] font-bold">3D</span>@endif
                                        @if(in_array('gsap', $ht->capabilities ?? [], true))<span class="px-2 py-0.5 rounded bg-sky-100 text-sky-800 text-[10px] font-bold">GSAP</span>@endif
                                        @if(in_array('missing_assets', $ht->capabilities ?? [], true))<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">Asset Flag</span>@endif
                                    </div>
                                </div>
                                <div class="space-y-2 pt-3 border-t border-slate-100">
                                    <div class="grid grid-cols-2 gap-2">
                                        <a href="{{ route('themes.marketplace.show', $ht->slug) }}" target="_blank" class="inline-flex items-center justify-center px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-900 text-xs font-bold">Preview ↗</a>
                                        @if($hEntitled)
                                            <a href="{{ route('vendor.themes.customize', $ht->theme_id) }}" class="inline-flex items-center justify-center px-3 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-900 text-xs font-bold">Customize</a>
                                        @else
                                            <form method="POST" action="{{ route('vendor.themes.request', $ht->theme_id) }}">
                                                @csrf
                                                <button type="submit" class="w-full px-3 py-2 rounded-xl bg-amber-500 text-white text-xs font-bold">Unlock</button>
                                            </form>
                                        @endif
                                    </div>
                                    @if($hEntitled)
                                        <form method="POST" action="{{ route('vendor.themes.publish', $ht->theme_id) }}">
                                            @csrf
                                            <button type="submit" class="w-full px-3 py-2 rounded-xl text-xs font-extrabold uppercase tracking-wider {{ $hActive ? 'bg-emerald-600 text-white' : 'bg-stone-900 text-white hover:bg-stone-800' }}">
                                                {{ $hActive ? '✓ Live On Storefront' : 'Publish Live' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-layouts.vendor>
