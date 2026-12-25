<x-layouts.public title="K71 Theme Marketplace — Original Storefronts, Portfolios & Business Sites" :fullWidth="true">
    <div class="min-h-screen bg-[#f6f6f4] text-[#0b0b0c] font-sans">
        {{-- Editorial Hero --}}
        <section class="relative overflow-hidden bg-[#0a0a0c] text-white border-b border-white/10">
            <div class="absolute inset-0 opacity-25 pointer-events-none"
                 style="background-image: radial-gradient(circle at 20% 20%, rgba(255,255,255,0.22), transparent 40%), radial-gradient(circle at 80% 70%, rgba(168,85,247,0.24), transparent 42%);"></div>
            <div class="relative max-w-7xl mx-auto px-5 sm:px-8 pt-16 pb-14 lg:pt-24 lg:pb-20">
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-10">
                    <div class="max-w-3xl">
                        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/15 text-[11px] font-bold uppercase tracking-[0.18em] text-stone-200 mb-6">
                            <span>K71 Theme Studio</span>
                            <span class="opacity-40">·</span>
                            <span>{{ $stats['total'] }} Live Themes</span>
                        </div>
                        <h1 class="text-4xl sm:text-6xl font-black tracking-[-0.04em] leading-[0.95]">
                            Original designs.<br>
                            <span class="font-serif italic font-normal text-stone-300">Built to convert.</span>
                        </h1>
                        <p class="mt-5 text-base sm:text-lg text-stone-300 max-w-2xl leading-relaxed">
                            Browse curated 3D WebGL experiences, editorial lookbooks, high-converting storefronts, and corporate sites—connected directly to real K71 products, carts, portfolios, and lead capture.
                        </p>
                        <div class="mt-8 flex flex-wrap gap-3">
                            <a href="#marketplace-grid" class="px-6 py-3.5 rounded-full bg-white text-black text-xs font-extrabold uppercase tracking-wider hover:bg-stone-200 transition">
                                Browse All Themes
                            </a>
                            <a href="{{ auth()->check() && auth()->user()->vendor ? route('vendor.themes.index') : route('vendor.register') }}"
                               class="px-6 py-3.5 rounded-full bg-white/10 border border-white/20 text-white text-xs font-extrabold uppercase tracking-wider hover:bg-white/20 transition">
                                {{ auth()->check() && auth()->user()->vendor ? 'Open Vendor Studio →' : 'Launch Your Store →' }}
                            </a>
                        </div>
                    </div>

                    {{-- Real DB Metrics (Zero Fabricated Numbers) --}}
                    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-2 gap-3 min-w-[260px]">
                        <div class="rounded-2xl bg-white/5 border border-white/10 p-4 backdrop-blur-sm">
                            <div class="text-2xl sm:text-3xl font-black">{{ $stats['total'] }}</div>
                            <div class="text-[11px] text-stone-400 uppercase tracking-wider mt-1">Total Themes</div>
                        </div>
                        <div class="rounded-2xl bg-white/5 border border-white/10 p-4 backdrop-blur-sm">
                            <div class="text-2xl sm:text-3xl font-black">{{ $stats['three_d'] }}</div>
                            <div class="text-[11px] text-stone-400 uppercase tracking-wider mt-1">3D WebGL</div>
                        </div>
                        <div class="rounded-2xl bg-white/5 border border-white/10 p-4 backdrop-blur-sm">
                            <div class="text-2xl sm:text-3xl font-black">{{ $stats['gsap'] }}</div>
                            <div class="text-[11px] text-stone-400 uppercase tracking-wider mt-1">GSAP Motion</div>
                        </div>
                        <div class="rounded-2xl bg-white/5 border border-white/10 p-4 backdrop-blur-sm">
                            <div class="text-2xl sm:text-3xl font-black">{{ $stats['subcategories'] }}</div>
                            <div class="text-[11px] text-stone-400 uppercase tracking-wider mt-1">Subcategories</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Three Primary Categories --}}
        <section class="max-w-7xl mx-auto px-5 sm:px-8 -mt-7 relative z-10">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($categories as $cat)
                    @php $isCatActive = $activeCategory === $cat->slug; @endphp
                    <a href="{{ route('themes.marketplace.category', $cat->slug) }}"
                       class="group rounded-2xl p-5 border transition shadow-sm {{ $isCatActive ? 'bg-[#0a0a0c] text-white border-[#0a0a0c]' : 'bg-white text-[#0b0b0c] border-stone-200 hover:border-stone-900' }}">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-xs font-bold uppercase tracking-widest {{ $isCatActive ? 'text-stone-400' : 'text-stone-500' }}">
                                    {{ $cat->icon }} {{ $cat->activeSubcategories->count() }} Subcategories
                                </div>
                                <h2 class="text-lg font-extrabold tracking-tight mt-1">{{ $cat->name }}</h2>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ $isCatActive ? 'bg-white text-black' : 'bg-stone-100 text-stone-800' }}">
                                {{ $categoryCounts[$cat->slug] ?? 0 }}
                            </span>
                        </div>
                        <p class="text-xs mt-2 leading-relaxed {{ $isCatActive ? 'text-stone-300' : 'text-stone-500' }}">{{ $cat->description }}</p>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Search & Faceted Filters --}}
        <section id="marketplace-grid" class="max-w-7xl mx-auto px-5 sm:px-8 py-10 space-y-6">
            <form method="GET" action="{{ route('themes.marketplace.index') }}" class="bg-white rounded-3xl border border-stone-200 p-4 sm:p-5 shadow-xs space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                    <input type="search" name="q" value="{{ $q }}" placeholder="Search themes, style, industry…"
                           class="lg:col-span-2 px-4 py-2.5 rounded-xl border border-stone-200 text-sm focus:outline-none focus:ring-2 focus:ring-black">
                    <select name="category" class="px-3 py-2.5 rounded-xl border border-stone-200 text-sm bg-white">
                        <option value="all">All Categories</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->slug }}" {{ $activeCategory === $c->slug ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                    <select name="capability" class="px-3 py-2.5 rounded-xl border border-stone-200 text-sm bg-white">
                        <option value="">All Capabilities</option>
                        <option value="three" {{ $capability === 'three' ? 'selected' : '' }}>Three.js 3D</option>
                        <option value="gsap" {{ $capability === 'gsap' ? 'selected' : '' }}>GSAP Scroll</option>
                        <option value="video" {{ $capability === 'video' ? 'selected' : '' }}>Video Hero</option>
                        <option value="canvas" {{ $capability === 'canvas' ? 'selected' : '' }}>Interactive Canvas</option>
                        <option value="configurator" {{ $capability === 'configurator' ? 'selected' : '' }}>Configurator / Try-On</option>
                    </select>
                    <select name="appearance" class="px-3 py-2.5 rounded-xl border border-stone-200 text-sm bg-white">
                        <option value="all">Light & Dark</option>
                        <option value="light" {{ $appearance === 'light' ? 'selected' : '' }}>Light</option>
                        <option value="dark" {{ $appearance === 'dark' ? 'selected' : '' }}>Dark</option>
                    </select>
                    <div class="flex gap-2">
                        <select name="sort" class="flex-1 px-3 py-2.5 rounded-xl border border-stone-200 text-sm bg-white">
                            <option value="featured" {{ $sort === 'featured' ? 'selected' : '' }}>Featured</option>
                            <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Newest</option>
                            <option value="name" {{ $sort === 'name' ? 'selected' : '' }}>A–Z</option>
                            <option value="price_low" {{ $sort === 'price_low' ? 'selected' : '' }}>Price: Low</option>
                        </select>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-black text-white text-xs font-extrabold uppercase tracking-wider shrink-0">Apply</button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-stone-100">
                    <a href="{{ route('themes.marketplace.index') }}" class="px-3 py-1 rounded-full text-[11px] font-bold {{ $activeCategory === 'all' && $q === '' ? 'bg-black text-white' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}">All ({{ $stats['total'] }})</a>
                    <a href="{{ route('themes.marketplace.index', ['source' => 'html_source']) }}" class="px-3 py-1 rounded-full text-[11px] font-bold {{ $sourceType === 'html_source' ? 'bg-black text-white' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}">Original Archive</a>
                    <a href="{{ route('themes.marketplace.index', ['source' => 'native']) }}" class="px-3 py-1 rounded-full text-[11px] font-bold {{ $sourceType === 'native' ? 'bg-black text-white' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}">Native Storefronts</a>
                    <a href="{{ route('themes.marketplace.index', ['pricing' => 'free']) }}" class="px-3 py-1 rounded-full text-[11px] font-bold {{ $pricing === 'free' ? 'bg-emerald-600 text-white' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}">Free</a>
                    <a href="{{ route('themes.marketplace.index', ['pricing' => 'paid']) }}" class="px-3 py-1 rounded-full text-[11px] font-bold {{ $pricing === 'paid' ? 'bg-amber-600 text-white' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}">Premium</a>
                    @if($subcategories->isNotEmpty())
                        <span class="text-stone-300 mx-1">|</span>
                        @foreach($subcategories->take(18) as $sub)
                            <a href="{{ route('themes.marketplace.category', [$activeCategory, $sub->slug]) }}"
                               class="px-3 py-1 rounded-full text-[11px] font-semibold {{ $activeSubcategory === $sub->slug ? 'bg-black text-white' : 'bg-stone-100 text-stone-600 hover:bg-stone-200' }}">
                                {{ $sub->name }}
                            </a>
                        @endforeach
                    @endif
                </div>
            </form>

            {{-- Results Header --}}
            <div class="flex items-center justify-between gap-4">
                <p class="text-sm text-stone-600">
                    Showing <strong class="text-black">{{ $themes->count() }}</strong> of <strong class="text-black">{{ $themes->total() }}</strong> themes
                    @if($activeSubcategory) in <strong>{{ ucwords(str_replace('-', ' ', $activeSubcategory)) }}</strong>@endif
                </p>
                @if($q !== '' || $activeCategory !== 'all' || $capability !== '' || $appearance !== 'all' || $sourceType !== 'all' || $pricing !== 'all')
                    <a href="{{ route('themes.marketplace.index') }}" class="text-xs font-bold underline text-stone-700 hover:text-black">Reset filters</a>
                @endif
            </div>

            {{-- Theme Cards Grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($themes as $theme)
                    @php
                        $caps = is_array($theme->capabilities) ? $theme->capabilities : [];
                        $hasThumb = !empty($theme->preview_thumbnail) && file_exists(public_path(ltrim($theme->preview_thumbnail, '/')));
                        $isDarkCard = ($theme->appearance === 'dark');
                    @endphp
                    <article class="group bg-white rounded-3xl border border-stone-200 overflow-hidden flex flex-col justify-between transition duration-300 hover:border-stone-900 hover:shadow-xl">
                        <div>
                            <a href="{{ route('themes.marketplace.show', $theme->slug) }}"
                               class="relative block aspect-[16/10] overflow-hidden {{ $isDarkCard ? 'bg-[#0b0b0e] text-white' : 'bg-[#ecebe6] text-[#111]' }}">
                                @if($hasThumb)
                                    <img src="{{ $theme->preview_thumbnail }}" alt="{{ $theme->name }}" loading="lazy"
                                         class="w-full h-full object-cover transition duration-700 group-hover:scale-105">
                                @else
                                    <div class="w-full h-full flex flex-col items-center justify-center p-6 text-center relative">
                                        <span class="text-[10px] font-bold uppercase tracking-[0.22em] opacity-60 mb-2">{{ $theme->visual_style ?: $theme->subcategory_label }}</span>
                                        <span class="text-xl sm:text-2xl font-black tracking-tight leading-tight line-clamp-2">{{ $theme->name }}</span>
                                        <span class="mt-3 px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $isDarkCard ? 'bg-white/10 text-white' : 'bg-black/8 text-black' }}">
                                            Interactive HTML Preview Available
                                        </span>
                                    </div>
                                @endif

                                <div class="absolute top-3 left-3 flex flex-wrap gap-1.5">
                                    @if($theme->is_featured)
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-black/80 text-white backdrop-blur-sm">Featured</span>
                                    @endif
                                    @if(in_array('three', $caps, true))
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-violet-600/90 text-white">3D</span>
                                    @endif
                                    @if(in_array('gsap', $caps, true))
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-sky-600/90 text-white">GSAP</span>
                                    @endif
                                </div>

                                <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider {{ $theme->is_free ? 'bg-emerald-500 text-white' : 'bg-amber-400 text-black' }}">
                                    {{ $theme->is_free ? 'Free' : $theme->formatted_price }}
                                </span>
                            </a>

                            <div class="p-5 space-y-2.5">
                                <div class="flex items-center justify-between gap-2 text-[11px] font-bold uppercase tracking-wider text-stone-500">
                                    <span class="truncate">{{ $theme->main_category_label }}</span>
                                    <span class="shrink-0 text-stone-400">{{ $theme->isHtmlSource() ? 'Source' : 'Native' }}</span>
                                </div>
                                <h3 class="text-base font-extrabold tracking-tight text-stone-950 line-clamp-1">
                                    <a href="{{ route('themes.marketplace.show', $theme->slug) }}" class="hover:underline">{{ $theme->name }}</a>
                                </h3>
                                <p class="text-xs text-stone-600 leading-relaxed line-clamp-2">{{ $theme->tagline }}</p>
                                <div class="flex flex-wrap gap-1.5 pt-1">
                                    <span class="px-2 py-0.5 rounded-md bg-stone-100 text-stone-700 text-[10px] font-semibold">{{ $theme->subcategory_label }}</span>
                                    @if($theme->is_experimental)
                                        <span class="px-2 py-0.5 rounded-md bg-purple-100 text-purple-800 text-[10px] font-semibold">Experimental</span>
                                    @endif
                                    @if(in_array('missing_assets', $caps, true))
                                        <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[10px] font-semibold">Asset Review</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="px-5 pb-5 pt-3 border-t border-stone-100 grid grid-cols-2 gap-2">
                            <a href="{{ route('themes.marketplace.preview_frame', $theme->slug) }}" target="_blank" rel="noopener"
                               class="inline-flex items-center justify-center px-3 py-2.5 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-900 text-xs font-bold transition">
                                Live Preview ↗
                            </a>
                            <a href="{{ route('themes.marketplace.show', $theme->slug) }}"
                               class="inline-flex items-center justify-center px-3 py-2.5 rounded-xl bg-black hover:bg-stone-800 text-white text-xs font-bold transition">
                                View Details
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full bg-white rounded-3xl border border-stone-200 p-12 text-center">
                        <p class="text-base font-bold text-stone-900">No themes matched your filters.</p>
                        <a href="{{ route('themes.marketplace.index') }}" class="inline-block mt-4 px-5 py-2.5 rounded-full bg-black text-white text-xs font-bold">Show All Themes</a>
                    </div>
                @endforelse
            </div>

            <div class="pt-4">
                {{ $themes->links() }}
            </div>
        </section>
    </div>
</x-layouts.public>
