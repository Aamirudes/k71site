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
@endphp<header data-bespoke-header="edition-house-broadsheet" data-theme-id="the-curator" class="sticky top-0 z-40 w-full border-b-2" style="background-color: var(--t-bg); border-color: var(--t-text);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-2.5 pb-2">
        <div class="flex justify-between text-[10px] font-mono uppercase tracking-[0.2em] pb-2 border-b" style="border-color: var(--t-border); color: var(--t-muted);">
            <span>EDITION HOUSE · DIRECTION 11</span>
            <span>{{ date('d M Y') }}</span>
        </div>
        <div class="py-2 flex items-center justify-between gap-3">
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-1.5 border cursor-pointer" style="border-color: var(--t-text);">@include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])</button>
            <a href="{{ $storeHomeUrl }}" class="k71-heading text-2xl sm:text-4xl leading-none truncate" style="color: var(--t-text);">{{ $storeName }}</a>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" data-k71-open="k71-search-modal" class="px-2.5 py-1 border text-[11px] font-mono uppercase cursor-pointer" style="border-color: var(--t-text);">Index</button>
                <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-3 py-1 text-[11px] font-mono uppercase font-bold" style="background-color: var(--t-text); color: var(--t-bg);">Bag [<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>]</a>
            </div>
        </div>
        <nav class="hidden lg:flex items-center gap-6 pt-2 border-t text-xs font-mono uppercase" style="border-color: var(--t-border);">
            <a href="{{ $storeHomeUrl }}" class="hover:underline">Front Page</a>
            <a href="{{ $storeCollectionUrl }}" class="font-bold underline" style="color: var(--t-accent);">Full Index</a>
            @foreach($cats->take(5) as $cat)<a href="{{ $catUrl($cat) }}" style="color: var(--t-muted);">{{ $cat->name }}</a>@endforeach
        </nav>
    </div>
</header>