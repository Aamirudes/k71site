@php
    $storeName = $storeName ?? ($vendor->shop_name ?? 'K71 Store');
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $storeHomeUrl = $storeHomeUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=home') : ($vendor->storefront_url . (!empty($isPreview) ? '?preview=1' : '')));
    $storeCollectionUrl = $storeCollectionUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=collection') : route('storefront.collection', ['slug' => $vendor->slug]) . (!empty($isPreview) ? '?preview=1' : ''));
    $catUrl = fn ($cat) => $storeCollectionUrl . (str_contains($storeCollectionUrl, '?') ? '&' : '?') . 'category=' . urlencode($cat->slug);
    $prodUrl = fn ($p) => $frameBase ? ($frameBase . $frameGlue . 'page=product&product=' . urlencode($p->slug)) : route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $p->slug]) . (!empty($isPreview) ? '?preview=1' : '');

    $heroCfg = $themeConfig['hero'] ?? [];
    $heroHeadline = trim((string) ($heroCfg['headline'] ?? '')) ?: $storeName;
    $heroSub = trim((string) ($heroCfg['subheadline'] ?? '')) ?: \Illuminate\Support\Str::limit(strip_tags((string) ($vendor->description ?? 'Curated direct-to-collector releases and signature editions.')), 170);
    $heroEyebrow = trim((string) ($heroCfg['eyebrow'] ?? '')) ?: 'Single-Origin Roaster';
    $heroCta = trim((string) ($heroCfg['cta_label'] ?? '')) ?: 'Shop Roasts';
    $heroCtaHref = trim((string) ($heroCfg['cta_url'] ?? '')) ?: $storeCollectionUrl;

    $pool = ($featuredProducts ?? collect())->isNotEmpty()
        ? $featuredProducts
        : (($newArrivals ?? collect())->isNotEmpty() ? $newArrivals : ($products ?? collect()));
    $catalogFeed = collect($products ?? collect())->isNotEmpty() ? $products : $pool;
    $cats = ($vendorCategories ?? collect())->values();

    $fallbackArt = asset('images/theme-editorial/' . ($manifest['layout']['sample_art'] ?? 'fashion-editorial') . '.jpg');
    $heroImg = !empty($heroCfg['image_url']) ? $heroCfg['image_url'] : ($pool->first()?->images?->first()?->url ?? $vendor->banner_url ?? $fallbackArt);
    $pImg = fn ($p, $alt = null) => $p?->images?->first()?->url ?? ($alt ?? $heroImg);
    $pPrice = fn ($p) => $p && ($p->base_price ?? 0) > 0 ? '₹' . number_format($p->base_price / 100, 0) : 'Explore';
    $colTitleLabel = 'Roastery Lots';
    $pdpCtaLabel = 'Select Roast';
    $themeNum = '40';
@endphp
<div data-bespoke-home="colossal-type-collision" data-theme-id="coffee-culture">
    <section class="w-full py-8 sm:py-12 px-4 sm:px-6 lg:px-8 border-b" style="border-color: var(--t-text);" data-k71-hero-stage>
        <div class="max-w-7xl mx-auto space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-mono uppercase font-bold">
                <span style="color: var(--t-accent);">{{ $heroEyebrow }}</span>
                <span style="color: var(--t-muted);">ISSUE // 40</span>
            </div>
            <h1 class="k71-heading text-5xl sm:text-7xl lg:text-8xl leading-[0.88] uppercase tracking-tighter break-words" style="color: var(--t-text);">
                {{ $heroHeadline }}
            </h1>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-end pt-2">
                <div class="lg:col-span-8 aspect-[16/9] overflow-hidden border-2" style="border-color: var(--t-text);" data-k71-hero-media>
                    <img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover">
                </div>
                <div class="lg:col-span-4 p-5 border-2 space-y-4" style="background-color: var(--t-surface); border-color: var(--t-text);">
                    <p class="text-xs sm:text-sm leading-relaxed" style="color: var(--t-text);">{{ $heroSub }}</p>
                    <a href="{{ $storeCollectionUrl }}" class="block w-full py-3 text-center text-xs font-mono font-bold uppercase" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">{{ $heroCta }} →</a>
                </div>
            </div>
        </div>
    </section>
    <section data-k71-hscroll class="w-full py-10 sm:py-14 overflow-hidden border-t" style="border-color: var(--t-border); background-color: var(--t-surface);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-6 flex items-end justify-between gap-4">
        <div>
            <p class="text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--t-accent);">Lateral Journey</p>
            <h2 class="k71-heading text-2xl sm:text-3xl mt-1" style="color: var(--t-text);">Roastery Lots</h2>
        </div>
        <a href="{{ $storeCollectionUrl }}" class="text-xs font-mono uppercase underline" style="color: var(--t-text);">Full Runway →</a>
    </div>
    <div data-k71-hscroll-track class="flex gap-5 px-4 sm:px-6 lg:px-8 overflow-x-auto md:overflow-visible snap-x snap-mandatory k71-no-scrollbar">
        @foreach($catalogFeed->take(6) as $product)
            <div class="w-[74vw] sm:w-[44vw] md:w-[300px] lg:w-[340px] shrink-0 snap-start">
                @include('storefront.themes.bespoke.coffee-culture.card', ['product' => $product])
            </div>
        @endforeach
    </div>
</section>
    <section id="collection" class="w-full py-10 sm:py-14 px-4 sm:px-6 lg:px-8 border-t" style="border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-[11px] font-mono uppercase tracking-[0.2em]" style="color: var(--t-accent);">{{ $heroEyebrow }}</p>
                <h2 class="k71-heading text-2xl sm:text-4xl mt-1" style="color: var(--t-text);">{{ $colTitleLabel }}</h2>
            </div>
            <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-outline text-xs uppercase tracking-wider">Browse All →</a>
        </div>
        @if($catalogFeed->isNotEmpty())
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6" data-k71-stagger-reveal>
                @foreach($catalogFeed->take(8) as $product)
                    @include('storefront.themes.bespoke.coffee-culture.card', ['product' => $product])
                @endforeach
            </div>
        @else
            <div class="p-10 text-center border" style="background-color: var(--t-surface); border-color: var(--t-border);">
                <p class="text-sm" style="color: var(--t-muted);">New releases are being curated for {{ $storeName }}.</p>
            </div>
        @endif
    </div>
</section>
</div>