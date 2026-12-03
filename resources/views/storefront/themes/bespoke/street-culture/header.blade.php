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
@endphp<header data-bespoke-header="flux-market-marquee-bar" data-theme-id="street-culture" class="sticky top-0 z-40 w-full" style="background-color: var(--t-bg);">
    <div data-k71-kinetic-marquee class="w-full py-1.5 border-b-2 overflow-hidden whitespace-nowrap font-mono text-[10px] uppercase tracking-[0.22em]" style="background-color: var(--t-text); color: var(--t-bg); border-color: var(--t-text);">
        <div data-k71-marquee-inner class="inline-flex gap-12">
            <span>FLUX MARKET // DROP ARCHIVE // {{ strtoupper($storeName) }} // VERIFIED DIRECT DISPATCH //</span>
            <span>FLUX MARKET // DROP ARCHIVE // {{ strtoupper($storeName) }} // VERIFIED DIRECT DISPATCH //</span>
        </div>
    </div>
    <div class="max-w-7xl mx-auto border-b-2 px-4 sm:px-6 h-14 flex items-center justify-between gap-2" style="border-color: var(--t-text);">
        <a href="{{ $storeHomeUrl }}" class="k71-heading text-lg sm:text-2xl uppercase font-extrabold tracking-tighter truncate">{{ $storeName }}</a>
        <nav class="hidden lg:flex items-center border-x-2 h-full font-mono text-xs uppercase font-bold" style="border-color: var(--t-text);">
            <a href="{{ $storeCollectionUrl }}" class="px-4 h-full flex items-center border-r-2" style="border-color: var(--t-text); background-color: var(--t-accent); color: var(--t-accent-contrast);">DROPS</a>
            @foreach($cats->take(4) as $cat)<a href="{{ $catUrl($cat) }}" class="px-3.5 h-full flex items-center border-r last:border-r-0" style="border-color: var(--t-border);">{{ $cat->name }}</a>@endforeach
        </nav>
        <div class="flex items-center gap-2 font-mono text-xs font-bold">
            <button type="button" data-k71-open="k71-search-modal" class="px-2.5 py-1.5 border-2 cursor-pointer" style="border-color: var(--t-text);">FIND</button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-3 py-1.5 border-2" style="border-color: var(--t-text); background-color: var(--t-text); color: var(--t-bg);">BAG[<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>]</a>
            <button type="button" data-k71-open="k71-mobile-drawer" class="lg:hidden p-1.5 border-2 cursor-pointer" style="border-color: var(--t-text);">@include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])</button>
        </div>
    </div>
</header>