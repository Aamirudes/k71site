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
    $eyebrowLabel = 'Aero Biomechanics';
    $colTitleLabel = 'Performance Lab';
@endphp
<header data-bespoke-header="asymmetric-cover-flag" data-theme-id="motion-lab" class="sticky top-0 z-40 w-full border-b flex items-stretch" style="background-color: var(--t-bg); border-color: var(--t-border);">
    <a href="{{ $storeHomeUrl }}" class="px-4 sm:px-6 flex items-center gap-2 shrink-0" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">
        <span class="text-xs font-mono font-bold tracking-widest uppercase">MO // 14</span>
    </a>
    <div class="flex-1 max-w-7xl mx-auto px-4 sm:px-6 h-14 flex items-center justify-between gap-3 min-w-0">
        <a href="{{ $storeHomeUrl }}" class="k71-heading text-base sm:text-xl truncate" style="color: var(--t-text);">{{ $storeName }}</a>
        <nav aria-label="Navigation" class="hidden lg:flex items-center gap-5">
            <a href="{{ $storeCollectionUrl }}" class="text-xs font-semibold uppercase tracking-[0.14em]" style="color: var(--t-text);">{{ $colTitleLabel }}</a>
            @foreach($cats->take(4) as $cat)
                <a href="{{ $catUrl($cat) }}" class="text-xs uppercase tracking-[0.12em] hover:opacity-70" style="color: var(--t-muted);">{{ $cat->name }}</a>
            @endforeach
        </nav>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="p-2 cursor-pointer" style="color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])
            </button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-3 py-1.5 border text-xs font-semibold inline-flex items-center gap-1.5" style="border-color: var(--t-text); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'bag', 'class' => 'w-3.5 h-3.5'])
                <span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>
            </a>
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-1.5 cursor-pointer" style="color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])
            </button>
        </div>
    </div>
</header>