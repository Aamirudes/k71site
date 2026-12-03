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
@endphp<div data-bespoke-home="future-objects-aural-stage" data-theme-id="future-objects" class="relative overflow-hidden">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 pt-10 pb-14 space-y-12" data-k71-hero-stage>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-0 border rounded-2xl overflow-hidden" style="background-color: var(--t-surface); border-color: var(--t-border);">
            <div class="lg:col-span-5 p-6 sm:p-10 flex flex-col justify-between gap-6 border-b lg:border-b-0 lg:border-r" style="border-color: var(--t-border);">
                <div class="space-y-4">
                    <span class="text-[10px] font-mono uppercase tracking-[0.24em]" style="color: var(--t-accent);">Direction 07 · Future Objects</span>
                    <h1 class="k71-heading text-4xl sm:text-5xl leading-tight">{{ $heroHeadline }}</h1>
                    <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                </div>
                <a href="{{ $storeCollectionUrl }}" data-k71-sheen class="k71-btn k71-btn-primary k71-sheen-surface text-xs font-mono uppercase w-fit">Explore Hardware →</a>
            </div>
            <div class="lg:col-span-7 relative min-h-[290px] sm:min-h-[380px]">
                <img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover opacity-55">
                <div data-k71-3d-stage="aural-sculpture" class="absolute inset-0"></div>
            </div>
        </div>

        @if($pool->count() >= 2)
            <div class="rounded-2xl border p-5 sm:p-7 overflow-x-auto" style="background-color: var(--t-surface); border-color: var(--t-border);">
                <div class="flex justify-between items-center pb-4 mb-4 border-b text-[10px] font-mono uppercase" style="border-color: var(--t-border); color: var(--t-accent);">
                    <span>Direct Unit Specification Comparison</span><span>Verified Catalog Metrics</span>
                </div>
                <table class="w-full text-left text-xs font-mono">
                    <thead class="border-b" style="border-color: var(--t-border);">
                        <tr><th class="py-2 pr-4">Attribute</th>@foreach($pool->take(2) as $c)<th class="py-2 pr-4"><a href="{{ $prodUrl($c) }}" class="underline">{{ $c->title }}</a></th>@endforeach</tr>
                    </thead>
                    <tbody class="divide-y" style="border-color: var(--t-border);">
                        <tr><td class="py-2.5 pr-4 opacity-60">Valuation</td>@foreach($pool->take(2) as $c)<td class="py-2.5 pr-4 font-bold">{{ $pPrice($c) }}</td>@endforeach</tr>
                        <tr><td class="py-2.5 pr-4 opacity-60">SKU / Ref</td>@foreach($pool->take(2) as $c)<td class="py-2.5 pr-4">{{ $c->sku ?? ('FO-' . ($c->id ?? 1)) }}</td>@endforeach</tr>
                        <tr><td class="py-2.5 pr-4 opacity-60">Chassis / Material</td>@foreach($pool->take(2) as $c)<td class="py-2.5 pr-4">{{ $c->material ?? 'Anodized Alloy' }}</td>@endforeach</tr>
                    </tbody>
                </table>
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(6) as $product)@include('storefront.themes.bespoke.future-objects.card', ['product' => $product])@endforeach
        </div>
    </section>
</div>
