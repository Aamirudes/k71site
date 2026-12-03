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
@endphp
@php
    $baseAction = !empty($isCataloguePreview) ? ($previewFrameBaseUrl ?? $storeCollectionUrl) : $storeCollectionUrl;
    $currentSearch = trim((string) request('search', ''));
    $currentCategory = trim((string) ($activeCategorySlug ?? request('category', '')));
    $currentSort = trim((string) request('sort', 'newest'));
    $activeCatObj = $cats->firstWhere('slug', $currentCategory);
    $items = $products ?? collect();
    $totalItems = method_exists($items, 'total') ? $items->total() : (is_countable($items) ? count($items) : 0);
@endphp<section data-k71-collection="form-lab-grid-toggle" data-bespoke-collection="form-lab-grid-toggle" class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4 border-b-2 pb-4" style="border-color: var(--t-text);">
        <h1 class="k71-heading text-3xl sm:text-5xl uppercase">{{ $activeCatObj?->name ?? 'Form Lab Index' }}</h1>
        <div class="flex items-center gap-2 text-xs font-mono">
            <button type="button" onclick="var g=document.getElementById('k71-fl-grid');if(g){g.className='grid grid-cols-1 sm:grid-cols-2 gap-6';}" class="px-3 py-1 border-2 cursor-pointer" style="border-color: var(--t-text);">2-Col</button>
            <button type="button" onclick="var g=document.getElementById('k71-fl-grid');if(g){g.className='grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4';}" class="px-3 py-1 border-2 cursor-pointer" style="border-color: var(--t-text);">4-Col</button>
        </div>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ $storeCollectionUrl }}" class="px-3 py-1 border-2 text-xs font-mono uppercase" style="border-color: var(--t-text);">All ({{ $totalItems }})</a>
        @foreach($cats as $cat)
            <a href="{{ $catUrl($cat) }}" class="px-3 py-1 border text-xs font-mono uppercase" style="border-color: var(--t-border);">{{ $cat->name }}</a>
        @endforeach
    </div>
    <div id="k71-fl-grid" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
        @foreach($items as $product)
            @include('storefront.themes.bespoke.runway-01.card', ['product' => $product])
        @endforeach
    </div>
</section>