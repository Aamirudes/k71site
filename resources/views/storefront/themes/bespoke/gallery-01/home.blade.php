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
@endphp<div data-bespoke-home="gallery-01-exhibition-wall" data-theme-id="gallery-01" data-k71-gallery-stage data-light-tone="daylight" class="transition-colors duration-500">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 pt-10 pb-14 space-y-10" data-k71-hero-stage>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-end border-b pb-8" style="border-color: var(--t-border);">
            <div class="lg:col-span-7">
                <span class="text-[10px] font-mono uppercase tracking-[0.26em]" style="color: var(--t-accent);">Exhibition 08 · Collectible Space</span>
                <h1 class="k71-heading text-5xl sm:text-7xl leading-none mt-2">{{ $heroHeadline }}</h1>
            </div>
            <div class="lg:col-span-5 space-y-3">
                <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                {{-- ThreeUI Dayward-inspired interactive Gallery Wash Switcher --}}
                <div class="flex flex-wrap items-center gap-2 text-[10px] font-mono uppercase">
                    <span style="color: var(--t-muted);">Room Light:</span>
                    <button type="button" data-k71-wash-btn="daylight" aria-pressed="true" class="px-2.5 py-1 border cursor-pointer" style="border-color: var(--t-border);">Daylight</button>
                    <button type="button" data-k71-wash-btn="tungsten" aria-pressed="false" class="px-2.5 py-1 border cursor-pointer" style="border-color: var(--t-border);">Warm 2700K</button>
                    <button type="button" data-k71-wash-btn="nocturne" aria-pressed="false" class="px-2.5 py-1 border cursor-pointer" style="border-color: var(--t-border);">Nocturne</button>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            <div class="lg:col-span-4 relative min-h-[260px] border p-5 flex items-end overflow-hidden" style="background-color: var(--t-surface); border-color: var(--t-border);">
                <div data-k71-3d-stage="dayward-lamp-beam" class="absolute inset-0"></div>
                <div class="relative z-10 flex justify-between w-full text-[10px] font-mono uppercase" style="color: var(--t-accent);"><span>DIFFUSER 08</span><a href="{{ $storeCollectionUrl }}" class="underline">OPEN GALLERY →</a></div>
            </div>
            <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-6">
                @foreach($pool->take(2) as $ix => $plinth)
                    <a href="{{ $prodUrl($plinth) }}" data-k71-cursor-label="WORK 0{{ $ix + 1 }}" class="border p-3 group" style="background-color: var(--t-surface); border-color: var(--t-border);">
                        <div class="aspect-[4/3] overflow-hidden"><img src="{{ $pImg($plinth) }}" alt="{{ $plinth->title }}" class="w-full h-full object-cover group-hover:scale-104 transition-transform duration-700"></div>
                        <div class="pt-3 flex justify-between text-xs font-mono"><span class="truncate pr-2">{{ $plinth->title }}</span><span>{{ $pPrice($plinth) }}</span></div>
                    </a>
                @endforeach
            </div>
        </div>

        <div class="pt-6 border-t space-y-6" style="border-color: var(--t-border);">
            <h2 class="k71-heading text-2xl sm:text-3xl uppercase">Catalogued Works</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5" data-k71-stagger-reveal>
                @foreach($catalogFeed->take(8) as $product)@include('storefront.themes.bespoke.gallery-01.card', ['product' => $product])@endforeach
            </div>
        </div>
    </section>
</div>
