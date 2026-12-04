@php
    $storeName = $storeName ?? ($vendor->shop_name ?? 'Oscuro Atelier');
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $storeHomeUrl = $storeHomeUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=home') : ($vendor->storefront_url . (!empty($isPreview) ? '?preview=1' : '')));
    $storeCollectionUrl = $storeCollectionUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=collection') : route('storefront.collection', ['slug' => $vendor->slug]) . (!empty($isPreview) ? '?preview=1' : ''));
    $catUrl = fn ($cat) => $storeCollectionUrl . (str_contains($storeCollectionUrl, '?') ? '&' : '?') . 'category=' . urlencode($cat->slug);
    $prodUrl = fn ($p) => $frameBase ? ($frameBase . $frameGlue . 'page=product&product=' . urlencode($p->slug)) : route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $p->slug]) . (!empty($isPreview) ? '?preview=1' : '');

    $heroCfg = $themeConfig['hero'] ?? [];
    $heroHeadline = trim((string) ($heroCfg['headline'] ?? '')) ?: $storeName;
    $heroWords = preg_split('/\s+/', strtoupper($heroHeadline), 2);
    $heroWordTop = $heroWords[0] ?? strtoupper($storeName);
    $heroWordSub = $heroWords[1] ?? '';

    $rawVendorDesc = trim(strip_tags((string) ($vendor->description ?? '')));
    $heroSub = trim((string) ($heroCfg['subheadline'] ?? ''))
        ?: ($rawVendorDesc !== '' ? \Illuminate\Support\Str::limit($rawVendorDesc, 175) : 'Architectural luxury apparel curated with dramatic chiaroscuro tailoring and refined proportions.');

    $cats = ($vendorCategories ?? collect())->values();
    $allProducts = collect($products ?? collect());
    $pool = ($featuredProducts ?? collect())->isNotEmpty() ? $featuredProducts : $allProducts;
    $catalogFeed = $allProducts->isNotEmpty() ? $allProducts : $pool;

    $runwayImg = asset('images/theme-editorial/fashion-runway.jpg');
    $editorialImg = asset('images/theme-editorial/fashion-editorial.jpg');
    $tailoringImg = asset('images/theme-editorial/tailoring-suit.jpg');

    $pImg = fn ($p, $fallback = null) => $p?->images?->first()?->url ?? ($fallback ?: $editorialImg);
    $pPrice = fn ($p) => $p && ($p->base_price ?? 0) > 0 ? '₹' . number_format($p->base_price / 100, 0) : 'Price on Request';

    // Campaign photography prioritizes real vendor banner/product photography before curated editorial fashion frames
    $heroImg = !empty($heroCfg['image_url'])
        ? $heroCfg['image_url']
        : ($vendor->banner_url ?: ($pool->first()?->images?->first()?->url ?: $runwayImg));
    $transitionImg = $pool->skip(1)->first()?->images?->first()?->url ?: $tailoringImg;
    $editorialCfg = $themeConfig['editorial'] ?? [];
    $editorialBody = trim((string) ($editorialCfg['body'] ?? ''))
        ?: ($rawVendorDesc !== '' ? $rawVendorDesc : 'Sculpted outerwear, sharp monochrome tailoring, and structured evening silhouettes presented through ' . $storeName . '.');
    $editorialRightImg = !empty($editorialCfg['image_url'])
        ? $editorialCfg['image_url']
        : ($pool->skip(2)->first()?->images?->first()?->url ?: $editorialImg);

    $leadPiece = $pool->first();
    $restFeatured = $pool->skip(1)->take(4)->values();
@endphp

