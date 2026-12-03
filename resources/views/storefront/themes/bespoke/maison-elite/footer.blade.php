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
@endphp

<footer data-bespoke-footer="atelier-noir-monolith" data-theme-id="maison-elite" class="w-full border-t pt-14 pb-8 px-4 sm:px-6 lg:px-10 overflow-hidden" style="background-color: var(--t-bg); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto space-y-12">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-8 text-xs">
            <div class="col-span-2 sm:col-span-1 space-y-2">
                <p class="text-[10px] font-mono uppercase tracking-[0.24em]" style="color: var(--t-accent);">Atelier Noir · 01</p>
                <p class="leading-relaxed" style="color: var(--t-muted);">{{ \Illuminate\Support\Str::limit(strip_tags((string) ($vendor->description ?? 'Sculptural runway collections.')), 115) }}</p>
            </div>
            <div class="space-y-2">
                <p class="uppercase tracking-[0.2em] text-[10px] font-mono" style="color: var(--t-text);">Collections</p>
                @foreach($cats->take(4) as $cat)
                    <a href="{{ $catUrl($cat) }}" class="block hover:opacity-65 transition" style="color: var(--t-muted);">{{ $cat->name }}</a>
                @endforeach
            </div>
            <div class="space-y-2">
                <p class="uppercase tracking-[0.2em] text-[10px] font-mono" style="color: var(--t-text);">Navigation</p>
                <a href="{{ $storeHomeUrl }}" class="block hover:opacity-65" style="color: var(--t-muted);">Maison Overview</a>
                <a href="{{ $storeCollectionUrl }}" class="block hover:opacity-65" style="color: var(--t-muted);">Runway Catalogue</a>
                <a href="{{ route('cart.index') }}" class="block hover:opacity-65" style="color: var(--t-muted);">Acquisition Bag</a>
            </div>
            <div class="space-y-2">
                <p class="uppercase tracking-[0.2em] text-[10px] font-mono" style="color: var(--t-text);">Maison</p>
                <span class="block" style="color: var(--t-muted);">{{ $vendor->city ?? 'Flagship Atelier' }}</span>
                <span class="block font-mono opacity-75" style="color: var(--t-muted);">© {{ date('Y') }} {{ $storeName }}</span>
            </div>
        </div>
        <div class="pt-6 border-t select-none" style="border-color: var(--t-border);">
            <p class="k71-heading text-[12vw] sm:text-[9vw] leading-[0.86] uppercase tracking-tighter text-center truncate" style="color: var(--t-text);">{{ $storeName }}</p>
        </div>
    </div>
</footer>
