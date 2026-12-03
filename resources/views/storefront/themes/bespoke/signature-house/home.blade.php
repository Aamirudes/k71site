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
@endphp<div data-bespoke-home="signature-house-flagship" data-theme-id="signature-house">
    <section class="relative overflow-hidden border-b py-12 sm:py-20" style="border-color: var(--t-border); background: radial-gradient(circle at 30% 25%, rgba(201,168,106,0.14), transparent 55%), var(--t-bg);" data-k71-hero-stage>
        <div class="max-w-7xl mx-auto px-4 sm:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-5 space-y-6">
                <p class="text-[10px] font-mono uppercase tracking-[0.28em]" style="color: var(--t-accent);">Direction 20 · Signature House Flagship</p>
                <h1 class="k71-heading text-4xl sm:text-6xl leading-[0.94]">{{ $heroHeadline }}</h1>
                <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                <a href="{{ $storeCollectionUrl }}" data-k71-magnet data-k71-sheen class="k71-btn k71-btn-primary k71-sheen-surface text-xs font-mono uppercase tracking-[0.18em]">Enter Flagship →</a>
            </div>
            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                <div class="relative aspect-[4/5] border overflow-hidden" style="background-color: var(--t-surface); border-color: var(--t-border);">
                    <div data-k71-3d-stage="obsidian-gem" class="absolute inset-0"></div>
                    <span class="absolute bottom-3 left-3 z-10 px-2.5 py-1 text-[9px] font-mono uppercase tracking-widest border" style="background-color: var(--t-bg); border-color: var(--t-border); color: var(--t-accent);">Signature 3D Vault Stage</span>
                </div>
                <div class="aspect-[4/5] border overflow-hidden" style="border-color: var(--t-border);"><img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover"></div>
            </div>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-8 py-14 space-y-8">
        <div class="flex items-end justify-between border-b pb-4" style="border-color: var(--t-border);">
            <h2 class="k71-heading text-2xl sm:text-4xl">Signature Editions</h2>
            <a href="{{ $storeCollectionUrl }}" class="text-xs font-mono uppercase underline" style="color: var(--t-accent);">Full Collection →</a>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-6" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(8) as $product)@include('storefront.themes.bespoke.signature-house.card', ['product' => $product])@endforeach
        </div>
    </section>

{{-- editorial-band-added --}}
<section class="max-w-7xl mx-auto px-4 sm:px-8 pb-14"><div class="border p-8 sm:p-12 grid grid-cols-1 md:grid-cols-12 gap-8 items-center" style="background-color:var(--t-surface);border-color:var(--t-border);"><div class="md:col-span-8 space-y-3"><span class="text-[10px] font-mono uppercase tracking-[0.26em]" style="color:var(--t-accent);">Maison Narrative</span><h2 class="k71-heading text-2xl sm:text-4xl">Crafted Outside Seasonal Trends</h2><p class="text-sm leading-relaxed" style="color:var(--t-muted);">{{ \Illuminate\Support\Str::limit(strip_tags((string) ($vendor->description ?? 'An independent house uniting sculptural form and direct merchant care.')), 200) }}</p></div><div class="md:col-span-4 text-left md:text-right"><a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary text-xs font-mono uppercase">Browse Complete Vault →</a></div></div></section>
</div>
