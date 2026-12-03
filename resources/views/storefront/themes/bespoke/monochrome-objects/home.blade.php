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
@endphp<div data-bespoke-home="monochrome-objects-grid-system" data-theme-id="monochrome-objects" class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-12">
    <section class="grid grid-cols-1 lg:grid-cols-12 border" style="border-color: var(--t-text);" data-k71-hero-stage>
        <div class="lg:col-span-6 p-6 sm:p-10 flex flex-col justify-between gap-8 border-b lg:border-b-0 lg:border-r" style="border-color: var(--t-text);">
            <span class="text-[10px] font-mono uppercase tracking-[0.26em]" style="color: var(--t-muted);">Direction 12 · Monochrome Objects</span>
            <h1 class="k71-heading text-4xl sm:text-6xl uppercase tracking-tight">{{ $heroHeadline }}</h1>
            <div class="flex items-center justify-between pt-4 border-t" style="border-color: var(--t-text);">
                <span class="text-xs font-mono">{{ $catalogFeed->count() }} OBJECTS INDEXED</span>
                <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary font-mono text-xs uppercase !rounded-none">View Directory →</a>
            </div>
        </div>
        <div class="lg:col-span-6 aspect-[4/3] overflow-hidden"><img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover grayscale contrast-125"></div>
    </section>

    <section class="grid grid-cols-2 lg:grid-cols-4 border-t border-l" style="border-color: var(--t-text);" data-k71-stagger-reveal>
        @foreach($catalogFeed->take(8) as $product)@include('storefront.themes.bespoke.monochrome-objects.card', ['product' => $product])@endforeach
    </section>

{{-- editorial-band-added --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-10"><div class="border p-6 grid grid-cols-1 md:grid-cols-3 gap-6 font-mono text-xs" style="border-color:var(--t-text);"><div><strong>01 // DISCIPLINE</strong><p class="mt-1" style="color:var(--t-muted);">High-contrast tabular organization with zero chromatic distraction.</p></div><div><strong>02 // ARCHIVE</strong><p class="mt-1" style="color:var(--t-muted);">{{ $catalogFeed->count() }} catalogued objects ready for direct dispatch.</p></div><div><strong>03 // FULFILLMENT</strong><p class="mt-1" style="color:var(--t-muted);">Origin: {{ strtoupper($vendor->city ?? 'INDIA') }}</p></div></div></section>
</div>
