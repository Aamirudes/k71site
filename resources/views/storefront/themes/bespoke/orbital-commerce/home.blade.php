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
@endphp<div data-bespoke-home="orbital-meridian-stage" data-theme-id="orbital-commerce">
    <section class="relative overflow-hidden border-b py-12 sm:py-16" style="border-color: var(--t-border);" data-k71-hero-stage>
        <div data-k71-3d-stage="meridian-orbit-rig" class="absolute inset-0 pointer-events-none"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-6 space-y-5 p-6 rounded-xl border" style="background: rgba(10, 15, 20, 0.72); border-color: var(--t-border); backdrop-filter: blur(8px);">
                <span class="text-[10px] font-mono uppercase tracking-[0.26em]" style="color: var(--t-accent);">Direction 14 · Orbital Commerce</span>
                <h1 class="k71-heading text-4xl sm:text-6xl uppercase leading-[0.94]">{{ $heroHeadline }}</h1>
                <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                <a href="{{ $storeCollectionUrl }}" data-k71-sheen class="k71-btn k71-btn-primary k71-sheen-surface text-xs font-mono uppercase">Launch Catalog →</a>
            </div>
            <div class="lg:col-span-6 aspect-[16/10] rounded-xl border overflow-hidden" style="min-height: 220px; border-color: var(--t-border); background-color: var(--t-surface);">
                <img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover">
            </div>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-6">
        <h2 class="k71-heading text-2xl sm:text-3xl uppercase">Orbital Inventory</h2>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(8) as $product)@include('storefront.themes.bespoke.orbital-commerce.card', ['product' => $product])@endforeach
        </div>
    </section>

{{-- editorial-band-added --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-12"><div class="border rounded-xl p-6 sm:p-8 grid grid-cols-1 md:grid-cols-3 gap-6 font-mono text-xs" style="background-color:var(--t-surface);border-color:var(--t-border);"><div><span style="color:var(--t-accent);">ORBITAL COORD</span><p class="mt-1" style="color:var(--t-muted);">Three.js celestial horizon + low-friction cart dispatch.</p></div><div><span style="color:var(--t-accent);">ACTIVE PODS</span><p class="mt-1" style="color:var(--t-muted);">{{ $catalogFeed->count() }} hardware & performance items online.</p></div><div><span style="color:var(--t-accent);">SECTOR</span><p class="mt-1" style="color:var(--t-muted);">{{ $vendor->city ?? 'Flagship Hub' }}</p></div></div></section>
</div>
