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
    $eyebrowLabel = 'Draped Elegance';
    $colTitleLabel = 'Graceful Cuts';
@endphp
<header data-bespoke-header="apothecary-arch-salon" data-theme-id="modest-luxe" class="sticky top-0 z-40 w-full border-b" style="background-color: var(--t-bg); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3 flex-1">
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-2 rounded-full border cursor-pointer" style="border-color: var(--t-border); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])
            </button>
            <nav aria-label="Salon links" class="hidden lg:flex items-center gap-5">
                <a href="{{ $storeCollectionUrl }}" class="text-xs uppercase tracking-[0.18em] pb-0.5 border-b" style="border-color: var(--t-accent); color: var(--t-text);">{{ $colTitleLabel }}</a>
                @foreach($cats->take(3) as $cat)
                    <a href="{{ $catUrl($cat) }}" class="text-xs uppercase tracking-[0.16em] hover:opacity-70 transition" style="color: var(--t-muted);">{{ $cat->name }}</a>
                @endforeach
            </nav>
        </div>

        <a href="{{ $storeHomeUrl }}" class="flex flex-col items-center text-center shrink-0 max-w-[48vw]">
            <span class="text-[9px] uppercase tracking-[0.28em]" style="color: var(--t-accent);">{{ $eyebrowLabel }}</span>
            <span class="k71-heading text-xl sm:text-2xl tracking-wide truncate w-full" style="color: var(--t-text);">{{ $storeName }}</span>
        </a>

        <div class="flex items-center justify-end gap-2.5 flex-1">
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="w-9 h-9 rounded-t-full rounded-b-lg border flex items-center justify-center cursor-pointer" style="border-color: var(--t-border); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])
            </button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="h-9 px-3.5 rounded-t-full rounded-b-lg inline-flex items-center gap-1.5 text-xs font-medium border" style="border-color: var(--t-accent); background-color: var(--t-surface); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'bag', 'class' => 'w-3.5 h-3.5'])
                <span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>
            </a>
        </div>
    </div>
</header>