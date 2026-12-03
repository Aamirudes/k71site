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
@endphp<aside data-bespoke-header="archive-modern-collector-rail" data-theme-id="archive-modern"
       class="lg:w-64 lg:h-screen lg:self-start lg:sticky lg:top-0 lg:shrink-0 z-30 flex lg:flex-col justify-between px-4 py-3 lg:p-6 border-b lg:border-b-0 lg:border-r overflow-y-auto"
       style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="flex lg:flex-col items-center lg:items-start justify-between w-full gap-4">
        <div>
            <span class="hidden lg:block text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--t-accent);">ARC // Direction 18</span>
            <a href="{{ $storeHomeUrl }}" class="k71-heading text-xl lg:text-2xl block truncate">{{ $storeName }}</a>
        </div>
        <nav class="hidden lg:flex flex-col w-full gap-1.5 pt-6 border-t font-mono text-xs" style="border-color: var(--t-border);">
            <a href="{{ $storeHomeUrl }}">ARC-00 · Overview</a>
            <a href="{{ $storeCollectionUrl }}" style="color: var(--t-accent);">ARC-01 · Complete Vault</a>
            @foreach($cats->take(5) as $idx => $cat)<a href="{{ $catUrl($cat) }}" style="color: var(--t-muted);">ARC-0{{ $idx + 2 }} · {{ $cat->name }}</a>@endforeach
        </nav>
        <div class="flex items-center gap-2 lg:hidden">
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="p-2 border cursor-pointer" style="border-color: var(--t-border);">@include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])</button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-2.5 py-1.5 text-xs font-mono whitespace-nowrap" style="background-color: var(--t-text); color: var(--t-bg);">[{{ $cartCount ?? 0 }}]</a>
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="p-1.5 border cursor-pointer" style="border-color: var(--t-border);">@include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])</button>
        </div>
    </div>
    <div class="hidden lg:flex flex-col gap-2 pt-4 border-t font-mono text-xs" style="border-color: var(--t-border);">
        <button type="button" data-k71-open="k71-search-modal" class="w-full py-2 px-3 border flex justify-between cursor-pointer" style="border-color: var(--t-border);"><span>SEARCH VAULT</span><span>⌕</span></button>
        <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="w-full py-2 px-3 flex justify-between" style="background-color: var(--t-text); color: var(--t-bg);"><span>LEDGER</span><span>[<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>]</span></a>
    </div>
</aside>
