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
    $eyebrowLabel = 'Maison Épicerie';
    $colTitleLabel = 'Tasting Selection';
@endphp
<header data-bespoke-header="heritage-crest-double" data-theme-id="maison-gourmet"
        class="sticky top-0 z-40 w-full border-b"
        style="background-color: var(--t-bg); border-color: var(--t-border);">
    <div class="border-b py-1.5 px-4 sm:px-6 lg:px-8 text-[10px] uppercase tracking-[0.22em] flex items-center justify-between"
         style="background-color: var(--t-surface); border-color: var(--t-border); color: var(--t-muted);">
        <span class="truncate">{{ $eyebrowLabel }} · Est. {{ date('Y') }}</span>
        <div class="flex items-center gap-4 shrink-0">
            <button type="button" data-k71-open="k71-search-modal" class="hover:opacity-70 cursor-pointer uppercase tracking-[0.2em]">Search</button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="font-semibold" style="color: var(--t-text);">
                Bag (<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>)
            </a>
        </div>
    </div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
        <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-1.5 border cursor-pointer" style="border-color: var(--t-border); color: var(--t-text);">
            @include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])
        </button>

        <nav aria-label="Primary left" class="hidden lg:flex items-center gap-6 flex-1">
            @foreach($cats->take(3) as $cat)
                <a href="{{ $catUrl($cat) }}" class="text-xs uppercase tracking-[0.18em] hover:opacity-70 transition" style="color: var(--t-text);">{{ $cat->name }}</a>
            @endforeach
        </nav>

        <a href="{{ $storeHomeUrl }}" class="flex items-center gap-2.5 px-3 py-1 border mx-auto" style="border-color: var(--t-border);">
            <span class="w-6 h-6 text-[10px] font-serif font-bold flex items-center justify-center border" style="border-color: var(--t-accent); color: var(--t-accent);">MA</span>
            <span class="k71-heading text-lg sm:text-xl tracking-wide truncate max-w-[46vw]" style="color: var(--t-text);">{{ $storeName }}</span>
        </a>

        <nav aria-label="Primary right" class="hidden lg:flex items-center justify-end gap-6 flex-1">
            <a href="{{ $storeCollectionUrl }}" class="text-xs uppercase tracking-[0.18em] font-semibold" style="color: var(--t-accent);">{{ $colTitleLabel }}</a>
            @foreach($cats->skip(3)->take(2) as $cat)
                <a href="{{ $catUrl($cat) }}" class="text-xs uppercase tracking-[0.18em] hover:opacity-70 transition" style="color: var(--t-text);">{{ $cat->name }}</a>
            @endforeach
        </nav>
        <div class="lg:hidden w-8"></div>
    </div>
</header>