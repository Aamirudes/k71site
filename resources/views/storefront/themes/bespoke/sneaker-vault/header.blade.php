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
<header data-bespoke-header="brutalist-marquee-bar" data-theme-id="sneaker-vault" class="sticky top-0 z-40 w-full" style="background-color: var(--t-bg);">
    <div class="w-full py-1 px-3 text-[10px] font-mono uppercase tracking-[0.22em] flex items-center justify-between overflow-hidden border-b-2"
         style="background-color: var(--t-text); color: var(--t-bg); border-color: var(--t-text);">
        <span class="truncate">{{ $eyebrowLabel }} // VERIFIED DIRECT DISPATCH</span>
        <span class="hidden sm:inline shrink-0 font-bold" style="color: var(--t-accent);">● DROP 13 LIVE</span>
    </div>
    <div class="max-w-7xl mx-auto border-b-2 px-4 sm:px-6 lg:px-8 h-14 flex items-center justify-between gap-2" style="border-color: var(--t-text);">
        <div class="flex items-center gap-2 min-w-0">
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-1.5 border-2 cursor-pointer" style="border-color: var(--t-text); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])
            </button>
            <a href="{{ $storeHomeUrl }}" class="k71-heading text-lg sm:text-2xl uppercase tracking-tighter font-extrabold truncate max-w-[46vw]" style="color: var(--t-text);">
                {{ $storeName }}
            </a>
        </div>

        <nav aria-label="Drop nav" class="hidden lg:flex items-center border-x-2 h-full" style="border-color: var(--t-text);">
            <a href="{{ $storeCollectionUrl }}" class="px-4 h-full flex items-center text-xs font-mono uppercase font-bold border-r-2 hover:opacity-80" style="border-color: var(--t-text); background-color: var(--t-accent); color: var(--t-accent-contrast);">{{ $colTitleLabel }}</a>
            @foreach($cats->take(4) as $cat)
                <a href="{{ $catUrl($cat) }}" class="px-3.5 h-full flex items-center text-xs font-mono uppercase border-r last:border-r-0 hover:opacity-70" style="border-color: var(--t-border); color: var(--t-text);">{{ $cat->name }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2 shrink-0">
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="px-2.5 py-1.5 border-2 text-[11px] font-mono font-bold uppercase cursor-pointer" style="border-color: var(--t-text); color: var(--t-text);">FIND</button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-3 py-1.5 border-2 text-[11px] font-mono font-bold uppercase" style="border-color: var(--t-text); background-color: var(--t-text); color: var(--t-bg);">
                BAG[<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>]
            </a>
        </div>
    </div>
</header>