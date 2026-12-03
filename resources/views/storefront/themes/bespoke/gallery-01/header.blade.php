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
@endphp<header data-bespoke-header="gallery-01-framed-tabs" data-theme-id="gallery-01" class="sticky top-0 z-40 w-full border-b" style="background-color: var(--t-bg); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-stretch justify-between">
        <a href="{{ $storeHomeUrl }}" class="flex items-center pr-6 border-r font-mono text-xs uppercase tracking-[0.22em] font-bold shrink-0" style="border-color: var(--t-border); color: var(--t-text);">■ {{ strtoupper($storeName) }}</a>
        <nav class="hidden lg:flex items-stretch flex-1">
            <a href="{{ $storeCollectionUrl }}" class="px-5 flex items-center border-r text-xs uppercase tracking-widest" style="border-color: var(--t-border); color: var(--t-text);">Gallery Wall</a>
            @foreach($cats->take(3) as $cat)<a href="{{ $catUrl($cat) }}" class="px-5 flex items-center border-r text-xs uppercase tracking-widest" style="border-color: var(--t-border); color: var(--t-muted);">{{ $cat->name }}</a>@endforeach
        </nav>
        <div class="flex items-stretch">
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="px-4 flex items-center border-l cursor-pointer" style="border-color: var(--t-border);">@include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])</button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-5 flex items-center border-l text-xs font-mono uppercase whitespace-nowrap" style="border-color: var(--t-border); background-color: var(--t-text); color: var(--t-bg);">BAG <span class="ml-1.5" data-k71-cart-count>{{ $cartCount ?? 0 }}</span></a>
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden px-4 flex items-center border-l cursor-pointer" style="border-color: var(--t-border);">@include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])</button>
        </div>
    </div>
</header>
