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
@endphp<aside data-bespoke-header="object-gallery-left-rail" data-theme-id="object-gallery"
       class="lg:w-72 lg:h-screen lg:sticky lg:top-0 lg:self-start lg:shrink-0 z-30 flex lg:flex-col justify-between px-4 sm:px-6 py-4 lg:p-8 border-b lg:border-b-0 lg:border-r overflow-y-auto"
       style="background-color: var(--t-bg); border-color: var(--t-border);">
    <div class="flex lg:flex-col items-center lg:items-start justify-between w-full gap-4">
        <div>
            <span class="hidden lg:block text-[9px] font-mono uppercase tracking-[0.28em]" style="color: var(--t-muted);">Room 02 · Exhibition</span>
            <a href="{{ $storeHomeUrl }}" class="k71-heading text-xl lg:text-2xl tracking-tight block mt-1 truncate" style="color: var(--t-text);">{{ $storeName }}</a>
        </div>
        <nav class="hidden lg:flex flex-col w-full gap-2 pt-6 border-t" style="border-color: var(--t-border);">
            <a href="{{ $storeHomeUrl }}" class="flex justify-between text-xs uppercase tracking-widest py-1 font-semibold" style="color: var(--t-text);"><span>I. Wall</span><span>01</span></a>
            <a href="{{ $storeCollectionUrl }}" class="flex justify-between text-xs uppercase tracking-widest py-1 hover:underline" style="color: var(--t-accent);"><span>II. Catalogue</span><span>ALL</span></a>
            @foreach($cats->take(5) as $idx => $cat)
                <a href="{{ $catUrl($cat) }}" class="flex justify-between text-xs py-1 hover:opacity-70" style="color: var(--t-muted);">
                    <span class="truncate pr-2">{{ $cat->name }}</span><span class="font-mono text-[10px]">#0{{ $idx + 1 }}</span>
                </a>
            @endforeach
        </nav>
        <div class="flex items-center gap-2 lg:hidden">
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="w-9 h-9 border flex items-center justify-center cursor-pointer" style="border-color: var(--t-border);">@include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])</button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="h-9 px-3 border text-xs font-mono inline-flex items-center justify-center whitespace-nowrap" style="border-color: var(--t-border);">TRAY [{{ $cartCount ?? 0 }}]</a>
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="w-9 h-9 border flex items-center justify-center cursor-pointer" style="border-color: var(--t-border);">@include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])</button>
        </div>
    </div>
    <div class="hidden lg:flex flex-col w-full gap-2.5 pt-6 border-t" style="border-color: var(--t-border);">
        <button type="button" data-k71-open="k71-search-modal" class="w-full py-2.5 px-3 border flex items-center justify-between text-[11px] font-mono uppercase cursor-pointer" style="border-color: var(--t-border); color: var(--t-muted);">
            <span>Search Archive</span>@include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-3.5 h-3.5'])
        </button>
        <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="w-full py-2.5 px-3 flex items-center justify-between text-xs font-mono uppercase" style="background-color: var(--t-text); color: var(--t-bg);">
            <span>Acquisition Tray</span><span>[<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>]</span>
        </a>
    </div>
</aside>
