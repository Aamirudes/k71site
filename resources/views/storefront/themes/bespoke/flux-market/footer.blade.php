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
@endphp<footer data-bespoke-footer="flux-bold-banner" data-theme-id="flux-market" class="border-t-2 py-8 px-4 sm:px-6 text-xs font-mono uppercase font-bold" style="background-color: var(--t-text); color: var(--t-bg); border-color: var(--t-text);">
    <div class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-3 gap-6 pb-6 mb-4 border-b" style="border-color: var(--t-border);"><div><p class="k71-heading text-base font-semibold mb-1" style="color:var(--t-text);">{{ $storeName }}</p><p class="text-[11px] opacity-75">{{ $manifest["name"] ?? "" }} · Verified K71 Merchant</p></div><div class="space-y-1.5 text-[11px]"><a href="{{ $storeHomeUrl }}" class="block hover:underline">Home</a><a href="{{ $storeCollectionUrl }}" class="block hover:underline">Collection Catalogue</a><a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="block hover:underline">Bag (<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>)</a></div><div class="space-y-1 text-[11px] md:text-right"><p>{{ $vendor->city ?? "India Workshop" }}</p><p class="opacity-70">© {{ date("Y") }} {{ $storeName }}</p></div></div>
</footer>
