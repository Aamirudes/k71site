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
    $eyebrowLabel = 'Small-Batch Harvest';
    $colTitleLabel = 'Pantry Reserves';
@endphp
<header data-bespoke-header="broadsheet-two-row" data-theme-id="artisan-pantry"
        class="sticky top-0 z-40 w-full border-b-2"
        style="background-color: var(--t-bg); border-color: var(--t-text);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-2.5 pb-2">
        <div class="flex items-center justify-between text-[10px] font-mono uppercase tracking-[0.18em] pb-2 border-b" style="border-color: var(--t-border); color: var(--t-muted);">
            <span>{{ $eyebrowLabel }}</span>
            <span class="hidden sm:inline">{{ strtoupper($manifest['name']) }} · NO. 39</span>
            <span>{{ date('d M Y') }}</span>
        </div>
        <div class="py-2.5 flex items-center justify-between gap-3">
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-1.5 border cursor-pointer" style="border-color: var(--t-text); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])
            </button>
            <a href="{{ $storeHomeUrl }}" class="k71-heading text-2xl sm:text-4xl tracking-tight leading-none truncate" style="color: var(--t-text);">
                {{ $storeName }}
            </a>
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <button type="button" data-k71-open="k71-search-modal" class="px-2.5 py-1.5 border text-[11px] font-mono uppercase cursor-pointer" style="border-color: var(--t-text); color: var(--t-text);">Index</button>
                <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-3 py-1.5 text-[11px] font-mono uppercase font-bold" style="background-color: var(--t-text); color: var(--t-bg);">
                    Bag [<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>]
                </a>
            </div>
        </div>
        <nav aria-label="Broadsheet sections" class="hidden lg:flex items-center gap-6 pt-2 border-t text-xs font-mono uppercase tracking-[0.14em]" style="border-color: var(--t-border);">
            <a href="{{ $storeHomeUrl }}" class="hover:underline" style="color: var(--t-text);">Front Page</a>
            <a href="{{ $storeCollectionUrl }}" class="font-semibold hover:underline" style="color: var(--t-accent);">{{ $colTitleLabel }}</a>
            @foreach($cats->take(6) as $cat)
                <a href="{{ $catUrl($cat) }}" class="hover:underline truncate max-w-[140px]" style="color: var(--t-muted);">{{ $cat->name }}</a>
            @endforeach
        </nav>
    </div>
</header>