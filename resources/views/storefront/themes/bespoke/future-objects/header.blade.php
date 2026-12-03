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
@endphp<header data-bespoke-header="future-objects-hud-bar" data-theme-id="future-objects" class="sticky top-0 z-40 w-full border-b backdrop-blur-md" style="background-color: color-mix(in srgb, var(--t-bg) 88%, transparent); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
        <a href="{{ $storeHomeUrl }}" class="flex items-center gap-2.5 min-w-0">
            <span class="px-2 py-1 text-[10px] font-mono font-bold rounded shrink-0" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">FO.07</span>
            <span class="k71-heading text-sm sm:text-lg tracking-wider uppercase truncate">{{ $storeName }}</span>
        </a>
        <div class="hidden md:flex flex-1 max-w-sm">
            <button type="button" data-k71-open="k71-search-modal" class="w-full px-3.5 py-1.5 border rounded flex items-center justify-between text-xs font-mono cursor-pointer" style="border-color: var(--t-border); color: var(--t-muted);">
                <span>Search Devices...</span><span class="px-1.5 border rounded text-[10px]" style="border-color: var(--t-border);">⌘K</span>
            </button>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ $storeCollectionUrl }}" class="hidden sm:inline-block text-xs font-mono uppercase hover:underline" style="color: var(--t-accent);">/CATALOG</a>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-3 py-1.5 rounded border text-xs font-mono whitespace-nowrap" style="border-color: var(--t-accent);">CART [<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>]</a>
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="md:hidden p-1.5 border rounded cursor-pointer" style="border-color: var(--t-border);">@include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])</button>
        </div>
    </div>
</header>
