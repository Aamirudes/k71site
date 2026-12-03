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
@endphp<div data-bespoke-home="gallery-01-wall-salon" data-theme-id="forma-gallery">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-16 space-y-12" data-k71-hero-stage>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-end border-b-2 pb-8" style="border-color: var(--t-text);">
            <div class="lg:col-span-8">
                <p class="text-[10px] font-mono uppercase tracking-[0.24em]" style="color: var(--t-accent);">Direction 08 · Gallery 01</p>
                <h1 class="k71-heading text-4xl sm:text-7xl leading-[0.94] mt-2" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
            </div>
            <div class="lg:col-span-4 space-y-3">
                <p class="text-xs leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary text-xs uppercase">Enter Gallery →</a>
            </div>
        </div>

        {{-- Uneven Deliberate Wall-Hung Art Fields --}}
        <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-center" data-k71-stagger-reveal>
            @foreach($pool->take(3) as $idx => $work)
                @php $span = $idx === 0 ? 'md:col-span-6 aspect-[16/10]' : ($idx === 1 ? 'md:col-span-3 aspect-[3/4]' : 'md:col-span-3 aspect-square md:mt-12'); @endphp
                <a href="{{ $prodUrl($work) }}" data-k71-cursor-label="WORK 0{{ $idx + 1 }}" class="group block {{ $span }} border-2 overflow-hidden relative" style="border-color: var(--t-text);">
                    <img src="{{ $pImg($work) }}" alt="{{ $work->title ?? $work->name }}" class="w-full h-full object-cover group-hover:scale-104 transition-transform duration-700">
                    <span class="absolute bottom-2.5 left-2.5 px-2 py-0.5 text-[10px] font-mono" style="background-color: var(--t-bg); color: var(--t-text);">{{ $work->title ?? $work->name }} · {{ $pPrice($work) }}</span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 border-t-2 space-y-6" style="border-color: var(--t-text);">
        <h2 class="k71-heading text-2xl sm:text-3xl uppercase">Catalogued Works</h2>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-6" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(8) as $product)@include('storefront.themes.bespoke.forma-gallery.card', ['product' => $product])@endforeach
        </div>
    </section>
</div>