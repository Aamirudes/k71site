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
@endphp<div data-bespoke-home="swiss-grid-system-16" data-theme-id="sartorial">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-8" data-k71-hero-stage>
        <div class="grid grid-cols-1 lg:grid-cols-12 border" style="border-color: var(--t-text); background-color: var(--t-surface);">
            <div class="lg:col-span-4 p-6 sm:p-8 border-b lg:border-b-0 lg:border-r flex flex-col justify-between" style="border-color: var(--t-text);">
                <div class="space-y-3">
                    <span class="text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--t-accent);">Direction 16 · Grid System</span>
                    <h1 class="k71-heading text-3xl sm:text-5xl leading-none">{{ $heroHeadline }}</h1>
                    <p class="text-xs leading-relaxed pt-2" style="color: var(--t-muted);">{{ $heroSub }}</p>
                </div>
                <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary w-full text-center text-xs font-mono uppercase mt-6">Open Proportion Index →</a>
            </div>
            <div class="lg:col-span-8 aspect-[16/9] overflow-hidden">
                <img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover">
            </div>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 pb-12 space-y-6">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(8) as $product)@include('storefront.themes.bespoke.sartorial.card', ['product' => $product])@endforeach
        </div>
    </section>
</div>