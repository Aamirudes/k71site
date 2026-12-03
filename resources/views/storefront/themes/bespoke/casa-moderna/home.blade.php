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
    $heroEyebrow = trim((string) ($heroCfg['eyebrow'] ?? '')) ?: 'Milanese Living';
    $heroCta = trim((string) ($heroCfg['cta_label'] ?? '')) ?: 'Tour Showroom';
    $heroCtaHref = trim((string) ($heroCfg['cta_url'] ?? '')) ?: $storeCollectionUrl;

    $pool = ($featuredProducts ?? collect())->isNotEmpty()
        ? $featuredProducts
        : (($newArrivals ?? collect())->isNotEmpty() ? $newArrivals : ($products ?? collect()));
    $catalogFeed = collect($products ?? collect())->isNotEmpty() ? $products : $pool;
    $newFeed = ($newArrivals ?? collect())->isNotEmpty() ? $newArrivals : $pool;
    $cats = ($vendorCategories ?? collect())->values();

    $fallbackArt = asset('images/theme-editorial/' . ($manifest['layout']['sample_art'] ?? 'fashion-editorial') . '.jpg');
    $heroImg = !empty($heroCfg['image_url']) ? $heroCfg['image_url'] : ($pool->first()?->images?->first()?->url ?? $vendor->banner_url ?? $fallbackArt);
    $pImg = fn ($p, $alt = null) => $p?->images?->first()?->url ?? ($alt ?? $heroImg);
    $pPrice = fn ($p) => $p && ($p->base_price ?? 0) > 0 ? '₹' . number_format($p->base_price / 100, 0) : 'Explore';
    $colTitleLabel = 'Architectural Furniture';
    $pdpCtaLabel = 'Order Piece';
    $themeNum = '28';
@endphp
<div data-bespoke-home="sticky-split-showroom" data-theme-id="casa-moderna">
    <section class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-12 items-start" data-k71-hero-stage>
        <div class="lg:col-span-6 lg:sticky lg:top-14 lg:h-[calc(100vh-3.5rem)] relative overflow-hidden border-b lg:border-b-0 lg:border-r" style="border-color: var(--t-border);" data-k71-hero-media>
            <img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-[60vh] lg:h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/20 to-transparent"></div>
            <div class="absolute inset-x-0 bottom-0 p-6 sm:p-10 text-white space-y-3">
                <p class="text-[10px] uppercase tracking-[0.26em] text-white/80">{{ $heroEyebrow }}</p>
                <h1 class="k71-heading text-3xl sm:text-5xl text-white leading-tight">{{ $heroHeadline }}</h1>
                <a href="{{ $heroCtaHref }}" class="inline-block px-5 py-2.5 text-xs uppercase tracking-[0.18em] font-semibold bg-white text-black">{{ $heroCta }}</a>
            </div>
        </div>
        <div class="lg:col-span-6 p-5 sm:p-8 lg:p-10 space-y-8">
            <div class="space-y-2 pb-6 border-b" style="border-color: var(--t-border);">
                <h2 class="k71-heading text-2xl sm:text-3xl" style="color: var(--t-text);">{{ $colTitleLabel }}</h2>
                <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                @if($cats->isNotEmpty())
                    <div class="flex flex-wrap gap-2 pt-3">
                        @foreach($cats->take(5) as $cat)
                            <a href="{{ $catUrl($cat) }}" class="px-3 py-1 border text-xs" style="border-color: var(--t-border); color: var(--t-text);">{{ $cat->name }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="grid grid-cols-2 gap-4 sm:gap-6" data-k71-stagger-grid>
                @foreach($catalogFeed->take(6) as $product)
                    @include('storefront.themes.bespoke.casa-moderna.card', ['product' => $product])
                @endforeach
            </div>
        </div>
    </section>
    <section id="collection" class="w-full py-10 sm:py-14 px-4 sm:px-6 lg:px-8 border-t" style="border-color: var(--t-border);" data-k71-reveal>
    <div class="max-w-7xl mx-auto space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-[11px] font-mono uppercase tracking-[0.2em]" style="color: var(--t-accent);">{{ $heroEyebrow }}</p>
                <h2 class="k71-heading text-2xl sm:text-4xl mt-1" style="color: var(--t-text);">{{ $colTitleLabel }}</h2>
            </div>
            <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-outline text-xs uppercase tracking-wider">Browse All →</a>
        </div>
        @if($catalogFeed->isNotEmpty())
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6" data-k71-stagger-grid>
                @foreach($catalogFeed->take(8) as $product)
                    @include('storefront.themes.bespoke.casa-moderna.card', ['product' => $product])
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