<div data-bespoke-home="oscuro-atelier-crimson-runway" data-theme-id="oscuro-atelier" class="overflow-x-clip">

    {{-- ══ SECTION B: EXPERIMENTAL CAMPAIGN HERO ══ --}}
    <section class="relative px-3 sm:px-6 lg:px-10 pt-4 sm:pt-6 pb-8" data-oa-hero-stage>
        <div class="oa-edge-panel oa-edge-panel-cyan relative max-w-[1440px] mx-auto overflow-hidden min-h-[560px] sm:min-h-[640px] lg:min-h-[82vh] flex flex-col justify-between p-5 sm:p-8 lg:p-12">

            {{-- Subtle Atmospheric Spotlight Canvas (Desktop Only, Non-Interactive, Reduced-Motion Safe) --}}
            <canvas data-oa-spotlight aria-hidden="true" class="hidden lg:block absolute inset-0 w-full h-full pointer-events-none opacity-65"></canvas>

            {{-- Dramatic Full-Bleed Fashion Photography with Chiaroscuro Scrim --}}
            <div class="absolute inset-0 pointer-events-none overflow-hidden">
                <img src="{{ $heroImg }}" alt="{{ $heroHeadline }} campaign silhouette" data-oa-hero-media
                     class="w-full h-full object-cover object-center lg:object-[62%_24%] scale-[1.03]">
                <div class="absolute inset-0" style="background:
                    radial-gradient(circle at 65% 38%, rgba(5,6,9,0.08) 0%, rgba(5,6,9,0.68) 65%, rgba(5,6,9,0.92) 100%),
                    linear-gradient(180deg, rgba(5,6,9,0.72) 0%, rgba(5,6,9,0.16) 44%, rgba(5,6,9,0.94) 100%);"></div>
            </div>

            {{-- Top Editorial Issue Metadata Bar --}}
            <div class="relative z-10 flex flex-wrap items-center justify-between gap-3 text-[10px] sm:text-[11px] font-mono uppercase tracking-[0.26em]" style="color: var(--oa-grey);" data-oa-hero-meta>
                <div class="flex items-center gap-2.5">
                    <span class="oa-cyan-dot" aria-hidden="true"></span>
                    <span style="color: var(--oa-ivory);">OSCURO · COLLECTION 01</span>
                </div>
                <span>{{ $vendor->city ?? 'Atelier' }} · {{ $catalogFeed->count() }} {{ \Illuminate\Support\Str::plural('Garment', $catalogFeed->count()) }}</span>
            </div>

            {{-- Oversized Layered Crimson Display Typography Over Photography --}}
            <div class="relative z-10 my-auto py-8 sm:py-12">
                <h1 data-oa-hero-title aria-label="{{ $heroHeadline }}"
                    class="oa-display-title oa-crimson-text uppercase break-words select-none"
                    style="font-size: clamp(2.85rem, 11.2vw, 9.6rem);">
                    <span class="block">{{ $heroWordTop }}</span>
                    @if($heroWordSub !== '')
                        <span class="block text-right sm:pr-6 lg:pr-14" style="color: rgba(243, 239, 230, 0.94); font-size: clamp(2.2rem, 7.6vw, 6.4rem);">{{ $heroWordSub }}</span>
                    @endif
                </h1>
            </div>

            {{-- Bottom Anchored Editorial Dock & Shopping Actions --}}
            <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-5 items-end pt-4 border-t" style="border-color: rgba(243, 239, 230, 0.14);" data-oa-hero-meta>
                <div class="lg:col-span-6 space-y-2">
                    <p class="text-xs sm:text-sm leading-relaxed max-w-xl" style="color: rgba(243, 239, 230, 0.88);">
                        {{ $heroSub }}
                    </p>
                </div>
                <div class="lg:col-span-6 flex flex-wrap items-center lg:justify-end gap-3">
                    <a href="{{ $storeCollectionUrl }}" class="oa-btn-ivory">
                        <span>Explore Collection</span>
                        <span>→</span>
                    </a>
                    @if($leadPiece)
                        <a href="{{ $prodUrl($leadPiece) }}" class="oa-btn-ghost">
                            <span>View Lead Piece</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ══ SECTION C: ANIMATED EDITORIAL TRANSITION (TEXT & SCROLL REVEAL) ══ --}}
    <div class="border-y py-3 overflow-hidden" style="border-color: rgba(243, 239, 230, 0.08); background-color: var(--oa-navy);">
        <div class="oa-ticker-track text-[10px] font-mono uppercase tracking-[0.28em]" style="color: var(--oa-grey);" aria-hidden="true">
            @for($i = 0; $i < 6; $i++)
                <span class="flex items-center gap-4 shrink-0">
                    <span>{{ strtoupper($storeName) }}</span>
                    <span style="color: var(--oa-red);">/</span>
                    <span>CURATED LUXURY APPAREL</span>
                    <span class="oa-cyan-dot"></span>
                </span>
            @endfor
        </div>
    </div>

    <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 py-14 sm:py-20">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
            <div class="lg:col-span-7 space-y-5" data-oa-text-reveal>
                <p class="text-[10px] font-mono uppercase tracking-[0.28em] flex items-center gap-2" style="color: var(--oa-cyan);">
                    <span class="oa-cyan-dot" aria-hidden="true"></span>
                    <span>Editorial Statement</span>
                </p>
                <h2 class="oa-display-title text-3xl sm:text-5xl lg:text-6xl leading-[0.94]" style="color: var(--oa-ivory);">
                    Tailored in shadow.<br>
                    <span style="color: var(--oa-red);">Framed by light.</span>
                </h2>
                <p class="text-sm sm:text-base leading-relaxed max-w-xl" style="color: var(--oa-grey);">
                    Sharp architectural coats, structured shoulders, and fluid monochrome layers rendered for evening and daywear across {{ $storeName }}.
                </p>
            </div>
            <div class="lg:col-span-5">
                <div data-oa-scroll-aperture class="oa-edge-panel overflow-hidden aspect-[4/3]">
                    <img src="{{ $transitionImg }}" alt="{{ $storeName }} tailoring study" class="w-full h-full object-cover">
                </div>
            </div>
        </div>
    </section>

    {{-- ══ SECTION D: ASYMMETRIC FEATURED COLLECTION ══ --}}
    <section id="oa-featured" class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 py-10 sm:py-16 space-y-12 border-t" style="border-color: rgba(243, 239, 230, 0.1);">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-[10px] font-mono uppercase tracking-[0.26em]" style="color: var(--oa-red);">Lookbook Selection</p>
                <h2 class="oa-display-title text-3xl sm:text-5xl mt-1" style="color: var(--oa-ivory);">Featured Silhouette Edit</h2>
            </div>
            <a href="{{ $storeCollectionUrl }}" class="oa-btn-ghost !py-2.5 !min-h-[40px]">
                View All ({{ $catalogFeed->count() }}) →
            </a>
        </div>

        @if($leadPiece)
            {{-- Asymmetric Spread for Lead Garment --}}
            @php
                $leadVars = $leadPiece->variants ?? collect();
                $leadSizes = $leadVars->pluck('size')->filter()->unique()->take(5);
            @endphp
            <div class="oa-edge-panel grid grid-cols-1 lg:grid-cols-12 overflow-hidden">
                <a href="{{ $prodUrl($leadPiece) }}" class="lg:col-span-7 aspect-[4/5] sm:aspect-[16/11] lg:aspect-[5/4] overflow-hidden block relative group bg-black">
                    <img src="{{ $pImg($leadPiece, $runwayImg) }}" alt="{{ $leadPiece->title }}"
                         class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-103">
                </a>
                <div class="lg:col-span-5 p-6 sm:p-10 flex flex-col justify-between gap-6">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between text-[10px] font-mono uppercase tracking-[0.24em]">
                            <span style="color: var(--oa-red);">LOOK 01 · {{ $leadPiece->category?->name ?? 'Atelier' }}</span>
                            <span style="color: var(--oa-cyan);">In Collection</span>
                        </div>
                        <h3 class="oa-display-title text-3xl sm:text-4xl lg:text-5xl leading-[0.95]" style="color: var(--oa-ivory);">
                            <a href="{{ $prodUrl($leadPiece) }}" class="hover:underline">{{ $leadPiece->title }}</a>
                        </h3>
                        <p class="text-xl sm:text-2xl font-mono font-bold" style="color: var(--oa-ivory);">{{ $pPrice($leadPiece) }}</p>
                        @if(!empty($leadPiece->description))
                            <p class="text-xs sm:text-sm leading-relaxed line-clamp-3" style="color: var(--oa-grey);">
                                {{ \Illuminate\Support\Str::limit(strip_tags((string) $leadPiece->description), 160) }}
                            </p>
                        @endif
                        @if($leadSizes->isNotEmpty())
                            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                <span class="text-[10px] font-mono uppercase tracking-wider mr-1" style="color: var(--oa-grey);">Sizes:</span>
                                @foreach($leadSizes as $sz)
                                    <span class="px-2 py-0.5 text-[10px] font-mono rounded border" style="border-color: rgba(243,239,230,0.18); color: var(--oa-ivory);">{{ $sz }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-3 pt-4 border-t" style="border-color: rgba(243, 239, 230, 0.1);">
                        <a href="{{ $prodUrl($leadPiece) }}" class="oa-btn-ivory">Inspect Garment →</a>
                        <button type="button"
                                data-k71-quickview
                                data-qv-id="{{ $leadPiece->id }}"
                                data-qv-title="{{ e($leadPiece->title) }}"
                                data-qv-cat="{{ e($leadPiece->category?->name ?? $storeName) }}"
                                data-qv-price="{{ $pPrice($leadPiece) }}"
                                data-qv-desc="{{ e(\Illuminate\Support\Str::limit(strip_tags((string) ($leadPiece->description ?? '')), 180)) }}"
                                data-qv-img="{{ $pImg($leadPiece, $runwayImg) }}"
                                data-qv-url="{{ $prodUrl($leadPiece) }}"
                                class="oa-btn-ghost cursor-pointer">
                            Quick View
                        </button>
                    </div>
                </div>
            </div>
        @endif

        @if($restFeatured->isNotEmpty())
            {{-- Asymmetric Stepped Editorial Row (Adapts smoothly from 1 to 4 remaining pieces) --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-6 items-start">
                @foreach($restFeatured as $fIdx => $product)
                    @php
                        $colSpan = match ($restFeatured->count()) {
                            1 => 'lg:col-span-6',
                            2 => ($fIdx === 0 ? 'lg:col-span-7' : 'lg:col-span-5 lg:mt-10'),
                            3 => ($fIdx === 1 ? 'lg:col-span-4 lg:mt-8' : 'lg:col-span-4'),
                            default => ($fIdx === 0 || $fIdx === 3) ? 'lg:col-span-5' : 'lg:col-span-7',
                        };
                    @endphp
                    <div class="{{ $colSpan }}">
                        @include('storefront.themes.bespoke.oscuro-atelier.card', ['product' => $product, 'cardIndex' => $fIdx + 2])
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- ══ SECTION E: CAMPAIGN EDITORIAL SECTION ══ --}}
    <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 py-14 sm:py-20">
        <div class="oa-edge-panel grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 p-6 sm:p-10 lg:p-12 items-center">
            <div class="lg:col-span-6 space-y-6 order-2 lg:order-1" data-oa-text-reveal>
                <span class="text-[10px] font-mono uppercase tracking-[0.26em] block" style="color: var(--oa-red);">Campaign Study · {{ $storeName }}</span>
                <h2 class="oa-display-title text-4xl sm:text-5xl lg:text-6xl leading-[0.92]" style="color: var(--oa-ivory);">
                    Darkness as<br><span style="color: var(--oa-red);">Precision</span> Form.
                </h2>
                <p class="text-sm sm:text-base leading-relaxed" style="color: var(--oa-grey);">
                    {{ $editorialBody }}
                </p>
                <div class="grid grid-cols-2 gap-4 pt-4 border-t text-xs font-mono" style="border-color: rgba(243, 239, 230, 0.1);">
                    <div>
                        <span class="block text-[10px] uppercase" style="color: var(--oa-grey);">Origin</span>
                        <span class="font-semibold mt-1 block" style="color: var(--oa-ivory);">{{ $vendor->city ?? 'India' }}</span>
                    </div>
                    <div>
                        <span class="block text-[10px] uppercase" style="color: var(--oa-grey);">Available Works</span>
                        <span class="font-semibold mt-1 block" style="color: var(--oa-cyan);">{{ $catalogFeed->count() }} Active</span>
                    </div>
                </div>
            </div>
            <div class="lg:col-span-6 order-1 lg:order-2" data-oa-parallax="-18">
                <div class="aspect-[4/5] max-h-[540px] w-full rounded-2xl overflow-hidden border" style="border-color: rgba(34, 211, 238, 0.25);">
                    <img src="{{ $editorialRightImg }}" alt="{{ $storeName }} editorial plate" class="w-full h-full object-cover">
                </div>
            </div>
        </div>
    </section>

    {{-- ══ SECTION F: PRACTICAL PRODUCT DISCOVERY SECTION ══ --}}
    <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 py-12 sm:py-16 space-y-6 border-t" style="border-color: rgba(243, 239, 230, 0.1);">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-[10px] font-mono uppercase tracking-[0.26em]" style="color: var(--oa-cyan);">Browse Index</p>
                <h2 class="oa-display-title text-2xl sm:text-4xl mt-1" style="color: var(--oa-ivory);">Departments &amp; Search</h2>
            </div>
            <button type="button" data-k71-open="k71-search-modal" class="oa-btn-ghost !py-2.5 !min-h-[40px] cursor-pointer">
                @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-3.5 h-3.5'])
                <span>Search Catalogue</span>
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <a href="{{ $storeCollectionUrl }}" class="oa-card p-5 flex items-center justify-between gap-4 group">
                <div class="space-y-1">
                    <span class="text-[10px] font-mono uppercase tracking-[0.2em]" style="color: var(--oa-red);">00 · All Drops</span>
                    <p class="oa-display-title text-2xl group-hover:text-cyan-300 transition" style="color: var(--oa-ivory);">Complete Collection</p>
                </div>
                <span class="text-xs font-mono" style="color: var(--oa-grey);">{{ $catalogFeed->count() }} →</span>
            </a>

            @foreach($cats as $cIdx => $cat)
                <a href="{{ $catUrl($cat) }}" class="oa-card p-5 flex items-center justify-between gap-4 group">
                    <div class="space-y-1 min-w-0">
                        <span class="text-[10px] font-mono uppercase tracking-[0.2em]" style="color: var(--oa-cyan);">{{ str_pad((string) ($cIdx + 1), 2, '0', STR_PAD_LEFT) }} · Department</span>
                        <p class="oa-display-title text-2xl truncate group-hover:text-rose-400 transition" style="color: var(--oa-ivory);">{{ $cat->name }}</p>
                    </div>
                    <span class="text-xs font-mono shrink-0" style="color: var(--oa-grey);">{{ $cat->products_count ?? 'View' }} →</span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- ══ SECTION G: FINAL CAMPAIGN & SHOPPING CALL TO ACTION ══ --}}
    <section class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 pt-8 pb-20">
        <div class="oa-edge-panel oa-edge-panel-cyan relative overflow-hidden p-8 sm:p-14 lg:p-20 text-center space-y-6">
            <p class="text-[10px] font-mono uppercase tracking-[0.3em]" style="color: var(--oa-cyan);">{{ $storeName }} · Season Archive</p>
            <h2 class="oa-display-title oa-crimson-text uppercase mx-auto max-w-4xl" style="font-size: clamp(2.4rem, 7vw, 6.2rem);">
                Enter The Full<br>Wardrobe
            </h2>
            <p class="text-xs sm:text-sm max-w-lg mx-auto leading-relaxed" style="color: var(--oa-grey);">
                Browse all {{ $catalogFeed->count() }} active garment{{ $catalogFeed->count() === 1 ? '' : 's' }} with verified sizing, direct bag checkout, and boutique fulfillment.
            </p>
            <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                <a href="{{ $storeCollectionUrl }}" class="oa-btn-ivory">
                    <span>Shop Complete Collection</span>
                    <span>→</span>
                </a>
            </div>
        </div>
    </section>
</div>
