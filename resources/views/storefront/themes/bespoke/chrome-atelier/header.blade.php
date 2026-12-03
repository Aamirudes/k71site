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
@endphp<header data-bespoke-header="chrome-atelier-alloy-bar" data-theme-id="chrome-atelier" class="sticky top-0 z-40 w-full border-b backdrop-blur-md" style="background-color: color-mix(in srgb, var(--t-bg) 88%, transparent); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
        <a href="{{ $storeHomeUrl }}" class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-full border flex items-center justify-center text-[10px] font-mono font-bold shrink-0" style="border-color: var(--t-accent); color: var(--t-accent);">04</span>
            <span class="k71-heading text-sm sm:text-xl tracking-[0.06em] uppercase truncate" style="color: var(--t-text);">{{ $storeName }}</span>
        </a>
        <nav class="hidden lg:flex items-center gap-6 text-xs font-mono uppercase tracking-[0.16em]">
            <a href="{{ $storeCollectionUrl }}" style="color: var(--t-accent);">All Instruments</a>
            @foreach($cats->take(4) as $cat)<a href="{{ $catUrl($cat) }}" class="hover:opacity-75" style="color: var(--t-muted);">{{ $cat->name }}</a>@endforeach
        </nav>
        <div class="flex items-center gap-2">
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="p-2 border rounded cursor-pointer" style="border-color: var(--t-border);">@include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])</button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" data-k71-sheen class="k71-sheen-surface px-3 py-1.5 border text-xs font-mono uppercase inline-flex items-center gap-1.5 whitespace-nowrap" style="border-color: var(--t-accent); color: var(--t-text);">
                <span>Vault</span><span class="px-1.5" style="background-color: var(--t-accent); color: var(--t-accent-contrast);" data-k71-cart-count>{{ $cartCount ?? 0 }}</span>
            </a>
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-2 border cursor-pointer" style="border-color: var(--t-border);">@include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])</button>
        </div>
    </div>
</header>
