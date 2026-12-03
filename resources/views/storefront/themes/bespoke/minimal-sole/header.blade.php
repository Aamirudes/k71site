@php
    $storeName = $storeName ?? ($vendor->shop_name ?? 'K71 Store');
    $storeHomeUrl = $storeHomeUrl ?? (!empty($previewFrameBaseUrl)
        ? ($previewFrameBaseUrl . (str_contains($previewFrameBaseUrl, '?') ? '&' : '?') . 'page=home')
        : ($vendor->storefront_url . (!empty($isPreview) ? '?preview=1' : '')));
    $storeCollectionUrl = $storeCollectionUrl ?? (!empty($previewFrameBaseUrl)
        ? ($previewFrameBaseUrl . (str_contains($previewFrameBaseUrl, '?') ? '&' : '?') . 'page=collection')
        : route('storefront.collection', ['slug' => $vendor->slug]) . (!empty($isPreview) ? '?preview=1' : ''));
    $catUrl = fn ($cat) => $storeCollectionUrl . (str_contains($storeCollectionUrl, '?') ? '&' : '?') . 'category=' . urlencode($cat->slug);
    $cats = ($vendorCategories ?? collect())->values();
    $eyebrowLabel = 'Pure Footwear';
    $colTitleLabel = 'Footwear Directory';
@endphp
<header data-bespoke-header="corner-pinned-editorial" data-theme-id="minimal-sole"
        class="sticky top-0 z-40 w-full border-b"
        style="background-color: var(--t-bg); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-14 flex items-center justify-between gap-4">
        <a href="{{ $storeHomeUrl }}" class="flex items-center gap-2.5 min-w-0">
            <span class="px-2 py-0.5 text-[10px] font-mono uppercase font-bold" style="background-color: var(--t-text); color: var(--t-bg);">MI</span>
            <span class="k71-heading text-base sm:text-xl uppercase tracking-[0.12em] truncate" style="color: var(--t-text);">{{ $storeName }}</span>
        </a>

        <div class="flex items-center gap-3 sm:gap-5 shrink-0">
            <nav aria-label="Editorial index" class="hidden lg:flex items-center gap-5 mr-4">
                <a href="{{ $storeCollectionUrl }}" class="text-xs uppercase tracking-[0.18em] font-semibold" style="color: var(--t-text);">Catalog</a>
                @foreach($cats->take(4) as $cat)
                    <a href="{{ $catUrl($cat) }}" class="text-xs uppercase tracking-[0.16em] hover:opacity-60 transition" style="color: var(--t-muted);">{{ $cat->name }}</a>
                @endforeach
            </nav>
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="text-xs uppercase tracking-[0.18em] cursor-pointer" style="color: var(--t-text);">Find</button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-3 py-1 text-xs font-mono border" style="border-color: var(--t-text); color: var(--t-text);">
                BAG/<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>
            </a>
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-1.5 cursor-pointer" style="color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])
            </button>
        </div>
    </div>
</header>