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
@endphp<header data-bespoke-header="future-objects-hud" data-theme-id="pixel-foundry" class="sticky top-0 z-40 w-full border-b font-mono backdrop-blur-md" style="background-color: color-mix(in srgb, var(--t-surface) 92%, transparent); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-14 flex items-center justify-between gap-3">
        <a href="{{ $storeHomeUrl }}" class="flex items-center gap-2.5 min-w-0">
            <span class="px-1.5 py-0.5 text-[10px] font-bold" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">FO.07</span>
            <span class="k71-heading text-sm sm:text-base uppercase tracking-wider truncate" style="color: var(--t-text);">{{ $storeName }}</span>
        </a>
        <button type="button" data-k71-open="k71-search-modal" class="hidden md:flex items-center gap-6 px-3.5 py-1 border text-[11px] cursor-pointer" style="border-color: var(--t-border); color: var(--t-muted);">
            <span>Search Hardware Specs...</span><span class="px-1 text-[9px] border" style="border-color: var(--t-border);">⌘K</span>
        </button>
        <div class="flex items-center gap-2.5 text-[11px]">
            <a href="{{ $storeCollectionUrl }}" class="hidden sm:inline uppercase" style="color: var(--t-accent);">/Catalog</a>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-3 py-1 border font-bold" style="border-color: var(--t-accent); color: var(--t-text);">CART [<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>]</a>
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-1.5 border cursor-pointer" style="border-color: var(--t-border);">@include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])</button>
        </div>
    </div>
</header>