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
    $eyebrowLabel = 'Spatial Hardware';
    $colTitleLabel = 'Hardware Ecosystem';
@endphp
<footer data-bespoke-footer="compact-single-strip" data-theme-id="future-form" class="w-full border-t py-6 px-4 sm:px-6 lg:px-8" style="background-color: var(--t-bg); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-4 text-xs">
        <div class="flex items-center gap-3">
            <span class="w-2 h-2 rounded-full" style="background-color: var(--t-accent);"></span>
            <span class="k71-heading font-semibold" style="color: var(--t-text);">{{ $storeName }}</span>
            <span style="color: var(--t-muted);">· {{ $eyebrowLabel }}</span>
        </div>
        <nav aria-label="Footer" class="flex flex-wrap items-center gap-5">
            <a href="{{ $storeHomeUrl }}" class="hover:opacity-70" style="color: var(--t-muted);">Home</a>
            <a href="{{ $storeCollectionUrl }}" class="hover:opacity-70" style="color: var(--t-text);">{{ $colTitleLabel }}</a>
            <button type="button" data-k71-open="k71-search-modal" class="cursor-pointer hover:opacity-70" style="color: var(--t-muted);">Search</button>
            <a href="{{ route('cart.index') }}" class="hover:opacity-70" style="color: var(--t-muted);">Bag</a>
        </nav>
        <span class="font-mono text-[11px]" style="color: var(--t-muted);">© {{ date('Y') }}</span>
    </div>
</footer>