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
@endphp<header data-bespoke-header="studio-commerce-inline-search" data-theme-id="studio-label" class="sticky top-0 z-40 w-full border-b" style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3 shrink-0">
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-2 border rounded cursor-pointer" style="border-color: var(--t-border);">@include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])</button>
            <a href="{{ $storeHomeUrl }}" class="k71-heading text-lg sm:text-xl font-bold tracking-tight" style="color: var(--t-text);">{{ $storeName }}</a>
        </div>
        <form action="{{ explode('?', $storeCollectionUrl)[0] }}" method="GET" class="hidden md:flex flex-1 max-w-md items-center border rounded px-3 py-1.5 gap-2" style="background-color: var(--t-bg); border-color: var(--t-border);">
            @if(!empty($isCataloguePreview))<input type="hidden" name="page" value="collection">@endif
            @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search {{ $storeName }} catalogue..." class="w-full bg-transparent text-xs outline-none">
        </form>
        <div class="flex items-center gap-3">
            <nav class="hidden lg:flex gap-4 text-xs font-medium">
                <a href="{{ $storeCollectionUrl }}" style="color: var(--t-accent);">Catalogue</a>
                @foreach($cats->take(3) as $cat)<a href="{{ $catUrl($cat) }}" style="color: var(--t-muted);">{{ $cat->name }}</a>@endforeach
            </nav>
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="md:hidden p-2 border rounded cursor-pointer">@include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])</button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-3.5 py-2 rounded text-xs font-semibold" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">Bag [<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>]</a>
        </div>
    </div>
</header>