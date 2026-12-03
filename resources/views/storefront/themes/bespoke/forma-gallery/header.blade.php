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
@endphp<header data-bespoke-header="gallery-01-segments" data-theme-id="forma-gallery" class="sticky top-0 z-40 w-full border-b-2" style="background-color: var(--t-bg); border-color: var(--t-text);">
    <div class="max-w-7xl mx-auto flex items-stretch h-14">
        <a href="{{ $storeHomeUrl }}" class="px-5 border-r-2 flex items-center gap-2.5 flex-1 lg:flex-initial" style="border-color: var(--t-text);">
            <span class="w-3 h-3 inline-block shrink-0" style="background-color: var(--t-accent);"></span>
            <span class="k71-heading text-base uppercase font-bold tracking-wider truncate">{{ $storeName }}</span>
        </a>
        <nav class="hidden lg:flex items-stretch flex-1">
            <a href="{{ $storeCollectionUrl }}" class="px-5 border-r-2 flex items-center text-xs uppercase font-bold" style="border-color: var(--t-text); color: var(--t-accent);">Gallery Wall</a>
            @foreach($cats->take(4) as $cat)<a href="{{ $catUrl($cat) }}" class="px-4 border-r flex items-center text-xs uppercase" style="border-color: var(--t-border);">{{ $cat->name }}</a>@endforeach
        </nav>
        <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="px-4 border-l-2 flex items-center cursor-pointer" style="border-color: var(--t-text);">@include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])</button>
        <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-5 border-l-2 flex items-center gap-2 text-xs font-mono font-bold uppercase" style="border-color: var(--t-text); background-color: var(--t-accent); color: var(--t-accent-contrast);">BAG <span data-k71-cart-count>{{ $cartCount ?? 0 }}</span></a>
    </div>
</header>