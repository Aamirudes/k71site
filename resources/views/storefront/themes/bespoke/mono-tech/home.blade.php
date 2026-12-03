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
@endphp<div data-bespoke-home="monochrome-objects-cellular-grid" data-theme-id="mono-tech">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-px bg-black border border-black" data-k71-hero-stage>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-px bg-black">
            <div class="lg:col-span-6 bg-white p-6 sm:p-10 flex flex-col justify-between text-black">
                <span class="text-[10px] font-mono uppercase tracking-[0.24em]">Direction 12 · Monochrome Objects</span>
                <h1 class="k71-heading text-4xl sm:text-6xl uppercase tracking-tight leading-[0.94] py-6">{{ $heroHeadline }}</h1>
                <div class="flex items-center justify-between pt-4 border-t border-black">
                    <span class="text-xs font-mono">{{ $catalogFeed->count() }} OBJECTS INDEXED</span>
                    <a href="{{ $storeCollectionUrl }}" class="px-4 py-2 bg-black text-white text-xs font-mono uppercase">View All →</a>
                </div>
            </div>
            <div class="lg:col-span-6 bg-white aspect-[4/3] overflow-hidden">
                <img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover grayscale contrast-125">
            </div>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-black" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(8) as $product)@include('storefront.themes.bespoke.mono-tech.card', ['product' => $product])@endforeach
        </div>
    </section>
</div>