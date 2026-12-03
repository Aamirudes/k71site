@php
    $storeName = $storeName ?? ($vendor->shop_name ?? 'K71 Studio');
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $storeHomeUrl = $storeHomeUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=home') : ($vendor->storefront_url . (!empty($isPreview) ? '?preview=1' : '')));
    $storeCollectionUrl = $storeCollectionUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=collection') : route('storefront.collection', ['slug' => $vendor->slug]) . (!empty($isPreview) ? '?preview=1' : ''));
    $catUrl = fn ($cat) => $storeCollectionUrl . (str_contains($storeCollectionUrl, '?') ? '&' : '?') . 'category=' . urlencode($cat->slug);
    $prodUrl = fn ($p) => $frameBase ? ($frameBase . $frameGlue . 'page=product&product=' . urlencode($p->slug)) : route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $p->slug]) . (!empty($isPreview) ? '?preview=1' : '');
    $heroCfg = $themeConfig['hero'] ?? [];
    $heroHeadline = trim((string) ($heroCfg['headline'] ?? '')) ?: $storeName;
    $heroSub = trim((string) ($heroCfg['subheadline'] ?? '')) ?: \Illuminate\Support\Str::limit(strip_tags((string) ($vendor->description ?? 'Independently engineered commerce through K71 Marketplace.')), 180);
    $cats = ($vendorCategories ?? collect())->values();
    $pool = ($featuredProducts ?? collect())->isNotEmpty() ? $featuredProducts : ($products ?? collect());
    $catalogFeed = collect($products ?? collect())->isNotEmpty() ? $products : $pool;
    $fallbackArt = asset('images/theme-editorial/' . ($manifest['layout']['sample_art'] ?? 'fashion-editorial') . '.jpg');
    $heroImg = !empty($heroCfg['image_url']) ? $heroCfg['image_url'] : ($pool->first()?->images?->first()?->url ?? $vendor->banner_url ?? $fallbackArt);
    $pImg = fn ($p) => $p?->images?->first()?->url ?? $fallbackArt;
    $pPrice = fn ($p) => $p && ($p->base_price ?? 0) > 0 ? '₹' . number_format($p->base_price / 100, 0) : 'Price on Request';
    $items = $products ?? collect();
    $activeCatSlug = $activeCategorySlug ?? request('category');
    $activeCatObj = $cats->firstWhere('slug', $activeCatSlug);
@endphp<div data-bespoke-home="flux-market-drop-poster" data-theme-id="flux-market">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-10 border-b-2" style="border-color: var(--t-text);" data-k71-hero-stage>
        <div class="space-y-4">
            <span class="text-[11px] font-mono uppercase font-bold" style="color: var(--t-accent);">Direction 19 · Flux Market</span>
            <h1 class="k71-heading text-5xl sm:text-7xl lg:text-8xl uppercase leading-[0.88] tracking-tight">{{ $heroHeadline }}</h1>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-end">
            <div class="lg:col-span-8 aspect-[16/9] border-2 overflow-hidden" style="border-color: var(--t-text);"><img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover"></div>
            <div class="lg:col-span-4 border-2 p-5 space-y-4" style="background-color: var(--t-surface); border-color: var(--t-text);">
                <p class="text-sm" style="color: var(--t-muted);">{{ $heroSub }}</p>
                <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary w-full font-mono text-xs uppercase !rounded-none">Enter Drop Index →</a>
            </div>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-6">
        <div class="flex justify-between items-baseline"><h2 class="k71-heading text-3xl uppercase">Latest Drops</h2><a href="{{ $storeCollectionUrl }}" class="font-mono text-xs uppercase underline">View Feed →</a></div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(8) as $product)@include('storefront.themes.bespoke.flux-market.card', ['product' => $product])@endforeach
        </div>
    </section>
</div>
