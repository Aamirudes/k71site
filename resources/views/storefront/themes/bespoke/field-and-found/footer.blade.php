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
<footer data-bespoke-footer="heritage-framed-columns" data-theme-id="field-and-found" class="w-full py-10 px-4 sm:px-6 lg:px-8 border-t" style="background-color: var(--t-bg); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto border p-6 sm:p-8" style="border-color: var(--t-border); background-color: var(--t-surface);">
        <div class="text-center pb-6 mb-6 border-b" style="border-color: var(--t-border);">
            <span class="text-[10px] uppercase tracking-[0.28em]" style="color: var(--t-accent);">{{ $eyebrowLabel }}</span>
            <h2 class="k71-heading text-2xl sm:text-3xl mt-1" style="color: var(--t-text);">{{ $storeName }}</h2>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 text-center text-xs">
            <div class="space-y-1.5">
                <p class="uppercase tracking-[0.2em] font-semibold" style="color: var(--t-text);">Archives</p>
                <a href="{{ $storeHomeUrl }}" class="block" style="color: var(--t-muted);">Home</a>
                <a href="{{ $storeCollectionUrl }}" class="block" style="color: var(--t-muted);">{{ $colTitleLabel }}</a>
            </div>
            <div class="space-y-1.5">
                <p class="uppercase tracking-[0.2em] font-semibold" style="color: var(--t-text);">Curated Rooms</p>
                @foreach($cats->take(3) as $cat)
                    <a href="{{ $catUrl($cat) }}" class="block" style="color: var(--t-muted);">{{ $cat->name }}</a>
                @endforeach
            </div>
            <div class="space-y-1.5">
                <p class="uppercase tracking-[0.2em] font-semibold" style="color: var(--t-text);">House</p>
                <span class="block" style="color: var(--t-muted);">{{ $vendor->city ?? 'Atelier Dispatch' }}</span>
                <span class="block" style="color: var(--t-muted);">© {{ date('Y') }}</span>
            </div>
        </div>
    </div>
</footer>