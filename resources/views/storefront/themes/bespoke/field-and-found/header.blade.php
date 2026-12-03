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
    $eyebrowLabel = 'Field Tested Equipment';
    $colTitleLabel = 'Expedition Gear';
@endphp
<header data-bespoke-header="roastery-copper-bar" data-theme-id="field-and-found" class="sticky top-0 z-40 w-full border-b" style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-2 border cursor-pointer" style="border-color: var(--t-border); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])
            </button>
            <a href="{{ $storeHomeUrl }}" class="flex items-center gap-3 min-w-0">
                <span class="w-8 h-8 flex items-center justify-center text-xs font-mono font-bold shrink-0" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">FI</span>
                <div class="min-w-0">
                    <span class="block text-[9px] font-mono uppercase tracking-[0.2em] truncate" style="color: var(--t-accent);">{{ $eyebrowLabel }}</span>
                    <span class="k71-heading text-base sm:text-xl leading-tight block truncate" style="color: var(--t-text);">{{ $storeName }}</span>
                </div>
            </a>
        </div>

        <nav aria-label="Workshop sections" class="hidden lg:flex items-center gap-6">
            <a href="{{ $storeCollectionUrl }}" class="text-xs font-mono uppercase tracking-[0.16em] font-semibold" style="color: var(--t-accent);">{{ $colTitleLabel }}</a>
            @foreach($cats->take(5) as $cat)
                <a href="{{ $catUrl($cat) }}" class="text-xs font-mono uppercase tracking-[0.14em] hover:opacity-75 transition" style="color: var(--t-muted);">{{ $cat->name }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2 shrink-0">
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="p-2 border cursor-pointer hover:opacity-75" style="border-color: var(--t-border); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])
            </button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-3.5 py-2 text-xs font-mono font-bold inline-flex items-center gap-2" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">
                <span>BAG</span>
                <span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>
            </a>
        </div>
    </div>
</header>