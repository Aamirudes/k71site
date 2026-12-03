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
@endphp<div data-bespoke-home="object-gallery-museum-wall" data-theme-id="atelier-blanc">
    <section class="max-w-6xl mx-auto px-4 sm:px-8 lg:px-12 py-12 sm:py-20 space-y-14" data-k71-hero-stage>
        <div class="border-b pb-8 grid grid-cols-1 md:grid-cols-12 gap-6 items-end" style="border-color: var(--t-border);">
            <div class="md:col-span-8 space-y-3">
                <p class="text-[10px] font-mono uppercase tracking-[0.28em]" style="color: var(--t-muted);">Permanent Collection · Industrial Design & Collectible Objects</p>
                <h1 class="k71-heading text-4xl sm:text-6xl leading-[0.96]" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
            </div>
            <div class="md:col-span-4 space-y-3 md:text-right">
                <p class="text-xs leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                <a href="{{ $storeCollectionUrl }}" data-k71-magnetic class="k71-btn k71-btn-primary text-xs uppercase font-mono">Inspect Full Archive →</a>
            </div>
        </div>

        {{-- Sculptural Plinth Study Triptych --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-8 sm:gap-10" data-k71-stagger-reveal>
            @foreach($pool->take(3) as $idx => $obj)
                <a href="{{ $prodUrl($obj) }}" class="group flex flex-col justify-between p-6 border transition-all duration-500 hover:shadow-lg" style="background-color: var(--t-surface); border-color: var(--t-border);">
                    <div class="flex justify-between text-[10px] font-mono pb-4" style="color: var(--t-muted);">
                        <span>OBJ. 0{{ $idx + 1 }}</span>
                        <span>{{ $obj->material ?: ($obj->category?->name ?? 'Edition') }}</span>
                    </div>
                    <div class="aspect-square p-5 border overflow-hidden" style="background-color: var(--t-bg); border-color: var(--t-border);">
                        <img src="{{ $pImg($obj) }}" alt="{{ $obj->title ?? $obj->name }}" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
                    </div>
                    <div class="pt-5 flex items-baseline justify-between gap-2">
                        <h2 class="k71-heading text-base truncate" style="color: var(--t-text);">{{ $obj->title ?? $obj->name }}</h2>
                        <span class="text-xs font-mono shrink-0" style="color: var(--t-muted);">{{ $pPrice($obj) }}</span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    <section class="max-w-6xl mx-auto px-4 sm:px-8 lg:px-12 py-12 border-t space-y-8" style="border-color: var(--t-border);">
        <div class="flex items-end justify-between">
            <h2 class="k71-heading text-2xl sm:text-3xl" style="color: var(--t-text);">Catalogued Pieces</h2>
            <a href="{{ $storeCollectionUrl }}" class="text-xs font-mono underline uppercase">Gallery Index →</a>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-10" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(6) as $product)
                @include('storefront.themes.bespoke.atelier-blanc.card', ['product' => $product])
            @endforeach
        </div>
    </section>
</div>