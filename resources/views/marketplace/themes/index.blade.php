<x-layouts.public title="K71 Theme Marketplace — Editorial Portfolios, Storefronts & Corporate Systems" :fullWidth="true">
    @push('head')
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
        <style>
            .k71-mkt { font-family: 'Space Grotesk', Inter, system-ui, sans-serif; }
            .k71-serif { font-family: 'Instrument Serif', Georgia, serif; }
            .k71-card-img { transition: transform .65s cubic-bezier(.22, 1, .36, 1); }
            .k71-theme-card:hover .k71-card-img { transform: scale(1.035); }
        </style>
    @endpush

    <div class="k71-mkt min-h-screen bg-[#F5F4EF] text-[#0D0D0E]">
        {{-- Architectural Top Navigation --}}
        <header class="border-b border-black/15 bg-[#F5F4EF]/90 backdrop-blur-md sticky top-0 z-40">
            <div class="max-w-[1440px] mx-auto px-5 sm:px-10 h-16 flex items-center justify-between gap-4">
                <div class="flex items-center gap-6">
                    <a href="{{ route('themes.marketplace.index') }}" class="text-lg font-bold tracking-[-0.03em] flex items-center gap-2">
                        <span class="w-2.5 h-2.5 bg-black inline-block"></span>
                        <span>K71 MARKETPLACE</span>
                    </a>
                    <nav class="hidden md:flex items-center gap-5 text-xs font-semibold uppercase tracking-[0.12em] text-black/65">
                        @foreach($categories as $navCat)
                            <a href="{{ route('themes.marketplace.category', $navCat->slug) }}"
                               class="hover:text-black transition {{ $activeCategory === $navCat->slug ? 'text-black underline underline-offset-4' : '' }}">
                                {{ $navCat->name }}
                            </a>
                        @endforeach
                    </nav>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ auth()->check() && auth()->user()->vendor ? route('vendor.themes.index') : route('vendor.register') }}"
                       class="px-4 py-2 bg-black text-[#F5F4EF] text-[11px] font-bold uppercase tracking-[0.14em] hover:bg-neutral-800 transition">
                        {{ auth()->check() && auth()->user()->vendor ? 'Open Vendor Studio →' : 'Launch Store →' }}
                    </a>
                </div>
            </div>
        </header>

        {{-- Editorial Masthead + Curated Large-Format Featured Preview --}}
        <section class="bg-[#0B0B0D] text-[#F5F4EF] border-b border-black">
            <div class="max-w-[1440px] mx-auto px-5 sm:px-10 py-14 lg:py-20">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-end">
                    <div class="lg:col-span-7 space-y-6">
                        <div class="flex flex-wrap items-center gap-3 text-[11px] uppercase tracking-[0.2em] text-white/60">
                            <span>{{ $stats['total'] }} ARCHITECTURAL THEMES</span>
                            <span>/</span>
                            <span>{{ $stats['subcategories'] }} SPECIALISED DISCIPLINES</span>
                            <span>/</span>
                            <span>LIVE DATA BINDING</span>
                        </div>
                        <h1 class="text-5xl sm:text-7xl lg:text-[84px] font-bold tracking-[-0.04em] leading-[0.92]">
                            Bespoke themes
                            <span class="k71-serif italic font-normal text-stone-300 block mt-1">built as real modular systems.</span>
                        </h1>
                        <p class="text-base sm:text-lg text-stone-300 max-w-2xl leading-relaxed">
                            Every K71 theme pairs preserved art direction with a true section-by-section visual editor, isolated vendor drafts, live variant commerce, and mobile-first precision.
                        </p>

                        <form method="GET" action="{{ route('themes.marketplace.index') }}" class="flex flex-col sm:flex-row gap-2 max-w-xl pt-2">
                            <input type="search" name="q" value="{{ $q }}" placeholder="Search sneakers, fragrance, 3D portfolio, freight..."
                                   class="flex-1 bg-white/10 border border-white/25 px-4 py-3 text-sm text-white placeholder:text-white/45 focus:outline-none focus:border-white">
                            <button type="submit" class="px-6 py-3 bg-[#F5F4EF] text-black text-xs font-bold uppercase tracking-[0.16em] hover:bg-white transition">
                                Search Gallery
                            </button>
                        </form>
                    </div>

                    {{-- Live Curated Showcase Trio from Real Screenshots --}}
                    @if($featured->isNotEmpty())
                        @php $lead = $featured->first(); @endphp
                        <div class="lg:col-span-5">
                            <a href="{{ route('themes.marketplace.show', $lead->slug) }}" class="group block border border-white/20 bg-[#141418] overflow-hidden">
                                <div class="aspect-[16/10] bg-neutral-900 overflow-hidden relative">
                                    @if($lead->resolved_thumbnail)
                                        <img src="{{ $lead->resolved_thumbnail }}" alt="{{ $lead->name }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-700">
                                    @endif
                                    <span class="absolute top-3 left-3 px-3 py-1 bg-black/80 border border-white/20 text-[10px] font-bold uppercase tracking-[0.18em]">
                                        Featured Flagship
                                    </span>
                                </div>
                                <div class="p-4 flex items-center justify-between gap-4 border-t border-white/15">
                                    <div class="min-w-0">
                                        <div class="text-[10px] uppercase tracking-[0.16em] text-stone-400">{{ $lead->main_category_label }} · {{ $lead->subcategory_label }}</div>
                                        <div class="text-base font-bold truncate mt-0.5">{{ $lead->name }}</div>
                                    </div>
                                    <span class="text-xs font-bold uppercase tracking-[0.14em] shrink-0 group-hover:translate-x-1 transition">Inspect →</span>
                                </div>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- Three Architectural Category Portals --}}
        <section class="border-b border-black/15 bg-white">
            <div class="max-w-[1440px] mx-auto grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-black/15">
                @foreach($categories as $index => $cat)
                    @php $isCatActive = $activeCategory === $cat->slug; @endphp
                    <a href="{{ route('themes.marketplace.category', $cat->slug) }}"
                       class="p-7 sm:p-9 transition block group {{ $isCatActive ? 'bg-[#0B0B0D] text-[#F5F4EF]' : 'hover:bg-[#F5F4EF]' }}">
                        <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-[0.18em] {{ $isCatActive ? 'text-stone-400' : 'text-black/50' }}">
                            <span>0{{ $index + 1 }} / DISCIPLINE</span>
                            <span>{{ $categoryCounts[$cat->slug] ?? 0 }} THEMES</span>
                        </div>
                        <h2 class="text-2xl font-bold tracking-tight mt-3">{{ $cat->name }}</h2>
                        <p class="text-xs mt-2 leading-relaxed {{ $isCatActive ? 'text-stone-300' : 'text-black/60' }}">{{ $cat->description }}</p>
                        <div class="mt-4 text-[11px] font-bold uppercase tracking-[0.14em] group-hover:translate-x-1 transition inline-block">
                            Explore {{ $cat->activeSubcategories->count() }} Niches →
                        </div>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Curated Niche Collections (When Unfiltered on Marketplace Root) --}}
        @if($activeCategory === 'all' && $q === '' && $featured->count() >= 3)
            <section class="max-w-[1440px] mx-auto px-5 sm:px-10 py-12 border-b border-black/15">
                <div class="flex items-end justify-between mb-6">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-black/50">CURATED COLLECTIONS</div>
                        <h2 class="text-2xl sm:text-3xl font-bold tracking-tight mt-1">Editor's Selection Across Disciplines</h2>
                    </div>
                    <a href="#theme-catalogue" class="text-xs font-bold uppercase tracking-[0.14em] underline underline-offset-4">Jump to All {{ $stats['total'] }} →</a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach($featured->slice(0, 3) as $feat)
                        <a href="{{ route('themes.marketplace.show', $feat->slug) }}" class="k71-theme-card group block bg-white border border-black/15 hover:border-black transition overflow-hidden">
                            <div class="aspect-[16/10] bg-neutral-900 overflow-hidden relative">
                                @if($feat->resolved_thumbnail)
                                    <img src="{{ $feat->resolved_thumbnail }}" alt="{{ $feat->name }}" class="k71-card-img w-full h-full object-cover">
                                @endif
                            </div>
                            <div class="p-5 flex items-center justify-between gap-3 border-t border-black/10">
                                <div class="min-w-0">
                                    <div class="text-[10px] font-bold uppercase tracking-[0.15em] text-black/50">{{ $feat->subcategory_label }}</div>
                                    <h3 class="text-base font-bold truncate mt-0.5">{{ $feat->name }}</h3>
                                </div>
                                <span class="text-xs font-bold shrink-0 px-2.5 py-1 border border-black/15">{{ $feat->formatted_price }}</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Filter Bar & Browsable Gallery --}}
        <section id="theme-catalogue" class="max-w-[1440px] mx-auto px-5 sm:px-10 py-12 space-y-8">
            <form method="GET" action="{{ route('themes.marketplace.index') }}" class="bg-white border border-black/15 p-4 sm:p-5 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                    <input type="search" name="q" value="{{ $q }}" placeholder="Filter by keyword or style…"
                           class="lg:col-span-2 px-3.5 py-2.5 border border-black/20 text-sm bg-[#F5F4EF] focus:outline-none focus:border-black">

                    <select name="category" onchange="this.form.submit()" class="px-3 py-2.5 border border-black/20 text-xs font-semibold bg-white">
                        <option value="all">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->slug }}" @selected($activeCategory === $cat->slug)>{{ $cat->name }}</option>
                        @endforeach
                    </select>

                    <select name="appearance" onchange="this.form.submit()" class="px-3 py-2.5 border border-black/20 text-xs font-semibold bg-white">
                        <option value="all" @selected($appearance === 'all')>Light &amp; Dark</option>
                        <option value="light" @selected($appearance === 'light')>Light Editorial</option>
                        <option value="dark" @selected($appearance === 'dark')>Dark Stage</option>
                    </select>

                    <select name="capability" onchange="this.form.submit()" class="px-3 py-2.5 border border-black/20 text-xs font-semibold bg-white">
                        <option value="">All Capabilities</option>
                        <option value="three" @selected($capability === 'three')>Three.js / WebGL</option>
                        <option value="gsap" @selected($capability === 'gsap')>GSAP Motion</option>
                        <option value="configurator" @selected($capability === 'configurator')>Interactive Configurator</option>
                    </select>

                    <select name="sort" onchange="this.form.submit()" class="px-3 py-2.5 border border-black/20 text-xs font-semibold bg-white">
                        <option value="featured" @selected($sort === 'featured')>Sort: Featured</option>
                        <option value="newest" @selected($sort === 'newest')>Sort: Recently Added</option>
                        <option value="name" @selected($sort === 'name')>Sort: Name (A–Z)</option>
                        <option value="price_low" @selected($sort === 'price_low')>Sort: Included First</option>
                    </select>
                </div>

                @if($subcategories->isNotEmpty())
                    <div class="flex flex-wrap gap-1.5 pt-2 border-t border-black/10">
                        <a href="{{ route('themes.marketplace.category', $activeCategory) }}"
                           class="px-3 py-1 text-[11px] font-bold uppercase tracking-wider {{ $activeSubcategory === '' ? 'bg-black text-white' : 'bg-[#F5F4EF] text-black/70 hover:bg-black/10' }}">
                            All Subcategories
                        </a>
                        @foreach($subcategories->take(24) as $sub)
                            <a href="{{ route('themes.marketplace.category', [$activeCategory, $sub->slug]) }}"
                               class="px-3 py-1 text-[11px] font-semibold {{ $activeSubcategory === $sub->slug ? 'bg-black text-white' : 'bg-[#F5F4EF] text-black/70 hover:bg-black/10' }}">
                                {{ $sub->name }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </form>

            {{-- Gallery Grid --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
                @forelse($themes as $theme)
                    <article class="k71-theme-card bg-white border border-black/15 hover:border-black transition flex flex-col justify-between">
                        <div>
                            <a href="{{ route('themes.marketplace.show', $theme->slug) }}" class="block relative aspect-[16/10] bg-neutral-900 overflow-hidden">
                                @if($theme->resolved_thumbnail)
                                    <img src="{{ $theme->resolved_thumbnail }}"
                                         alt="{{ $theme->name }}"
                                         loading="lazy"
                                         class="k71-card-img w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-white text-xs font-bold uppercase tracking-widest">{{ $theme->name }}</div>
                                @endif

                                <div class="absolute top-3 left-3 flex flex-wrap gap-1.5">
                                    <span class="px-2.5 py-0.5 bg-black/80 text-white text-[10px] font-bold uppercase tracking-[0.12em]">
                                        {{ $theme->subcategory_label }}
                                    </span>
                                    @if(in_array('three', $theme->capabilities ?? [], true))
                                        <span class="px-2 py-0.5 bg-white text-black text-[10px] font-bold uppercase">3D</span>
                                    @endif
                                </div>

                                <span class="absolute top-3 right-3 px-2.5 py-0.5 bg-[#F5F4EF] text-black border border-black/20 text-[10px] font-bold uppercase">
                                    {{ $theme->formatted_price }}
                                </span>
                            </a>

                            <div class="p-5 space-y-2.5">
                                <div class="text-[10px] font-bold uppercase tracking-[0.16em] text-black/45">
                                    {{ $theme->main_category_label }}
                                    @if($theme->layout_skin)
                                        · {{ strtoupper(str_replace('-', ' ', $theme->layout_skin)) }}
                                    @endif
                                </div>
                                <h3 class="text-lg font-bold tracking-tight leading-snug">
                                    <a href="{{ route('themes.marketplace.show', $theme->slug) }}" class="hover:underline">{{ $theme->name }}</a>
                                </h3>
                                <p class="text-xs text-black/65 line-clamp-2 leading-relaxed">{{ $theme->tagline }}</p>
                            </div>
                        </div>

                        <div class="px-5 py-3.5 border-t border-black/10 flex items-center justify-between gap-3">
                            <a href="{{ route('themes.marketplace.preview_frame', $theme->slug) }}" target="_blank" rel="noopener"
                               class="text-[11px] font-bold uppercase tracking-[0.12em] text-black/70 hover:text-black">
                                Live Preview ↗
                            </a>
                            <a href="{{ route('themes.marketplace.show', $theme->slug) }}"
                               class="px-4 py-2 bg-black text-white text-[11px] font-bold uppercase tracking-[0.12em] hover:bg-neutral-800 transition">
                                Details &amp; Select
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full bg-white border border-black/15 p-12 text-center space-y-3">
                        <div class="text-lg font-bold">No themes match your active filters.</div>
                        <a href="{{ route('themes.marketplace.index') }}" class="inline-block px-5 py-2.5 bg-black text-white text-xs font-bold uppercase tracking-wider">Reset Filters</a>
                    </div>
                @endforelse
            </div>

            <div class="pt-4">{{ $themes->links() }}</div>
        </section>

        {{-- Recently Added Real DB Record Strip --}}
        @if(isset($recentlyAdded) && $recentlyAdded->isNotEmpty())
            <section class="border-t border-black/15 bg-white">
                <div class="max-w-[1440px] mx-auto px-5 sm:px-10 py-12">
                    <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-black/45 mb-2">RECENTLY INDEXED</div>
                    <h2 class="text-2xl font-bold tracking-tight mb-6">Latest Added Theme Architectures</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                        @foreach($recentlyAdded as $rec)
                            <a href="{{ route('themes.marketplace.show', $rec->slug) }}" class="group border border-black/15 p-3 hover:border-black transition block">
                                <div class="aspect-[16/10] bg-neutral-900 overflow-hidden mb-3">
                                    @if($rec->resolved_thumbnail)
                                        <img src="{{ $rec->resolved_thumbnail }}" alt="{{ $rec->name }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                                    @endif
                                </div>
                                <div class="text-[10px] font-bold uppercase tracking-wider text-black/45">{{ $rec->subcategory_label }}</div>
                                <div class="text-sm font-bold truncate mt-0.5">{{ $rec->name }}</div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <footer class="bg-[#0B0B0D] text-[#F5F4EF] border-t border-black">
            <div class="max-w-[1440px] mx-auto px-5 sm:px-10 py-12 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-6">
                <div>
                    <div class="text-base font-bold tracking-tight">K71 THEME MARKETPLACE</div>
                    <div class="text-xs text-stone-400 mt-1">Component-driven creative architecture for independent stores, studios, and enterprises.</div>
                </div>
                <div class="flex flex-wrap gap-6 text-xs uppercase tracking-[0.14em] text-stone-300">
                    <a href="{{ route('themes.marketplace.category', 'portfolio-gallery') }}" class="hover:text-white">Portfolio</a>
                    <a href="{{ route('themes.marketplace.category', 'ecommerce-stores') }}" class="hover:text-white">E-commerce</a>
                    <a href="{{ route('themes.marketplace.category', 'business-corporate') }}" class="hover:text-white">Business</a>
                    <a href="{{ route('vendor.register') }}" class="hover:text-white">Sell on K71</a>
                </div>
            </div>
        </footer>
    </div>
</x-layouts.public>
