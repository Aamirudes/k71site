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
@endphp<div data-bespoke-home="future-objects-hardware-lab" data-theme-id="pixel-foundry">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-10" data-k71-hero-stage>
        <div class="grid grid-cols-1 lg:grid-cols-12 border" style="border-color: var(--t-border); background-color: var(--t-surface);">
            <div class="lg:col-span-6 p-6 sm:p-10 flex flex-col justify-between border-b lg:border-b-0 lg:border-r" style="border-color: var(--t-border);">
                <div class="space-y-3">
                    <span class="text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--t-accent);">Direction 07 · Future Objects</span>
                    <h1 class="k71-heading text-3xl sm:text-5xl leading-none" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
                    <p class="text-xs sm:text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                </div>
                <div class="pt-6"><a href="{{ $storeCollectionUrl }}" data-k71-magnetic class="k71-btn k71-btn-primary text-xs font-mono uppercase">Explore Hardware →</a></div>
            </div>
            <div class="lg:col-span-6 relative min-h-[300px] overflow-hidden">
                <img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover opacity-80">
                <div data-k71-3d-stage="future-lattice" class="absolute inset-0 pointer-events-none"></div>
            </div>
        </div>

        {{-- Real Product Spec Comparison Strip (strictly from real catalog items) --}}
        @if($catalogFeed->count() >= 2)
            @php $c1 = $catalogFeed->first(); $c2 = $catalogFeed->skip(1)->first(); @endphp
            <div class="border overflow-x-auto" style="border-color: var(--t-border); background-color: var(--t-surface);">
                <div class="px-4 py-2.5 border-b text-[10px] font-mono uppercase flex justify-between" style="border-color: var(--t-border); color: var(--t-accent);">
                    <span>Direct Unit Specification Comparison</span>
                    <span>REAL CATALOG METRICS</span>
                </div>
                <table class="w-full text-xs font-mono text-left">
                    <thead class="border-b" style="border-color: var(--t-border);">
                        <tr>
                            <th class="p-3" style="color: var(--t-muted);">Attribute</th>
                            <th class="p-3" style="color: var(--t-text);"><a href="{{ $prodUrl($c1) }}" class="underline">{{ $c1->title ?? $c1->name }}</a></th>
                            <th class="p-3" style="color: var(--t-text);"><a href="{{ $prodUrl($c2) }}" class="underline">{{ $c2->title ?? $c2->name }}</a></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y" style="border-color: var(--t-border);">
                        <tr><td class="p-3" style="color: var(--t-muted);">Valuation</td><td class="p-3">{{ $pPrice($c1) }}</td><td class="p-3">{{ $pPrice($c2) }}</td></tr>
                        <tr><td class="p-3" style="color: var(--t-muted);">SKU / Ref</td><td class="p-3">{{ $c1->sku ?: 'N/A' }}</td><td class="p-3">{{ $c2->sku ?: 'N/A' }}</td></tr>
                        <tr><td class="p-3" style="color: var(--t-muted);">Material</td><td class="p-3">{{ $c1->material ?: 'Standard' }}</td><td class="p-3">{{ $c2->material ?: 'Standard' }}</td></tr>
                    </tbody>
                </table>
            </div>
        @endif

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(8) as $product)
                @include('storefront.themes.bespoke.pixel-foundry.card', ['product' => $product])
            @endforeach
        </div>
    </section>
</div>