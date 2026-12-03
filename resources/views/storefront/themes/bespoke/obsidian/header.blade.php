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
@endphp<header data-bespoke-header="signature-house-flagship" data-theme-id="obsidian" class="sticky top-0 z-40 w-full backdrop-blur-xl border-b" style="background-color: color-mix(in srgb, var(--t-bg) 84%, transparent); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
        <a href="{{ $storeHomeUrl }}" class="flex items-center gap-2.5 min-w-0">
            <span class="w-2 h-2 rounded-full shrink-0" style="background-color: var(--t-accent); box-shadow: 0 0 10px var(--t-accent);"></span>
            <span class="k71-heading text-lg sm:text-xl tracking-[0.12em] uppercase truncate" style="color: var(--t-text);">{{ $storeName }}</span>
        </a>
        <nav class="hidden lg:flex items-center gap-1 px-2 py-1 rounded-full border" style="background-color: var(--t-surface); border-color: var(--t-border);">
            <a href="{{ $storeCollectionUrl }}" data-k71-magnetic class="px-4 py-1 rounded-full text-[11px] uppercase tracking-[0.18em] font-semibold" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">Flagship Edit</a>
            @foreach($cats->take(4) as $cat)<a href="{{ $catUrl($cat) }}" class="px-3 py-1 rounded-full text-[11px] uppercase tracking-[0.14em]" style="color: var(--t-muted);">{{ $cat->name }}</a>@endforeach
        </nav>
        <div class="flex items-center gap-2">
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="w-9 h-9 rounded-full border flex items-center justify-center cursor-pointer" style="border-color: var(--t-border);">@include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])</button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" data-k71-magnetic class="h-9 px-3.5 rounded-full inline-flex items-center gap-2 text-xs font-semibold border" style="background-color: var(--t-surface); border-color: var(--t-accent);">@include('storefront.themes.partials.icon', ['name' => 'bag', 'class' => 'w-3.5 h-3.5']) <span data-k71-cart-count>{{ $cartCount ?? 0 }}</span></a>
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-2 rounded-full border cursor-pointer" style="border-color: var(--t-border);">@include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])</button>
        </div>
    </div>
</header>