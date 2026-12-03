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
    $eyebrowLabel = 'Haute Couture Maison';
    $colTitleLabel = 'Runway Catalogue';
@endphp
<footer data-bespoke-footer="oversized-wordmark" data-theme-id="maison-elite" class="w-full border-t pt-12 pb-6 px-4 sm:px-6 lg:px-8 overflow-hidden" style="background-color: var(--t-bg); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto space-y-10">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-6 text-xs">
            <div class="col-span-2 sm:col-span-1 space-y-2">
                <p class="text-[10px] uppercase tracking-[0.22em]" style="color: var(--t-accent);">{{ $eyebrowLabel }}</p>
                <p style="color: var(--t-muted);">{{ \Illuminate\Support\Str::limit(strip_tags((string)($vendor->description ?? 'Curated house edition.')), 110) }}</p>
            </div>
            <div class="space-y-1.5">
                <p class="uppercase tracking-[0.18em] text-[10px] font-semibold" style="color: var(--t-text);">Departments</p>
                @foreach($cats->take(4) as $cat)
                    <a href="{{ $catUrl($cat) }}" class="block hover:opacity-70" style="color: var(--t-muted);">{{ $cat->name }}</a>
                @endforeach
            </div>
            <div class="space-y-1.5">
                <p class="uppercase tracking-[0.18em] text-[10px] font-semibold" style="color: var(--t-text);">Navigation</p>
                <a href="{{ $storeHomeUrl }}" class="block hover:opacity-70" style="color: var(--t-muted);">Front Page</a>
                <a href="{{ $storeCollectionUrl }}" class="block hover:opacity-70" style="color: var(--t-muted);">{{ $colTitleLabel }}</a>
                <a href="{{ route('cart.index') }}" class="block hover:opacity-70" style="color: var(--t-muted);">Shopping Bag</a>
            </div>
            <div class="space-y-1.5">
                <p class="uppercase tracking-[0.18em] text-[10px] font-semibold" style="color: var(--t-text);">Client Care</p>
                <span class="block" style="color: var(--t-muted);">{{ $vendor->city ?? 'Direct Dispatch' }}</span>
                <span class="block" style="color: var(--t-muted);">© {{ date('Y') }} {{ $storeName }}</span>
            </div>
        </div>
        <div class="pt-6 border-t select-none" style="border-color: var(--t-border);">
            <p class="k71-heading text-[13vw] sm:text-[9.5vw] leading-[0.88] uppercase tracking-tighter text-center truncate" style="color: var(--t-text);">{{ $storeName }}</p>
        </div>
    </div>
</footer>