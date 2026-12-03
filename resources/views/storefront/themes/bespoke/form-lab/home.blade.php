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
@endphp<div data-bespoke-home="form-lab-experimental-collage" data-theme-id="form-lab">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 pt-8 sm:pt-12 pb-12 space-y-8 border-b-2" style="border-color: var(--t-text);" data-k71-hero-stage>
        <div class="flex flex-wrap justify-between items-center text-[10px] font-mono uppercase tracking-[0.24em]" style="color: var(--t-muted);">
            <span>FORM LAB · EXPERIMENTAL STOREFRONT SYSTEM</span><span>GRID EDITION 03</span>
        </div>
        <h1 class="k71-heading text-5xl sm:text-7xl lg:text-8xl uppercase leading-[0.88] tracking-tighter pb-4 border-b-2" style="border-color: var(--t-text); color: var(--t-text);">{{ $heroHeadline }}</h1>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-4 space-y-4">
                <div class="border-2 p-5 space-y-4" style="background-color: var(--t-surface); border-color: var(--t-text);">
                    <span class="text-[10px] font-mono uppercase font-bold" style="color: var(--t-accent);">[01] SYSTEM STATEMENT</span>
                    <p class="text-sm leading-relaxed">{{ $heroSub }}</p>
                    <a href="{{ $storeCollectionUrl }}" data-k71-magnet class="k71-btn k71-btn-primary w-full font-mono text-xs uppercase !rounded-none">ENTER LAB INDEX →</a>
                </div>
                <div class="border-2 p-4 flex justify-between text-xs font-mono" style="border-color: var(--t-text);">
                    <span>UNITS PUBLISHED</span><strong style="color: var(--t-accent);">{{ $catalogFeed->count() }} OBJECTS</strong>
                </div>
            </div>
            <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-6">
                @foreach($pool->take(2) as $ix => $item)
                    <a href="{{ $prodUrl($item) }}" data-k71-cursor-label="UNIT 0{{ $ix + 1 }}"
                       class="block border-2 {{ $ix === 1 ? 'sm:mt-10' : '' }}" style="background-color: var(--t-surface); border-color: var(--t-text);">
                        <div class="aspect-[3/4] overflow-hidden"><img src="{{ $pImg($item) }}" alt="{{ $item->title ?? $item->name }}" class="w-full h-full object-cover hover:scale-105 transition-transform duration-700"></div>
                        <div class="p-3 border-t-2 flex justify-between text-xs font-mono" style="border-color: var(--t-text);"><span class="truncate pr-2">{{ strtoupper($item->title ?? $item->name) }}</span><span>{{ $pPrice($item) }}</span></div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Interactive Switchable Specimen / Grid Feed --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b-2 pb-4" style="border-color: var(--t-text);">
            <h2 class="k71-heading text-2xl sm:text-4xl uppercase">Form Index</h2>
            <div class="flex gap-2 text-[11px] font-mono">
                <button type="button" data-k71-view-toggle="#fl-home-grid" data-group="fl-h" data-mode="grid" aria-pressed="true" data-active="true"
                        class="px-3 py-1.5 border cursor-pointer" style="border-color: var(--t-text);">POSTER GRID</button>
                <button type="button" data-k71-view-toggle="#fl-home-grid" data-group="fl-h" data-mode="list" aria-pressed="false"
                        class="px-3 py-1.5 border cursor-pointer" style="border-color: var(--t-text);">SPECIMEN MATRIX</button>
            </div>
        </div>
        <div id="fl-home-grid" data-view-mode="grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($catalogFeed->take(6) as $product)
                @include('storefront.themes.bespoke.form-lab.card', ['product' => $product])
            @endforeach
        </div>
    </section>
</div>
