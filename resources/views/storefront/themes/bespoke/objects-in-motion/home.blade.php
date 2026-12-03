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
@endphp<div data-bespoke-home="objects-in-motion-showroom" data-theme-id="objects-in-motion">
    <section class="relative overflow-hidden border-b py-12 sm:py-16" style="background-color: var(--t-surface); border-color: var(--t-border);" data-k71-hero-stage>
        <div data-k71-3d-stage="wind-tunnel-particles" class="absolute inset-0 pointer-events-none"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-5 space-y-5">
                <span class="px-2.5 py-1 border text-[10px] font-mono uppercase" style="border-color: var(--t-accent); color: var(--t-accent);">Direction 10 · Objects in Motion</span>
                <h1 class="k71-heading text-4xl sm:text-6xl uppercase leading-[0.94]">{{ $heroHeadline }}</h1>
                <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                <a href="{{ $storeCollectionUrl }}" data-k71-magnet class="k71-btn k71-btn-primary text-xs font-mono uppercase">Launch Showroom →</a>
            </div>
            <div class="lg:col-span-7 aspect-[16/10] border-2 overflow-hidden shadow-lg" style="border-color: var(--t-accent);">
                <img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover">
            </div>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-6">
        <div class="flex items-end justify-between"><h2 class="k71-heading text-2xl sm:text-4xl">Showroom Objects</h2><a href="{{ $storeCollectionUrl }}" class="text-xs font-mono underline uppercase">All →</a></div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(8) as $product)@include('storefront.themes.bespoke.objects-in-motion.card', ['product' => $product])@endforeach
        </div>
    </section>

{{-- editorial-band-added --}}
<section class="border-t py-10 px-4 sm:px-6" style="border-color:var(--t-border);background-color:var(--t-surface);"><div class="max-w-7xl mx-auto grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs font-mono"><div class="p-4 border" style="border-color:var(--t-border);"><span class="opacity-60 block">INDEX</span><strong>{{ $catalogFeed->count() }} MODELS</strong></div><div class="p-4 border" style="border-color:var(--t-border);"><span class="opacity-60 block">CATEGORIES</span><strong>{{ max(1, $cats->count()) }} LINES</strong></div><div class="p-4 border" style="border-color:var(--t-border);"><span class="opacity-60 block">STAGE</span><strong>AERO 3D</strong></div><div class="p-4 border" style="border-color:var(--t-border);"><span class="opacity-60 block">ORIGIN</span><strong>{{ strtoupper($vendor->city ?? 'STUDIO') }}</strong></div></div></section>
</div>
