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
    $eyebrowLabel = 'Form & Structure';
    $colTitleLabel = 'Sculptural Living';
@endphp
<header data-bespoke-header="bauhaus-grid-segments" data-theme-id="forma-gallery" class="sticky top-0 z-40 w-full border-b-2" style="background-color: var(--t-bg); border-color: var(--t-text);">
    <div class="max-w-7xl mx-auto flex items-stretch h-14">
        <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden px-4 border-r-2 flex items-center cursor-pointer" style="border-color: var(--t-text); color: var(--t-text);">
            @include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])
        </button>
        <a href="{{ $storeHomeUrl }}" class="px-4 sm:px-6 border-r-2 flex items-center gap-2.5 min-w-0 flex-1 lg:flex-initial" style="border-color: var(--t-text);">
            <span class="w-3.5 h-3.5 inline-block shrink-0" style="background-color: var(--t-accent);"></span>
            <span class="k71-heading text-base sm:text-lg uppercase font-bold tracking-wider truncate" style="color: var(--t-text);">{{ $storeName }}</span>
        </a>
        <nav aria-label="Bauhaus segments" class="hidden lg:flex items-stretch flex-1">
            <a href="{{ $storeCollectionUrl }}" class="px-5 border-r-2 flex items-center text-xs uppercase font-bold tracking-wider" style="border-color: var(--t-text); color: var(--t-accent);">{{ $colTitleLabel }}</a>
            @foreach($cats->take(4) as $cat)
                <a href="{{ $catUrl($cat) }}" class="px-4 border-r flex items-center text-xs uppercase tracking-wider hover:opacity-70 truncate max-w-[140px]" style="border-color: var(--t-border); color: var(--t-text);">{{ $cat->name }}</a>
            @endforeach
        </nav>
        <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="px-4 border-l-2 flex items-center justify-center cursor-pointer" style="border-color: var(--t-text); color: var(--t-text);">
            @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])
        </button>
        <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-4 sm:px-6 border-l-2 flex items-center gap-2 text-xs font-mono font-bold uppercase shrink-0" style="border-color: var(--t-text); background-color: var(--t-accent); color: var(--t-accent-contrast);">
            <span>BAG</span>
            <span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>
        </a>
    </div>
</header>