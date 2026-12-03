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
@endphp<div data-bespoke-home="edition-house-broadsheet-cover" data-theme-id="edition-house" class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-12">
    <section class="border-b-2 pb-10 space-y-6" style="border-color: var(--t-text);" data-k71-hero-stage>
        <p class="text-[10px] font-mono uppercase tracking-[0.26em]" style="color: var(--t-accent);">Issue Vol. IV · Lead Editorial</p>
        <h1 class="k71-heading text-5xl sm:text-7xl leading-[0.94]">{{ $heroHeadline }}</h1>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 pt-4">
            <div class="lg:col-span-7 space-y-3">
                <div class="aspect-[16/10] overflow-hidden border" style="border-color: var(--t-border);"><img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover"></div>
                <p class="text-sm italic border-l-2 pl-4" style="border-color: var(--t-accent); color: var(--t-muted);">"{{ $heroSub }}"</p>
            </div>
            <div class="lg:col-span-5 lg:border-l lg:pl-8 space-y-4 flex flex-col justify-between" style="border-color: var(--t-border);">
                <div class="space-y-3">
                    <p class="text-[10px] font-mono uppercase tracking-[0.2em] border-b pb-2" style="border-color: var(--t-border);">Dispatches &amp; Releases</p>
                    @foreach($pool->take(4) as $ix => $art)
                        <a href="{{ $prodUrl($art) }}" class="flex items-baseline justify-between gap-3 py-2 border-b hover:opacity-70" style="border-color: var(--t-border);">
                            <div><span class="text-[10px] font-mono block" style="color: var(--t-accent);">ARTICLE 0{{ $ix + 1 }}</span><strong class="k71-heading text-base">{{ $art->title }}</strong></div>
                            <span class="text-xs font-mono shrink-0">{{ $pPrice($art) }}</span>
                        </a>
                    @endforeach
                </div>
                <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary w-full font-mono text-xs uppercase !rounded-none">Read Complete Issue →</a>
            </div>
        </div>
    </section>

    <section class="space-y-6">
        <h2 class="k71-heading text-3xl sm:text-4xl">Archive Clippings</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(6) as $product)@include('storefront.themes.bespoke.edition-house.card', ['product' => $product])@endforeach
        </div>
    </section>
</div>
