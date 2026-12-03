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
@endphp<aside data-bespoke-header="object-gallery-left-rail" data-theme-id="atelier-blanc"
       class="lg:w-64 xl:w-72 lg:h-screen lg:self-start lg:sticky lg:top-0 lg:shrink-0 z-30 flex lg:flex-col justify-between px-4 py-3 lg:p-7 border-b lg:border-b-0 lg:border-r overflow-y-auto"
       style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="flex lg:flex-col items-center lg:items-start justify-between w-full gap-4">
        <div class="min-w-0">
            <span class="hidden lg:block text-[10px] font-mono uppercase tracking-[0.24em] mb-1.5" style="color: var(--t-muted);">Room 02 · Object Gallery</span>
            <a href="{{ $storeHomeUrl }}" class="k71-heading text-xl sm:text-2xl lg:text-3xl leading-none block truncate" style="color: var(--t-text);">{{ $storeName }}</a>
        </div>
        <nav aria-label="Object Gallery Rooms" class="hidden lg:flex flex-col w-full gap-2 pt-7 border-t" style="border-color: var(--t-border);">
            <a href="{{ $storeHomeUrl }}" class="text-[11px] font-mono uppercase tracking-[0.18em] flex justify-between hover:opacity-65" style="color: var(--t-text);"><span>I. Exhibition Wall</span><span>01</span></a>
            <a href="{{ $storeCollectionUrl }}" class="text-[11px] font-mono uppercase tracking-[0.18em] flex justify-between font-bold" style="color: var(--t-accent);"><span>II. Full Index</span><span>All</span></a>
            @foreach($cats->take(6) as $idx => $cat)
                <a href="{{ $catUrl($cat) }}" class="text-xs py-1 flex justify-between truncate hover:opacity-65" style="color: var(--t-muted);">
                    <span class="truncate">{{ $cat->name }}</span>
                    <span class="font-mono text-[10px]">#0{{ $idx + 1 }}</span>
                </a>
            @endforeach
        </nav>
        <div class="flex items-center gap-2 lg:hidden shrink-0">
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="p-2 border cursor-pointer" style="border-color: var(--t-border);">@include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])</button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-2.5 py-1.5 text-xs font-mono border" style="border-color: var(--t-text); color: var(--t-text);">BAG [<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>]</a>
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="p-2 border cursor-pointer" style="border-color: var(--t-border);">@include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])</button>
        </div>
    </div>
    <div class="hidden lg:flex flex-col gap-2.5 pt-6 border-t" style="border-color: var(--t-border);">
        <button type="button" data-k71-open="k71-search-modal" class="w-full py-2 px-3 border text-[11px] font-mono uppercase flex justify-between items-center cursor-pointer" style="border-color: var(--t-border); color: var(--t-text);"><span>Find Object</span>@include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-3.5 h-3.5'])</button>
        <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" data-k71-magnetic class="w-full py-2.5 px-3 text-[11px] font-mono uppercase font-bold flex justify-between" style="background-color: var(--t-text); color: var(--t-bg);"><span>Collection Tray</span><span>[<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>]</span></a>
    </div>
</aside>