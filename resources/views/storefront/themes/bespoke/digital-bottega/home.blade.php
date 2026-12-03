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
@endphp<div data-bespoke-home="digital-bottega-craft" data-theme-id="digital-bottega">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-10" data-k71-hero-stage>
        <div class="border border-dashed p-6 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center" style="background-color: var(--t-surface); border-color: var(--t-border);">
            <div class="lg:col-span-5 space-y-4">
                <span class="text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--t-accent);">Direction 13 · Digital Bottega</span>
                <h1 class="k71-heading text-4xl sm:text-5xl">{{ $heroHeadline }}</h1>
                <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary rounded-full text-xs">Explore Craft Lots →</a>
            </div>
            <div class="lg:col-span-7 grid grid-cols-2 gap-3" data-k71-stagger-reveal>
                @foreach($pool->take(4) as $i => $gp)
                    <a href="{{ $prodUrl($gp) }}" data-k71-magnifier class="aspect-[4/3] overflow-hidden border block cursor-crosshair" style="border-color: var(--t-border);">
                        <img src="{{ $pImg($gp) }}" alt="{{ $gp->title }}" class="w-full h-full object-cover hover:scale-105 transition-transform duration-500">
                    </a>
                @endforeach
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach($catalogFeed->take(8) as $product)@include('storefront.themes.bespoke.digital-bottega.card', ['product' => $product])@endforeach
        </div>
    </section>
</div>
