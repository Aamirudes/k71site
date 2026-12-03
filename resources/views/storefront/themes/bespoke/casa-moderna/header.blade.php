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
    $eyebrowLabel = 'Milanese Living';
    $colTitleLabel = 'Architectural Furniture';
@endphp
<header data-bespoke-header="couture-runway-bar" data-theme-id="casa-moderna"
        class="sticky top-0 z-40 w-full backdrop-blur-md border-b"
        style="background-color: color-mix(in srgb, var(--t-bg) 88%, transparent); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-14 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3 lg:hidden">
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="p-1.5 -ml-1.5 cursor-pointer" style="color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-5 h-5'])
            </button>
        </div>

        <nav aria-label="Runway sections" class="hidden lg:flex items-center gap-6 flex-1">
            <a href="{{ $storeCollectionUrl }}" class="text-[11px] uppercase tracking-[0.22em] hover:opacity-60 transition" style="color: var(--t-text);">Runway</a>
            @foreach($cats->take(3) as $cat)
                <a href="{{ $catUrl($cat) }}" class="text-[11px] uppercase tracking-[0.22em] hover:opacity-60 transition truncate max-w-[120px]" style="color: var(--t-muted);">{{ $cat->name }}</a>
            @endforeach
        </nav>

        <a href="{{ $storeHomeUrl }}" class="k71-heading text-lg sm:text-2xl tracking-[0.12em] uppercase text-center truncate max-w-[55vw]" style="color: var(--t-text);">
            {{ $storeName }}
        </a>

        <div class="flex items-center justify-end gap-4 sm:gap-5 flex-1">
            <button type="button" data-k71-open="k71-search-modal" class="text-[11px] uppercase tracking-[0.18em] inline-flex items-center gap-1.5 cursor-pointer hover:opacity-65 transition" style="color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-3.5 h-3.5'])
                <span class="hidden sm:inline">Index</span>
            </button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="text-[11px] uppercase tracking-[0.18em] inline-flex items-center gap-1.5 font-medium" style="color: var(--t-text);">
                <span>Bag</span>
                <span class="px-1.5 py-0.5 text-[10px] border" style="border-color: var(--t-border);" data-k71-cart-count>{{ $cartCount ?? 0 }}</span>
            </a>
        </div>
    </div>
</header>