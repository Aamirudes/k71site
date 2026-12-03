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
    $heroEyebrow = trim((string) ($heroCfg['eyebrow'] ?? '')) ?: 'Fresh Daily';
    $heroCta = trim((string) ($heroCfg['cta_label'] ?? '')) ?: 'Shop Aisles';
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
    $colTitleLabel = 'All Market Aisles';
    $pdpCtaLabel = 'Add to Basket';
    $themeNum = '38';
@endphp
<div data-bespoke-home="pro-aisle-sidebar-matrix" data-theme-id="fresh-market">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <aside class="lg:col-span-3 p-4 rounded-2xl border space-y-3" style="background-color: var(--t-surface); border-color: var(--t-border);">
            <p class="text-[11px] font-bold uppercase tracking-wider px-2" style="color: var(--t-accent);">Shop by Aisle</p>
            <nav class="flex lg:flex-col gap-1.5 overflow-x-auto pb-1 lg:pb-0">
                <a href="{{ $storeCollectionUrl }}" class="px-3 py-2 rounded-lg text-xs font-bold shrink-0" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">All Departments</a>
                @foreach($cats->take(8) as $cat)
                    <a href="{{ $catUrl($cat) }}" class="px-3 py-2 rounded-lg text-xs font-medium shrink-0 hover:opacity-80" style="background-color: var(--t-bg); color: var(--t-text);">{{ $cat->name }}</a>
                @endforeach
            </nav>
        </aside>
        <div class="lg:col-span-9 space-y-6">
            <div class="rounded-2xl border overflow-hidden grid grid-cols-1 md:grid-cols-12 items-center" style="background-color: var(--t-surface); border-color: var(--t-border);" data-k71-hero-stage>
                <div class="md:col-span-7 p-6 sm:p-8 space-y-3">
                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">{{ $heroEyebrow }}</span>
                    <h1 class="k71-heading text-2xl sm:text-4xl font-bold" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
                    <p class="text-xs sm:text-sm" style="color: var(--t-muted);">{{ $heroSub }}</p>
                    <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary text-xs">{{ $heroCta }}</a>
                </div>
                <div class="md:col-span-5 aspect-[4/3] md:h-full overflow-hidden" data-k71-hero-media>
                    <img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover">
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4" data-k71-stagger-grid>
                @foreach($catalogFeed->take(6) as $product)
                    @include('storefront.themes.bespoke.fresh-market.card', ['product' => $product])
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
                    @include('storefront.themes.bespoke.fresh-market.card', ['product' => $product])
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