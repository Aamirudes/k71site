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
<footer data-bespoke-footer="warm-curved-canopy" data-theme-id="sweet-atelier" class="w-full mt-8 rounded-t-[2.25rem] border-t py-12 px-4 sm:px-6 lg:px-8" style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="max-w-6xl mx-auto flex flex-col md:flex-row items-start md:items-center justify-between gap-8">
        <div class="space-y-2 max-w-md">
            <span class="inline-block px-3 py-1 rounded-full text-[10px] font-semibold" style="background-color: var(--t-surface-alt); color: var(--t-accent);">{{ $eyebrowLabel }}</span>
            <h2 class="k71-heading text-2xl sm:text-3xl" style="color: var(--t-text);">{{ $storeName }}</h2>
            <p class="text-xs leading-relaxed" style="color: var(--t-muted);">{{ \Illuminate\Support\Str::limit(strip_tags((string)($vendor->description ?? '')), 120) }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ $storeCollectionUrl }}" class="px-4 py-2 rounded-full text-xs font-semibold" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">{{ $colTitleLabel }}</a>
            @foreach($cats->take(4) as $cat)
                <a href="{{ $catUrl($cat) }}" class="px-4 py-2 rounded-full text-xs border" style="border-color: var(--t-border); color: var(--t-text);">{{ $cat->name }}</a>
            @endforeach
        </div>
    </div>
</footer>