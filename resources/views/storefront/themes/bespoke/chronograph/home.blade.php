@php
    $storeName = $storeName ?? ($vendor->shop_name ?? 'K71 Store');
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $storeHomeUrl = $storeHomeUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=home') : ($vendor->storefront_url . (!empty($isPreview) ? '?preview=1' : '')));
    $storeCollectionUrl = $storeCollectionUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=collection') : route('storefront.collection', ['slug' => $vendor->slug]) . (!empty($isPreview) ? '?preview=1' : ''));
    $catUrl = fn ($cat) => $storeCollectionUrl . (str_contains($storeCollectionUrl, '?') ? '&' : '?') . 'category=' . urlencode($cat->slug);
    $prodUrl = fn ($p) => $frameBase ? ($frameBase . $frameGlue . 'page=product&product=' . urlencode($p->slug)) : route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $p->slug]) . (!empty($isPreview) ? '?preview=1' : '');
    $cats = ($vendorCategories ?? collect())->values();
    $pool = ($featuredProducts ?? collect())->isNotEmpty() ? $featuredProducts : ($products ?? collect());
    $catalogFeed = collect($products ?? collect())->isNotEmpty() ? $products : $pool;
    $heroCfg = $themeConfig['hero'] ?? [];
    $fallbackArt = asset('images/theme-editorial/' . ($manifest['layout']['sample_art'] ?? 'fashion-editorial') . '.jpg');
    $heroImg = !empty($heroCfg['image_url']) ? $heroCfg['image_url'] : ($pool->first()?->images?->first()?->url ?? $vendor->banner_url ?? $fallbackArt);
    $pImg = fn ($p) => $p?->images?->first()?->url ?? $heroImg;
    $pPrice = fn ($p) => $p && ($p->base_price ?? 0) > 0 ? '₹' . number_format($p->base_price / 100, 0) : 'Price on Request';
    $heroHeadline = trim((string) ($heroCfg['headline'] ?? '')) ?: $storeName;
    $heroSub = trim((string) ($heroCfg['subheadline'] ?? '')) ?: \Illuminate\Support\Str::limit(strip_tags((string) ($vendor->description ?? 'Curated storefront collection.')), 170);
@endphp<div data-bespoke-home="chrome-atelier-metallic-stage" data-theme-id="chronograph">
    <section class="relative border-b py-10 sm:py-16" style="background-color: var(--t-surface); border-color: var(--t-border);" data-k71-hero-stage>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-6 relative min-h-[300px] sm:min-h-[400px] border overflow-hidden flex items-end p-5" style="background-color: var(--t-bg); border-color: var(--t-border);">
                <div data-k71-3d-stage="chrome-ribbons" class="absolute inset-0"></div>
                <div class="relative z-10 flex justify-between w-full text-[10px] font-mono uppercase" style="color: var(--t-accent);">
                    <span>CHROME ATELIER // PBR IBL STAGE</span>
                    <span>POLISHED ALLOY & HOROLOGY</span>
                </div>
            </div>
            <div class="lg:col-span-6 space-y-5">
                <p class="text-[10px] font-mono uppercase tracking-[0.26em]" style="color: var(--t-accent);">Direction 04 · Chrome Atelier</p>
                <h1 class="k71-heading text-4xl sm:text-6xl leading-[0.96]" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
                <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                <div class="grid grid-cols-3 gap-3 py-3 border-y text-[11px] font-mono" style="border-color: var(--t-border);">
                    <div><span class="block opacity-60">FINISH</span><strong style="color: var(--t-text);">BRUSHED STEEL</strong></div>
                    <div><span class="block opacity-60">PRECISION</span><strong style="color: var(--t-text);">CNC ALLOY</strong></div>
                    <div><span class="block opacity-60">CATALOG</span><strong style="color: var(--t-accent);">{{ $catalogFeed->count() }} EDITIONS</strong></div>
                </div>
                <a href="{{ $storeCollectionUrl }}" data-k71-sheen class="k71-btn k71-btn-primary k71-sheen-surface text-xs uppercase font-mono">Inspect Collection →</a>
            </div>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-6">
        <div class="flex items-end justify-between border-b pb-4" style="border-color: var(--t-border);">
            <h2 class="k71-heading text-2xl sm:text-4xl" style="color: var(--t-text);">Precision Inventory</h2>
            <a href="{{ $storeCollectionUrl }}" class="text-xs font-mono underline uppercase">Directory →</a>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(8) as $product)
                @include('storefront.themes.bespoke.chronograph.card', ['product' => $product])
            @endforeach
        </div>
    </section>
</div>