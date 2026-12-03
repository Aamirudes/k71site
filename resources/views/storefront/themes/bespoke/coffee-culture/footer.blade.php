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
    $eyebrowLabel = 'Single-Origin Roaster';
    $colTitleLabel = 'Roastery Lots';
@endphp
<footer data-bespoke-footer="dark-monolith-4col" data-theme-id="coffee-culture" class="w-full border-t py-12 px-4 sm:px-6 lg:px-8" style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto grid grid-cols-2 md:grid-cols-4 gap-8 text-xs">
        <div class="col-span-2 md:col-span-1 space-y-3">
            <span class="inline-block w-3 h-3" style="background-color: var(--t-accent);"></span>
            <p class="k71-heading text-xl uppercase tracking-wider" style="color: var(--t-text);">{{ $storeName }}</p>
            <p class="leading-relaxed" style="color: var(--t-muted);">{{ $eyebrowLabel }}</p>
        </div>
        <div class="space-y-2">
            <p class="font-mono text-[10px] uppercase tracking-[0.2em]" style="color: var(--t-accent);">Catalog</p>
            <a href="{{ $storeCollectionUrl }}" class="block hover:opacity-75" style="color: var(--t-text);">{{ $colTitleLabel }}</a>
            @foreach($cats->take(4) as $cat)
                <a href="{{ $catUrl($cat) }}" class="block hover:opacity-75" style="color: var(--t-muted);">{{ $cat->name }}</a>
            @endforeach
        </div>
        <div class="space-y-2">
            <p class="font-mono text-[10px] uppercase tracking-[0.2em]" style="color: var(--t-accent);">Utility</p>
            <button type="button" data-k71-open="k71-search-modal" class="block cursor-pointer hover:opacity-75" style="color: var(--t-muted);">Search Store</button>
            <a href="{{ route('cart.index') }}" class="block hover:opacity-75" style="color: var(--t-muted);">View Bag</a>
        </div>
        <div class="space-y-2">
            <p class="font-mono text-[10px] uppercase tracking-[0.2em]" style="color: var(--t-accent);">Provenance</p>
            <span class="block" style="color: var(--t-muted);">{{ $vendor->city ?? 'Official Dispatch' }}</span>
            <span class="block font-mono opacity-75" style="color: var(--t-muted);">© {{ date('Y') }}</span>
        </div>
    </div>
</footer>