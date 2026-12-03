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
@endphp<div data-bespoke-home="objects-in-motion-showroom" data-theme-id="motion-lab">
    <section class="relative overflow-hidden border-b py-10 sm:py-16" style="background-color: var(--t-surface); border-color: var(--t-border);" data-k71-hero-stage>
        <div data-k71-3d-stage="wind-tunnel-particles" data-k71-3d-desktop-only class="absolute inset-0 opacity-70 pointer-events-none"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-6 space-y-4">
                <span class="px-3 py-1 border text-[10px] font-mono uppercase font-bold inline-block" style="border-color: var(--t-accent); color: var(--t-accent);">Direction 10 · Objects in Motion</span>
                <h1 class="k71-heading text-4xl sm:text-6xl uppercase leading-[0.94]">{{ $heroHeadline }}</h1>
                <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                <a href="{{ $storeCollectionUrl }}" data-k71-magnetic class="k71-btn k71-btn-primary text-xs font-mono uppercase">Launch Showroom →</a>
            </div>
            <div class="lg:col-span-6 aspect-[16/10] overflow-hidden border-2" style="border-color: var(--t-accent);" data-k71-parallax-y="-20">
                <img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover">
            </div>
        </div>
    </section>

    <section data-k71-hscroll class="py-12 overflow-hidden border-b" style="border-color: var(--t-border);">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 mb-6 flex justify-between items-end">
            <h2 class="k71-heading text-2xl sm:text-4xl">Showroom Sequence</h2>
            <a href="{{ $storeCollectionUrl }}" class="text-xs font-mono underline uppercase">All →</a>
        </div>
        <div data-k71-hscroll-track class="flex gap-5 px-4 sm:px-6 overflow-x-auto md:overflow-visible snap-x snap-mandatory k71-no-scrollbar">
            @foreach($catalogFeed->take(6) as $product)
                <div class="w-[75vw] sm:w-[44vw] md:w-[320px] shrink-0 snap-start">@include('storefront.themes.bespoke.motion-lab.card', ['product' => $product])</div>
            @endforeach
        </div>
    </section>
</div>