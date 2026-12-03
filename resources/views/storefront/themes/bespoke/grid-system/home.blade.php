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
@endphp<div data-bespoke-home="grid-system-swiss" data-theme-id="grid-system" class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-12">
    <section class="grid grid-cols-1 lg:grid-cols-12 border" style="border-color: var(--t-text);" data-k71-hero-stage>
        <div class="lg:col-span-4 p-6 sm:p-8 border-b lg:border-b-0 lg:border-r flex flex-col justify-between gap-6" style="background-color: var(--t-surface); border-color: var(--t-text);">
            <div class="space-y-3">
                <span class="text-[10px] font-mono uppercase tracking-[0.26em]" style="color: var(--t-accent);">Direction 16 · Grid System</span>
                <h1 class="k71-heading text-4xl sm:text-5xl leading-none">{{ $heroHeadline }}</h1>
                <p class="text-xs sm:text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
            </div>
            <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary font-mono text-xs uppercase !rounded-none">Open Grid Index →</a>
        </div>
        <div class="lg:col-span-8 aspect-[16/10] overflow-hidden"><img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover"></div>
    </section>

    <section class="grid grid-cols-2 lg:grid-cols-4 gap-6">@foreach($catalogFeed->take(8) as $product)@include('storefront.themes.bespoke.grid-system.card', ['product' => $product])@endforeach</section>

{{-- editorial-band-added --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-10"><div class="border p-6 grid grid-cols-2 md:grid-cols-4 gap-4 font-mono text-xs" style="background-color:var(--t-surface);border-color:var(--t-text);"><div><span class="opacity-60 block">SYSTEM</span><strong>12-COL SWISS</strong></div><div><span class="opacity-60 block">INVENTORY</span><strong>{{ $catalogFeed->count() }} ITEMS</strong></div><div><span class="opacity-60 block">SECTIONS</span><strong>{{ max(1, $cats->count()) }}</strong></div><div><span class="opacity-60 block">WORKSHOP</span><strong>{{ strtoupper($vendor->city ?? 'STUDIO') }}</strong></div></div></section>
</div>
