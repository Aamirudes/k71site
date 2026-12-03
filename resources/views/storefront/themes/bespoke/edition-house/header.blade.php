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
@endphp<header data-bespoke-header="edition-house-broadsheet" data-theme-id="edition-house" class="sticky top-0 z-40 w-full border-b" style="background-color: var(--t-bg); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-2 flex items-center justify-between border-b text-[10px] font-mono uppercase tracking-[0.22em]" style="border-color: var(--t-border); color: var(--t-muted);">
        <span>EDITION HOUSE · DIRECTION 11</span><span>{{ strtoupper(date('d M Y')) }}</span>
    </div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-14 flex items-center justify-between gap-4">
        <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-1.5 border cursor-pointer" style="border-color: var(--t-border);">@include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])</button>
        <a href="{{ $storeHomeUrl }}" class="k71-heading text-lg sm:text-3xl tracking-tight truncate">{{ $storeName }}</a>
        <div class="flex items-center gap-2 text-xs font-mono shrink-0">
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search Index" class="px-2 sm:px-3 py-1.5 border cursor-pointer" style="border-color: var(--t-border);">@include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-3.5 h-3.5 sm:hidden'])<span class="hidden sm:inline">INDEX</span></button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-2.5 sm:px-3 py-1.5 whitespace-nowrap" style="background-color: var(--t-text); color: var(--t-bg);">BAG [<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>]</a>
        </div>
    </div>
    <nav class="hidden lg:flex max-w-7xl mx-auto px-6 py-2 border-t gap-6 text-[11px] font-mono uppercase tracking-wider" style="border-color: var(--t-border);">
        <a href="{{ $storeHomeUrl }}">Front Page</a>
        <a href="{{ $storeCollectionUrl }}" class="underline" style="color: var(--t-accent);">Full Archive</a>
        @foreach($cats->take(5) as $cat)<a href="{{ $catUrl($cat) }}" style="color: var(--t-muted);">{{ $cat->name }}</a>@endforeach
    </nav>
</header>
