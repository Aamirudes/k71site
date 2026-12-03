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
@endphp<section data-k71-collection="studio-utility-matrix" data-bespoke-collection="studio-utility-matrix" class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4 border-b pb-4" style="border-color: var(--t-border);">
        <h1 class="k71-heading text-3xl sm:text-4xl">{{ $activeCatObj?->name ?? 'Studio Catalogue' }} ({{ $totalItems }})</h1>
        <select onchange="window.location.href=this.value" class="px-3 py-1.5 border rounded text-xs" style="border-color: var(--t-border); background-color: var(--t-surface);">
            <option value="{{ $storeCollectionUrl }}{{ str_contains($storeCollectionUrl, '?') ? '&' : '?' }}sort=newest" {{ $currentSort === 'newest' ? 'selected' : '' }}>Newest</option>
            <option value="{{ $storeCollectionUrl }}{{ str_contains($storeCollectionUrl, '?') ? '&' : '?' }}sort=price_low" {{ $currentSort === 'price_low' ? 'selected' : '' }}>Price Low → High</option>
            <option value="{{ $storeCollectionUrl }}{{ str_contains($storeCollectionUrl, '?') ? '&' : '?' }}sort=price_high" {{ $currentSort === 'price_high' ? 'selected' : '' }}>Price High → Low</option>
        </select>
    </div>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-5">
        @foreach($items as $product)
            @include('storefront.themes.bespoke.studio-label.card', ['product' => $product])
        @endforeach
    </div>
</section>