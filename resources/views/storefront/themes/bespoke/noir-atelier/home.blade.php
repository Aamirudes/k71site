@php
    $storeName = $storeName ?? ($vendor->shop_name ?? 'Noir Atelier');
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $storeCollectionUrl = $storeCollectionUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=collection') : route('storefront.collection', ['slug' => $vendor->slug]) . (!empty($isPreview) ? '?preview=1' : ''));
    $catUrl = fn ($cat) => $storeCollectionUrl . (str_contains($storeCollectionUrl, '?') ? '&' : '?') . 'category=' . urlencode($cat->slug);
    $prodUrl = fn ($p) => $frameBase ? ($frameBase . $frameGlue . 'page=product&product=' . urlencode($p->slug)) : route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $p->slug]) . (!empty($isPreview) ? '?preview=1' : '');

    $heroCfg = $themeConfig['hero'] ?? [];
    $heroHeadline = trim((string) ($heroCfg['headline'] ?? '')) ?: $storeName;
    $heroSub = trim((string) ($heroCfg['subheadline'] ?? '')) ?: \Illuminate\Support\Str::limit(strip_tags((string) ($vendor->description ?? 'Sculpted outerwear, couture tailoring, and quiet silhouettes crafted to endure.')), 180);
    $heroEyebrow = trim((string) ($heroCfg['eyebrow'] ?? '')) ?: 'Collection 01 · Noir Atelier';
    $heroCta = trim((string) ($heroCfg['cta_label'] ?? '')) ?: 'Explore Runway';

    $pool = ($featuredProducts ?? collect())->isNotEmpty() ? $featuredProducts : ($products ?? collect());
    $catalogFeed = collect($products ?? collect())->isNotEmpty() ? $products : $pool;
    $cats = ($vendorCategories ?? collect())->values();

    $fallbackArt = asset('images/theme-editorial/' . ($manifest['layout']['sample_art'] ?? 'fashion-editorial') . '.jpg');
    $img1 = !empty($heroCfg['image_url']) ? $heroCfg['image_url'] : ($pool->first()?->images?->first()?->url ?? $vendor->banner_url ?? $fallbackArt);
    $img2 = $pool->skip(1)->first()?->images?->first()?->url ?? asset('images/theme-editorial/fashion-runway.jpg');
    $pImg = fn ($p) => $p?->images?->first()?->url ?? $img1;
    $pPrice = fn ($p) => $p && ($p->base_price ?? 0) > 0 ? '₹' . number_format($p->base_price / 100, 0) : 'Price on Request';
@endphp

