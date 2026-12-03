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
@endphp<section data-k71-collection="exhibition-room-index" data-bespoke-collection="exhibition-room-index" class="max-w-6xl mx-auto px-4 sm:px-8 lg:px-12 py-10 sm:py-16 space-y-8">
    <div class="border-b pb-6 flex flex-wrap items-end justify-between gap-4" style="border-color: var(--t-border);">
        <div>
            <span class="text-[10px] font-mono uppercase tracking-[0.24em]" style="color: var(--t-muted);">Room Index · {{ $totalItems }} Objects</span>
            <h1 class="k71-heading text-3xl sm:text-5xl mt-1" style="color: var(--t-text);">{{ $activeCatObj?->name ?? 'Object Archive' }}</h1>
        </div>
        <select onchange="window.location.href=this.value" aria-label="Sort objects" class="px-3 py-2 border text-xs font-mono" style="border-color: var(--t-border); background-color: var(--t-surface); color: var(--t-text);">
            <option value="{{ $storeCollectionUrl }}{{ str_contains($storeCollectionUrl, '?') ? '&' : '?' }}sort=newest{{ $currentCategory ? '&category=' . urlencode($currentCategory) : '' }}" {{ $currentSort === 'newest' ? 'selected' : '' }}>Curated Sequence</option>
            <option value="{{ $storeCollectionUrl }}{{ str_contains($storeCollectionUrl, '?') ? '&' : '?' }}sort=price_low{{ $currentCategory ? '&category=' . urlencode($currentCategory) : '' }}" {{ $currentSort === 'price_low' ? 'selected' : '' }}>Valuation ↑</option>
            <option value="{{ $storeCollectionUrl }}{{ str_contains($storeCollectionUrl, '?') ? '&' : '?' }}sort=price_high{{ $currentCategory ? '&category=' . urlencode($currentCategory) : '' }}" {{ $currentSort === 'price_high' ? 'selected' : '' }}>Valuation ↓</option>
        </select>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ $storeCollectionUrl }}" class="px-3.5 py-1.5 border text-xs font-mono" style="background-color: {{ $currentCategory === '' ? 'var(--t-text)' : 'transparent' }}; color: {{ $currentCategory === '' ? 'var(--t-bg)' : 'var(--t-text)' }}; border-color: var(--t-border);">All Objects</a>
        @foreach($cats as $cat)
            <a href="{{ $catUrl($cat) }}" class="px-3.5 py-1.5 border text-xs font-mono" style="background-color: {{ $currentCategory === $cat->slug ? 'var(--t-text)' : 'transparent' }}; color: {{ $currentCategory === $cat->slug ? 'var(--t-bg)' : 'var(--t-text)' }}; border-color: var(--t-border);">{{ $cat->name }}</a>
        @endforeach
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8" data-k71-stagger-reveal>
        @foreach($items as $product)
            @include('storefront.themes.bespoke.atelier-blanc.card', ['product' => $product])
        @endforeach
    </div>
</section>