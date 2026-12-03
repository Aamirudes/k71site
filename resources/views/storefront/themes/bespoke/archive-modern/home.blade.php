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
@endphp<div data-bespoke-home="archive-modern-vault" data-theme-id="archive-modern" class="p-6 sm:p-10 lg:p-14 space-y-12">
    <section class="border-b pb-10 space-y-6" style="border-color: var(--t-border);" data-k71-hero-stage>
        <div class="flex flex-wrap justify-between items-end gap-4">
            <div><span class="text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--t-muted);">Direction 18 · Archive Modern</span><h1 class="k71-heading text-4xl sm:text-6xl mt-1">{{ $heroHeadline }}</h1></div>
            <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary text-xs font-mono uppercase">Inspect Collector Vault →</a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach($pool->take(2) as $ix => $archPiece)
                <a href="{{ $prodUrl($archPiece) }}" class="border grid grid-cols-12 group overflow-hidden" style="background-color: var(--t-surface); border-color: var(--t-border);">
                    <div class="col-span-5 aspect-square overflow-hidden"><img src="{{ $pImg($archPiece) }}" alt="{{ $archPiece->title }}" class="w-full h-full object-cover group-hover:scale-104 transition-transform duration-500"></div>
                    <div class="col-span-7 p-4 flex flex-col justify-between">
                        <div><span class="text-[10px] font-mono" style="color: var(--t-accent);">ARCHIVE #0{{ $ix + 1 }}</span><h2 class="k71-heading text-lg mt-1">{{ $archPiece->title }}</h2><p class="text-[11px] font-mono mt-1" style="color: var(--t-muted);">Ref: {{ $archPiece->sku ?? ('ARC-' . $ix) }}</p></div>
                        <span class="text-xs font-mono font-bold">{{ $pPrice($archPiece) }} →</span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6" data-k71-stagger-reveal>
        @foreach($catalogFeed->take(6) as $product)@include('storefront.themes.bespoke.archive-modern.card', ['product' => $product])@endforeach
    </section>
</div>
