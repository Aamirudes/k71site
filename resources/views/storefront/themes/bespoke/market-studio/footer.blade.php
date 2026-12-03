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
    $eyebrowLabel = 'Direct Department Store';
    $colTitleLabel = 'Complete Directory';
@endphp
<footer data-bespoke-footer="retail-4col-directory" data-theme-id="market-studio" class="w-full border-t py-10 px-4 sm:px-6 lg:px-8" style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto space-y-8">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pb-6 border-b text-xs" style="border-color: var(--t-border);">
            <div class="flex items-center gap-2" style="color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'shield', 'class' => 'w-4 h-4 shrink-0'])
                <span>Verified Storefront</span>
            </div>
            <div class="flex items-center gap-2" style="color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'truck', 'class' => 'w-4 h-4 shrink-0'])
                <span>Tracked Dispatch</span>
            </div>
            <div class="flex items-center gap-2" style="color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'refresh', 'class' => 'w-4 h-4 shrink-0'])
                <span>Easy Support</span>
            </div>
            <div class="flex items-center gap-2" style="color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'check', 'class' => 'w-4 h-4 shrink-0'])
                <span>Direct Inventory</span>
            </div>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 text-xs">
            <div class="col-span-2 md:col-span-1 space-y-1.5">
                <h2 class="k71-heading text-lg font-bold" style="color: var(--t-text);">{{ $storeName }}</h2>
                <p style="color: var(--t-muted);">{{ $eyebrowLabel }}</p>
            </div>
            <div class="space-y-1.5">
                <p class="font-bold" style="color: var(--t-text);">Directory</p>
                <a href="{{ $storeHomeUrl }}" class="block" style="color: var(--t-muted);">Home</a>
                <a href="{{ $storeCollectionUrl }}" class="block" style="color: var(--t-muted);">{{ $colTitleLabel }}</a>
            </div>
            <div class="space-y-1.5">
                <p class="font-bold" style="color: var(--t-text);">Categories</p>
                @foreach($cats->take(4) as $cat)
                    <a href="{{ $catUrl($cat) }}" class="block" style="color: var(--t-muted);">{{ $cat->name }}</a>
                @endforeach
            </div>
            <div class="space-y-1.5">
                <p class="font-bold" style="color: var(--t-text);">Store Info</p>
                <span class="block" style="color: var(--t-muted);">{{ $vendor->city ?? 'India' }}</span>
                <span class="block" style="color: var(--t-muted);">© {{ date('Y') }} {{ $storeName }}</span>
            </div>
        </div>
    </div>
</footer>