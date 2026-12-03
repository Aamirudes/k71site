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
@endphp<div data-bespoke-home="chrome-atelier-hardware-stage" data-theme-id="chrome-atelier">
    <section class="relative border-b py-10 sm:py-16" style="background-color: var(--t-surface); border-color: var(--t-border);" data-k71-hero-stage>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-6 border overflow-hidden flex flex-col" style="background-color: var(--t-bg); border-color: var(--t-border);">
                <div class="relative w-full" style="min-height: 300px; height: 340px;">
                    <div data-k71-3d-stage="chrome-ribbons" class="absolute inset-0"></div>
                </div>
                <div class="border-t px-4 py-2.5 flex justify-between items-center text-[10px] font-mono uppercase" style="background-color: var(--t-surface); border-color: var(--t-border); color: var(--t-accent);">
                    <span>CHROME ATELIER // PBR IBL GIMBAL</span><span>MACHINED ALLOY SERIES</span>
                </div>
            </div>
            <div class="lg:col-span-6 space-y-5">
                <p class="text-[10px] font-mono uppercase tracking-[0.26em]" style="color: var(--t-accent);">Direction 04 · Chrome Atelier</p>
                <h1 class="k71-heading text-4xl sm:text-6xl leading-[0.96]" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
                <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>

                {{-- Interactive Hardware Inspection Tabs --}}
                <div class="border p-4 space-y-3" style="background-color: var(--t-bg); border-color: var(--t-border);">
                    <div class="flex gap-2 border-b pb-2 text-[10px] font-mono uppercase" style="border-color: var(--t-border);">
                        <button type="button" data-k71-tab-btn="ca" data-panel="ca-chassis" data-active="true" aria-selected="true" class="px-2.5 py-1 border cursor-pointer" style="border-color: var(--t-border);">01 Architecture</button>
                        <button type="button" data-k71-tab-btn="ca" data-panel="ca-inventory" aria-selected="false" class="px-2.5 py-1 border cursor-pointer" style="border-color: var(--t-border);">02 Catalog Specs</button>
                    </div>
                    <div id="ca-chassis" data-k71-tab-panel="ca" class="grid grid-cols-3 gap-3 text-[11px] font-mono">
                        <div><span class="block opacity-60">CHASSIS</span><strong>BRUSHED ALLOY</strong></div>
                        <div><span class="block opacity-60">TOLERANCE</span><strong>CNC MILLED</strong></div>
                        <div><span class="block opacity-60">EDITIONS</span><strong style="color: var(--t-accent);">{{ $catalogFeed->count() }} LIVE</strong></div>
                    </div>
                    <div id="ca-inventory" data-k71-tab-panel="ca" class="hidden grid grid-cols-2 gap-3 text-[11px] font-mono">
                        <div><span class="block opacity-60">DISPATCH</span><strong>INSURED DIRECT</strong></div>
                        <div><span class="block opacity-60">ORIGIN</span><strong>{{ strtoupper($vendor->city ?? 'ATELIER') }}</strong></div>
                    </div>
                </div>
                <a href="{{ $storeCollectionUrl }}" data-k71-sheen class="k71-btn k71-btn-primary k71-sheen-surface text-xs font-mono uppercase">Inspect Catalog →</a>
            </div>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-6">
        <div class="flex items-end justify-between border-b pb-4" style="border-color: var(--t-border);">
            <h2 class="k71-heading text-2xl sm:text-4xl">Precision Lineup</h2>
            <a href="{{ $storeCollectionUrl }}" class="text-xs font-mono underline uppercase">Directory →</a>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(8) as $product)@include('storefront.themes.bespoke.chrome-atelier.card', ['product' => $product])@endforeach
        </div>
    </section>
</div>
