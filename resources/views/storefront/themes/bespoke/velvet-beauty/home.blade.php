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
@endphp<div data-bespoke-home="velvet-house-editorial" data-theme-id="velvet-beauty">
    <section class="relative overflow-hidden border-b py-10 sm:py-16" style="border-color: var(--t-border);" data-k71-hero-stage>
        <div data-k71-3d-stage="ink-fluid-wave" class="absolute inset-0 pointer-events-none opacity-45"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-5 space-y-5">
                <span class="text-[10px] uppercase tracking-[0.26em] block" style="color: var(--t-accent);">Direction 05 · Velvet House</span>
                <h1 class="k71-heading text-4xl sm:text-6xl leading-[0.98]" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
                <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                <a href="{{ $storeCollectionUrl }}" data-k71-magnetic class="k71-btn k71-btn-primary rounded-full text-xs uppercase tracking-[0.18em]">Explore Maison Edit →</a>
            </div>
            <div class="lg:col-span-7 grid grid-cols-2 gap-4 sm:gap-6 items-end">
                <div class="aspect-[3/4] rounded-t-full overflow-hidden border p-2" style="background-color: var(--t-surface); border-color: var(--t-border);">
                    <img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover rounded-t-full">
                </div>
                <div class="aspect-[4/5] rounded-2xl overflow-hidden border" style="border-color: var(--t-border);">
                    <img src="{{ $pImg($pool->skip(1)->first()) }}" alt="{{ $storeName }}" class="w-full h-full object-cover">
                </div>
            </div>
        </div>
    </section>

    <section data-k71-hscroll class="w-full py-10 border-b overflow-hidden" style="background-color: var(--t-surface); border-color: var(--t-border);">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 mb-5 flex items-end justify-between">
            <h2 class="k71-heading text-xl sm:text-3xl" style="color: var(--t-text);">Sensory Capsule Edit</h2>
            <a href="{{ $storeCollectionUrl }}" class="text-xs uppercase tracking-widest underline" style="color: var(--t-accent);">All Shades →</a>
        </div>
        <div data-k71-hscroll-track class="flex gap-4 px-4 sm:px-6 overflow-x-auto md:overflow-visible snap-x snap-mandatory k71-no-scrollbar">
            @foreach($catalogFeed->take(6) as $ritual)
                <a href="{{ $prodUrl($ritual) }}" class="w-[68vw] sm:w-[38vw] md:w-[260px] shrink-0 snap-start border rounded-2xl overflow-hidden group" style="background-color: var(--t-bg); border-color: var(--t-border);">
                    <div class="aspect-[4/5] overflow-hidden"><img src="{{ $pImg($ritual) }}" alt="{{ $ritual->title ?? $ritual->name }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"></div>
                    <div class="p-3 flex justify-between text-xs"><span class="k71-heading truncate pr-2">{{ $ritual->title ?? $ritual->name }}</span><span class="font-mono shrink-0" style="color: var(--t-accent);">{{ $pPrice($ritual) }}</span></div>
                </a>
            @endforeach
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-8">
        <div class="flex items-end justify-between border-b pb-4" style="border-color: var(--t-border);">
            <h2 class="k71-heading text-2xl sm:text-4xl" style="color: var(--t-text);">Signature Offerings</h2>
            <a href="{{ $storeCollectionUrl }}" class="text-xs uppercase tracking-widest underline" style="color: var(--t-accent);">All Shades →</a>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(8) as $product)
                @include('storefront.themes.bespoke.velvet-beauty.card', ['product' => $product])
            @endforeach
        </div>
    </section>
</div>