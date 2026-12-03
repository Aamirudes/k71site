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
@endphp<div data-bespoke-home="neo-botanica-organic-sanctuary" data-theme-id="neo-botanica">
    <section class="relative overflow-hidden border-b py-10 sm:py-16" style="border-color: var(--t-border);" data-k71-hero-stage>
        <div data-k71-3d-stage="botanica-caustics" class="absolute inset-0 pointer-events-none"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-6 space-y-5">
                <span class="inline-block px-3.5 py-1 rounded-full text-[10px] uppercase tracking-[0.2em]" style="background-color: var(--t-surface); border: 1px solid var(--t-border); color: var(--t-accent);">Direction 09 · Neo Botanica</span>
                <h1 class="k71-heading text-4xl sm:text-6xl leading-tight">{{ $heroHeadline }}</h1>
                <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                <a href="{{ $storeCollectionUrl }}" data-k71-magnet class="k71-btn k71-btn-primary rounded-full text-xs">Explore Formulations →</a>
            </div>
            <div class="lg:col-span-6 aspect-[4/5] rounded-t-full overflow-hidden border p-2.5" style="background-color: var(--t-surface); border-color: var(--t-border);" data-k71-parallax-y="-18">
                <img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover rounded-t-full">
            </div>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-8">
        <div class="flex items-end justify-between"><h2 class="k71-heading text-2xl sm:text-4xl">Botanical Editions</h2><a href="{{ $storeCollectionUrl }}" class="text-xs underline">Full Sanctuary →</a></div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(8) as $product)@include('storefront.themes.bespoke.neo-botanica.card', ['product' => $product])@endforeach
        </div>
    </section>

{{-- editorial-band-added --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-12"><div class="rounded-3xl border p-6 sm:p-10 grid grid-cols-1 md:grid-cols-12 gap-6 items-center" style="background-color:var(--t-surface);border-color:var(--t-border);"><div class="md:col-span-7 space-y-2"><span class="text-[10px] font-mono uppercase tracking-[0.2em]" style="color:var(--t-accent);">Sanctuary Provenance</span><h2 class="k71-heading text-2xl sm:text-3xl">Small-Batch Botanical Practice</h2><p class="text-sm leading-relaxed" style="color:var(--t-muted);">{{ \Illuminate\Support\Str::limit(strip_tags((string) ($vendor->description ?? 'Calm daily rituals harvested and prepared with traceable sourcing.')), 190) }}</p></div><div class="md:col-span-5 flex flex-wrap gap-2 justify-start md:justify-end">@foreach($cats->take(4) as $cat)<a href="{{ $catUrl($cat) }}" class="px-4 py-2 rounded-full border text-xs" style="border-color:var(--t-border);">{{ $cat->name }}</a>@endforeach</div></div></section>
</div>