<div data-bespoke-home="noir-atelier-couture-asymmetric" data-theme-id="noir-atelier">
    {{-- Section 1: Asymmetric Fashion Magazine Opener --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 pt-8 sm:pt-14 pb-14 sm:pb-20" data-k71-hero-stage>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
            <div class="lg:col-span-5 space-y-6 lg:pt-8">
                <div class="flex items-center justify-between border-b pb-3 text-[10px] font-mono uppercase tracking-[0.26em]" style="border-color: var(--t-border); color: var(--t-muted);">
                    <span>{{ $heroEyebrow }}</span>
                    <span>{{ $vendor->city ?? 'Flagship Atelier' }}</span>
                </div>

                <h1 class="k71-heading text-5xl sm:text-6xl lg:text-7xl leading-[0.94] tracking-tight" style="color: var(--t-text);">
                    {{ $heroHeadline }}
                </h1>

                <p class="text-sm sm:text-base leading-relaxed max-w-md" style="color: var(--t-muted);">
                    {{ $heroSub }}
                </p>

                <div class="flex flex-wrap items-center gap-4 pt-2">
                    <a href="{{ $storeCollectionUrl }}" data-k71-magnet class="k71-btn k71-btn-primary text-xs uppercase tracking-[0.2em]">
                        {{ $heroCta }} →
                    </a>
                    @if($pool->first())
                        <a href="{{ $prodUrl($pool->first()) }}" class="text-xs uppercase tracking-[0.18em] underline underline-offset-4 hover:opacity-65" style="color: var(--t-text);">
                            Lead Piece ({{ $pPrice($pool->first()) }})
                        </a>
                    @endif
                </div>

                @if($cats->isNotEmpty())
                    <div class="pt-6 border-t flex flex-wrap gap-x-5 gap-y-2 text-[11px] font-mono uppercase tracking-[0.18em]" style="border-color: var(--t-border);">
                        @foreach($cats->take(4) as $cat)
                            <a href="{{ $catUrl($cat) }}" class="hover:opacity-60 transition" style="color: var(--t-text);">
                                {{ $cat->name }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-12 gap-4 sm:gap-6 items-start">
                <a href="{{ $pool->first() ? $prodUrl($pool->first()) : $storeCollectionUrl }}"
                   data-k71-cursor-label="LOOK 01"
                   class="sm:col-span-7 block relative aspect-[3/4] overflow-hidden border"
                   style="border-color: var(--t-border);">
                    <img src="{{ $img1 }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover transition-transform duration-1000 hover:scale-104">
                    <span class="absolute bottom-3 left-3 px-2.5 py-1 text-[9px] font-mono uppercase tracking-[0.2em]" style="background-color: color-mix(in srgb, var(--t-bg) 88%, transparent); color: var(--t-text);">LOOKBOOK 01</span>
                </a>

                <div class="sm:col-span-5 sm:mt-16 space-y-3" data-k71-parallax-y="-20">
                    <a href="{{ $pool->skip(1)->first() ? $prodUrl($pool->skip(1)->first()) : $storeCollectionUrl }}"
                       data-k71-cursor-label="SILHOUETTE 02"
                       class="block relative aspect-[4/5] overflow-hidden border"
                       style="border-color: var(--t-border);">
                        <img src="{{ $img2 }}" alt="{{ $storeName }} silhouette study" class="w-full h-full object-cover transition-transform duration-1000 hover:scale-104">
                    </a>
                    @if($pool->skip(1)->first())
                        <div class="flex items-baseline justify-between text-xs pt-1 border-b pb-2" style="border-color: var(--t-border);">
                            <span class="k71-heading truncate pr-2" style="color: var(--t-text);">{{ $pool->skip(1)->first()->title ?? $pool->skip(1)->first()->name }}</span>
                            <span class="font-mono shrink-0" style="color: var(--t-muted);">{{ $pPrice($pool->skip(1)->first()) }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- Section 2: Three.js Sculpted Glass Flacon Storytelling Interlude (Inspired by ThreeUI NOIR) --}}
    <section class="w-full border-y py-14 sm:py-20" style="background-color: var(--t-text); color: var(--t-bg); border-color: var(--t-border);">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-6 space-y-5">
                <span class="text-[10px] font-mono uppercase tracking-[0.28em]" style="color: var(--t-accent);">Chapter 02 · Maison Study</span>
                <h2 class="k71-heading text-3xl sm:text-5xl leading-tight">Architectural Tailoring &amp; Material Depth</h2>
                <p class="text-sm opacity-75 leading-relaxed max-w-lg">
                    {{ \Illuminate\Support\Str::limit(strip_tags((string) ($vendor->description ?? 'Every release from our house balances structural tailoring with restrained tactile finishes across small-batch production runs.')), 220) }}
                </p>
                <div class="grid grid-cols-3 gap-4 pt-3 border-t border-white/15 text-[11px] font-mono uppercase">
                    <div><span class="opacity-60 block">Archive</span><span>{{ $catalogFeed->count() }} Works</span></div>
                    <div><span class="opacity-60 block">House</span><span>{{ $vendor->city ?? 'India' }}</span></div>
                    <div><span class="opacity-60 block">Edition</span><span>Current Season</span></div>
                </div>
            </div>
            <div class="lg:col-span-6 relative min-h-[280px] sm:min-h-[340px] border border-white/15 overflow-hidden flex items-end p-5"
                 style="background: radial-gradient(circle at 50% 45%, rgba(140,98,57,0.18), rgba(20,18,16,0.96));">
                <div data-k71-3d-stage="noir-bottle-silhouette" class="absolute inset-0"></div>
                <div class="relative z-10 flex justify-between w-full text-[10px] font-mono uppercase opacity-75">
                    <span>Maison Sculptural Study</span>
                    <span>Atelier Form</span>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 3: Scrubbed Horizontal Runway Sequence (Native Touch Snap on Mobile) --}}
    @if($catalogFeed->isNotEmpty())
        <section data-k71-hscroll class="w-full py-14 sm:py-18 border-b overflow-hidden" style="background-color: var(--t-surface); border-color: var(--t-border);">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 mb-8 flex items-end justify-between gap-4">
                <div>
                    <p class="text-[10px] font-mono uppercase tracking-[0.26em]" style="color: var(--t-accent);">Curated Sequence</p>
                    <h2 class="k71-heading text-2xl sm:text-4xl mt-1" style="color: var(--t-text);">Runway Filmstrip</h2>
                </div>
                <a href="{{ $storeCollectionUrl }}" class="text-xs font-mono uppercase tracking-[0.18em] underline" style="color: var(--t-text);">All Looks →</a>
            </div>
            <div data-k71-hscroll-track class="flex gap-5 sm:gap-8 px-4 sm:px-6 lg:px-10 overflow-x-auto md:overflow-visible snap-x snap-mandatory k71-no-scrollbar">
                @foreach($catalogFeed->take(6) as $idx => $runwayItem)
                    <article class="w-[74vw] sm:w-[44vw] md:w-[310px] lg:w-[350px] shrink-0 snap-start group">
                        <a href="{{ $prodUrl($runwayItem) }}" data-k71-cursor-label="VIEW 0{{ $idx + 1 }}" class="block aspect-[3/4] overflow-hidden border relative" style="border-color: var(--t-border);">
                            <img src="{{ $pImg($runwayItem) }}" alt="{{ $runwayItem->title ?? $runwayItem->name }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
                            <span class="absolute top-3 left-3 text-[9px] font-mono uppercase tracking-[0.2em] px-2 py-0.5" style="background-color: var(--t-bg); color: var(--t-text);">LOOK 0{{ $idx + 1 }}</span>
                        </a>
                        <div class="pt-3 flex items-baseline justify-between gap-3">
                            <h3 class="k71-heading text-sm sm:text-base truncate" style="color: var(--t-text);">
                                <a href="{{ $prodUrl($runwayItem) }}">{{ $runwayItem->title ?? $runwayItem->name }}</a>
                            </h3>
                            <span class="text-xs font-mono shrink-0" style="color: var(--t-muted);">{{ $pPrice($runwayItem) }}</span>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Section 4: Asymmetric 3-Column Atelier Catalogue --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 py-14 sm:py-20 space-y-8">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b pb-4" style="border-color: var(--t-border);">
            <div>
                <p class="text-[10px] font-mono uppercase tracking-[0.24em]" style="color: var(--t-muted);">Permanent House Index</p>
                <h2 class="k71-heading text-2xl sm:text-4xl mt-1" style="color: var(--t-text);">Selected Silhouettes</h2>
            </div>
            <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-outline text-xs uppercase tracking-[0.18em]">Complete Archive →</a>
        </div>

        @if($catalogFeed->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-12" data-k71-stagger-reveal>
                @foreach($catalogFeed->take(6) as $product)
                    @include('storefront.themes.bespoke.noir-atelier.card', ['product' => $product])
                @endforeach
            </div>
        @else
            <div class="p-12 text-center border" style="border-color: var(--t-border); color: var(--t-muted);">
                House editions will appear here as soon as items are published.
            </div>
        @endif
    </section>
</div>
