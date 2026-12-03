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
@endphp<header data-bespoke-header="form-lab-brutalist-bar" data-theme-id="form-lab" class="sticky top-0 z-40 w-full border-b-2" style="background-color: var(--t-bg); border-color: var(--t-text);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-14 flex items-center justify-between gap-3">
        <a href="{{ $storeHomeUrl }}" class="flex items-center gap-2.5 min-w-0">
            <span class="px-2 py-0.5 text-[10px] font-mono font-bold uppercase shrink-0" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">FL//03</span>
            <span class="k71-heading text-base sm:text-xl uppercase tracking-tight truncate" style="color: var(--t-text);">{{ $storeName }}</span>
        </a>
        <nav class="hidden md:flex items-center gap-6 text-[11px] font-mono uppercase">
            <a href="{{ $storeCollectionUrl }}" class="font-bold underline" style="color: var(--t-text);">/INDEX</a>
            @foreach($cats->take(4) as $cat)<a href="{{ $catUrl($cat) }}" style="color: var(--t-muted);">/{{ strtoupper($cat->name) }}</a>@endforeach
        </nav>
        <div class="flex items-center gap-2">
            <button type="button" data-k71-open="k71-search-modal" class="px-2.5 py-1.5 border text-[11px] font-mono uppercase cursor-pointer whitespace-nowrap" style="border-color: var(--t-text);">FIND</button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-3 py-1.5 text-[11px] font-mono uppercase font-bold whitespace-nowrap" style="background-color: var(--t-text); color: var(--t-bg);">BAG/{{ $cartCount ?? 0 }}</a>
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="md:hidden p-1.5 border cursor-pointer" style="border-color: var(--t-text);">@include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])</button>
        </div>
    </div>
</header>
