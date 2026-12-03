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
@endphp<div data-bespoke-header="flux-market-ticker-nav" data-theme-id="flux-market" class="sticky top-0 z-40 w-full">
    <div data-k71-kinetic-marquee class="w-full overflow-hidden py-1.5 border-b text-[10px] font-mono font-bold uppercase tracking-[0.22em]" style="background-color: var(--t-text); color: var(--t-bg); border-color: var(--t-text);">
        <div data-k71-marquee-inner class="flex gap-8 whitespace-nowrap w-max">
            <span>FLUX MARKET // CULTURE DROP INDEX // {{ strtoupper($storeName) }} // VERIFIED DIRECT DISPATCH //</span>
            <span>FLUX MARKET // CULTURE DROP INDEX // {{ strtoupper($storeName) }} // VERIFIED DIRECT DISPATCH //</span>
        </div>
    </div>
    <header class="w-full border-b-2" style="background-color: var(--t-surface); border-color: var(--t-text);">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-14 flex items-center justify-between gap-3">
            <a href="{{ $storeHomeUrl }}" class="k71-heading text-xl sm:text-2xl font-black uppercase tracking-tight truncate">{{ $storeName }}</a>
            <nav class="hidden lg:flex items-stretch border-x text-xs font-mono font-bold uppercase" style="border-color: var(--t-text);">
                <a href="{{ $storeCollectionUrl }}" class="px-4 py-2 border-r" style="background-color: var(--t-accent); color: var(--t-accent-contrast); border-color: var(--t-text);">DROPS</a>
                @foreach($cats->take(3) as $cat)<a href="{{ $catUrl($cat) }}" class="px-4 py-2 border-r" style="border-color: var(--t-text);">{{ $cat->name }}</a>@endforeach
            </nav>
            <div class="flex items-center gap-2 font-mono text-xs font-bold">
                <button type="button" data-k71-open="k71-search-modal" class="px-3 py-1.5 border cursor-pointer" style="border-color: var(--t-text);">FIND</button>
                <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-3 py-1.5 whitespace-nowrap" style="background-color: var(--t-text); color: var(--t-bg);">BAG[<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>]</a>
                <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-1.5 border cursor-pointer" style="border-color: var(--t-text);">@include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])</button>
            </div>
        </div>
    </header>
</div>
