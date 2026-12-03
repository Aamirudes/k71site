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
    $eyebrowLabel = 'Artisan Confectionery';
    $colTitleLabel = 'Confectionery Boxes';
@endphp
<header data-bespoke-header="frosted-floating-capsule" data-theme-id="sweet-atelier" class="sticky top-0 z-40 w-full px-3 sm:px-6 pt-3 pb-1 pointer-events-none">
    <div class="max-w-6xl mx-auto rounded-full px-4 sm:px-6 h-14 flex items-center justify-between gap-3 border shadow-sm backdrop-blur-xl pointer-events-auto"
         style="background-color: color-mix(in srgb, var(--t-surface) 88%, transparent); border-color: var(--t-border);">
        <div class="flex items-center gap-2 min-w-0">
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-1.5 rounded-full cursor-pointer" style="color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])
            </button>
            <a href="{{ $storeHomeUrl }}" class="k71-heading text-base sm:text-xl tracking-tight truncate max-w-[46vw]" style="color: var(--t-text);">
                {{ $storeName }}
            </a>
        </div>

        <nav aria-label="Capsule nav" class="hidden lg:flex items-center gap-1.5">
            <a href="{{ $storeCollectionUrl }}" class="px-3.5 py-1.5 rounded-full text-xs font-medium transition hover:opacity-80" style="background-color: var(--t-surface-alt); color: var(--t-text);">{{ $colTitleLabel }}</a>
            @foreach($cats->take(4) as $cat)
                <a href="{{ $catUrl($cat) }}" class="px-3 py-1.5 rounded-full text-xs transition hover:opacity-70 truncate max-w-[120px]" style="color: var(--t-muted);">{{ $cat->name }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2 shrink-0">
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="w-9 h-9 rounded-full flex items-center justify-center border cursor-pointer" style="border-color: var(--t-border); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])
            </button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="h-9 px-3.5 rounded-full inline-flex items-center gap-1.5 text-xs font-semibold" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">
                @include('storefront.themes.partials.icon', ['name' => 'bag', 'class' => 'w-3.5 h-3.5'])
                <span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>
            </a>
        </div>
    </div>
</header>