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
@endphp<div data-bespoke-home="prism-studio-refraction" data-theme-id="prism-studio">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-10" data-k71-hero-stage>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">
            <div class="aspect-[4/5] rounded-2xl overflow-hidden border" style="border-color: var(--t-border);"><img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover"></div>
            <div class="order-first md:order-none relative rounded-2xl border p-5 flex flex-col justify-between min-h-[340px] overflow-hidden backdrop-blur-xl" style="background-color: color-mix(in srgb, var(--t-surface) 85%, transparent); border-color: var(--t-border);">
                <div data-k71-3d-stage="transmission-knot" class="absolute inset-0 opacity-90"></div>
                <div class="relative z-10 text-center space-y-1.5 px-4 py-3 rounded-2xl backdrop-blur-md border shadow-xs" style="background-color: color-mix(in srgb, var(--t-bg) 92%, transparent); border-color: var(--t-border);">
                    <span class="text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--t-accent);">Direction 17 · Prism Studio</span>
                    <h1 class="k71-heading text-3xl sm:text-4xl" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
                </div>
                <div class="relative z-10 space-y-3 text-center">
                    <p class="text-xs px-3 py-2 rounded-xl backdrop-blur-md border" style="background-color: color-mix(in srgb, var(--t-bg) 90%, transparent); border-color: var(--t-border); color: var(--t-muted);">{{ $heroSub }}</p>
                    <a href="{{ $storeCollectionUrl }}" data-k71-magnet class="k71-btn k71-btn-primary w-full text-xs">Explore Refractive Series →</a>
                </div>
            </div>
            <div class="aspect-[4/5] rounded-2xl overflow-hidden border" style="border-color: var(--t-border);"><img src="{{ $pImg($pool->skip(1)->first()) }}" alt="{{ $storeName }}" class="w-full h-full object-cover"></div>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(8) as $product)@include('storefront.themes.bespoke.prism-studio.card', ['product' => $product])@endforeach
        </div>
    </section>

{{-- editorial-band-added --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-12"><div class="rounded-3xl border p-6 sm:p-8 flex flex-wrap items-center justify-between gap-4 backdrop-blur-md" style="background-color:color-mix(in srgb, var(--t-surface) 85%, transparent);border-color:var(--t-border);"><div><span class="text-[10px] font-mono uppercase tracking-[0.2em]" style="color:var(--t-accent);">Refraction Index</span><h2 class="k71-heading text-2xl mt-1">Optical &amp; Faceted Series</h2></div><div class="flex flex-wrap gap-2">@foreach($cats->take(4) as $cat)<a href="{{ $catUrl($cat) }}" class="px-3.5 py-1.5 rounded-full border text-xs" style="border-color:var(--t-border);">{{ $cat->name }}</a>@endforeach</div></div></section>
</div>
