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
    $eyebrowLabel = 'VAULT // VERIFIED';
    $colTitleLabel = 'DEADSTOCK ARCHIVE';
@endphp
<footer data-bespoke-footer="brutalist-ticker-footer" data-theme-id="sneaker-vault" class="w-full border-t-2" style="background-color: var(--t-bg); border-color: var(--t-text);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="border-2 p-4" style="border-color: var(--t-text);">
            <p class="text-[10px] font-mono uppercase font-bold" style="color: var(--t-accent);">{{ $eyebrowLabel }}</p>
            <p class="k71-heading text-2xl uppercase font-extrabold mt-1" style="color: var(--t-text);">{{ $storeName }}</p>
        </div>
        <div class="border-2 p-4 flex flex-wrap gap-3 items-center font-mono text-xs uppercase font-bold" style="border-color: var(--t-text);">
            <a href="{{ $storeCollectionUrl }}" class="underline" style="color: var(--t-text);">[{{ $colTitleLabel }}]</a>
            @foreach($cats->take(4) as $cat)
                <a href="{{ $catUrl($cat) }}" class="hover:underline" style="color: var(--t-muted);">/{{ $cat->name }}</a>
            @endforeach
        </div>
        <div class="border-2 p-4 flex items-center justify-between font-mono text-xs" style="background-color: var(--t-text); color: var(--t-bg); border-color: var(--t-text);">
            <span>OFFICIAL DROP ENGINE</span>
            <span>{{ date('Y') }}</span>
        </div>
    </div>
</footer>