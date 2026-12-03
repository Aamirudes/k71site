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
    $eyebrowLabel = 'Form & Structure';
    $colTitleLabel = 'Sculptural Living';
@endphp
<footer data-bespoke-footer="newspaper-colophon" data-theme-id="forma-gallery" class="w-full border-t-2 py-10 px-4 sm:px-6 lg:px-8" style="background-color: var(--t-surface); border-color: var(--t-text);">
    <div class="max-w-7xl mx-auto">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-8 pb-8 border-b" style="border-color: var(--t-border);">
            <div class="md:col-span-5 space-y-2">
                <p class="text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--t-accent);">COLOPHON · {{ $eyebrowLabel }}</p>
                <h2 class="k71-heading text-2xl sm:text-3xl" style="color: var(--t-text);">{{ $storeName }}</h2>
                <p class="text-xs leading-relaxed" style="color: var(--t-muted);">{{ \Illuminate\Support\Str::limit(strip_tags((string)($vendor->description ?? '')), 150) }}</p>
            </div>
            <div class="md:col-span-3 space-y-1.5 text-xs font-mono">
                <p class="font-bold uppercase pb-1 border-b" style="border-color: var(--t-border); color: var(--t-text);">Index</p>
                <a href="{{ $storeHomeUrl }}" class="block hover:underline" style="color: var(--t-muted);">Home Edition</a>
                <a href="{{ $storeCollectionUrl }}" class="block hover:underline" style="color: var(--t-muted);">{{ $colTitleLabel }}</a>
                <a href="{{ route('cart.index') }}" class="block hover:underline" style="color: var(--t-muted);">Bag</a>
            </div>
            <div class="md:col-span-4 space-y-1.5 text-xs font-mono">
                <p class="font-bold uppercase pb-1 border-b" style="border-color: var(--t-border); color: var(--t-text);">Sections</p>
                <div class="grid grid-cols-2 gap-1.5">
                    @foreach($cats->take(6) as $cat)
                        <a href="{{ $catUrl($cat) }}" class="truncate hover:underline" style="color: var(--t-muted);">{{ $cat->name }}</a>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="pt-4 flex flex-wrap items-center justify-between gap-2 text-[11px] font-mono" style="color: var(--t-muted);">
            <span>PUBLISHED BY {{ strtoupper($storeName) }}</span>
            <span>{{ date('Y') }} · K71 STOREFRONT ARCHIVE</span>
        </div>
    </div>
</footer>