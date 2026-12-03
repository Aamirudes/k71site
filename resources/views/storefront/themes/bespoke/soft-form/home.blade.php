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
@endphp<div data-bespoke-home="soft-form-tactile-calm" data-theme-id="soft-form">
    <section class="max-w-6xl mx-auto px-4 sm:px-6 py-10 sm:py-16" data-k71-hero-stage>
        <div class="rounded-[2.5rem] border p-6 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center" style="background-color: var(--t-surface); border-color: var(--t-border);">
            <div class="lg:col-span-6 space-y-4">
                <span class="text-xs font-medium" style="color: var(--t-accent);">Direction 15 · Soft Form</span>
                <h1 class="k71-heading text-4xl sm:text-5xl leading-tight">{{ $heroHeadline }}</h1>
                <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary rounded-full text-xs">Explore Calm Objects →</a>
            </div>
            <div class="lg:col-span-6 aspect-square rounded-[2rem] overflow-hidden border" style="border-color: var(--t-border);" data-k71-parallax-y="-16">
                <img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover">
            </div>
        </div>
    </section>

    <section class="max-w-6xl mx-auto px-4 sm:px-6 py-8 space-y-8">
        <h2 class="k71-heading text-2xl sm:text-3xl">Everyday Tactile Pieces</h2>
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-6" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(6) as $product)@include('storefront.themes.bespoke.soft-form.card', ['product' => $product])@endforeach
        </div>
    </section>
</div>