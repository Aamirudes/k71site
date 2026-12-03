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
@endphp<div data-bespoke-home="archive-modern-placard-ledger" data-theme-id="artifact">
    <section class="max-w-6xl mx-auto px-4 sm:px-8 py-10 space-y-10" data-k71-hero-stage>
        <div class="border-b pb-6 flex flex-wrap justify-between items-end gap-4" style="border-color: var(--t-border);">
            <div>
                <p class="text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--t-accent);">Direction 18 · Archive Modern</p>
                <h1 class="k71-heading text-4xl sm:text-6xl mt-1">{{ $heroHeadline }}</h1>
            </div>
            <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary text-xs font-mono uppercase">Inspect Provenance Vault →</a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach($pool->take(2) as $idx => $art)
                <a href="{{ $prodUrl($art) }}" class="group grid grid-cols-1 sm:grid-cols-2 border overflow-hidden" style="background-color: var(--t-surface); border-color: var(--t-border);">
                    <div class="aspect-square overflow-hidden"><img src="{{ $pImg($art) }}" alt="{{ $art->title ?? $art->name }}" class="w-full h-full object-cover group-hover:scale-104 transition-transform duration-700"></div>
                    <div class="p-5 flex flex-col justify-between font-mono text-xs">
                        <div>
                            <span style="color: var(--t-accent);">ARCHIVE #0{{ $idx + 1 }}</span>
                            <h2 class="k71-heading text-lg mt-2" style="color: var(--t-text);">{{ $art->title ?? $art->name }}</h2>
                            <p class="mt-2 font-sans" style="color: var(--t-muted);">{{ $art->sku ? 'Ref: ' . $art->sku : 'Catalogued collector edition.' }}</p>
                        </div>
                        <span class="font-bold pt-4">{{ $pPrice($art) }} →</span>
                    </div>
                </a>
            @endforeach
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-6" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(6) as $product)@include('storefront.themes.bespoke.artifact.card', ['product' => $product])@endforeach
        </div>
    </section>
</div>