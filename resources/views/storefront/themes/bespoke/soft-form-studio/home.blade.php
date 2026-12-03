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
@endphp<div data-bespoke-home="soft-form-sanctuary" data-theme-id="soft-form-studio">
    <section class="max-w-6xl mx-auto px-4 sm:px-6 py-10 sm:py-16 space-y-12" data-k71-hero-stage>
        <div class="rounded-3xl border p-6 sm:p-12 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center" style="background-color: var(--t-surface); border-color: var(--t-border);">
            <div class="lg:col-span-6 space-y-5">
                <span class="text-xs tracking-wide block" style="color: var(--t-accent);">Direction 15 · Soft Form</span>
                <h1 class="k71-heading text-4xl sm:text-5xl">{{ $heroHeadline }}</h1>
                <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary rounded-full text-xs">Explore Calm Objects →</a>
            </div>
            <div class="lg:col-span-6 aspect-[4/5] rounded-2xl overflow-hidden"><img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover"></div>
        </div>
        <div class="space-y-6">
            <h2 class="k71-heading text-2xl sm:text-3xl">Everyday Tactile Pieces</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">@foreach($catalogFeed->take(6) as $product)@include('storefront.themes.bespoke.soft-form-studio.card', ['product' => $product])@endforeach</div>
        </div>
    </section>

{{-- editorial-band-added --}}
<section class="max-w-6xl mx-auto px-4 sm:px-6 pb-12"><div class="rounded-3xl border p-8 sm:p-10 text-center space-y-3" style="background-color:var(--t-surface);border-color:var(--t-border);"><p class="text-[11px] uppercase tracking-[0.2em]" style="color:var(--t-accent);">Studio Philosophy</p><h2 class="k71-heading text-2xl sm:text-3xl">Quiet Materials for Daily Living</h2><p class="text-sm max-w-xl mx-auto leading-relaxed" style="color:var(--t-muted);">{{ \Illuminate\Support\Str::limit(strip_tags((string) ($vendor->description ?? 'Calm spatial compositions from our independent workshop.')), 190) }}</p></div></section>
</div>
