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
    $eyebrowLabel = 'Curated Antiquities';
    $colTitleLabel = 'Catalogued Objects';
@endphp
<aside data-bespoke-header="left-exhibition-rail" data-theme-id="artifact"
       class="lg:w-64 xl:w-72 lg:h-screen lg:self-start lg:sticky lg:top-0 lg:shrink-0 z-30 flex lg:flex-col justify-between px-4 py-3 lg:p-6 border-b lg:border-b-0 lg:border-r overflow-y-auto"
       style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="flex lg:flex-col items-center lg:items-start justify-between w-full gap-4">
        <div class="flex items-center gap-3 lg:block lg:space-y-2 min-w-0">
            <span class="hidden lg:inline-block text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--t-muted);">EXHIBITION 21 · {{ $eyebrowLabel }}</span>
            <a href="{{ $storeHomeUrl }}" class="k71-heading text-xl sm:text-2xl lg:text-3xl leading-none block truncate" style="color: var(--t-text);">
                {{ $storeName }}
            </a>
        </div>

        <nav aria-label="Exhibition index" class="hidden lg:flex flex-col w-full gap-1.5 pt-6 border-t" style="border-color: var(--t-border);">
            <a href="{{ $storeHomeUrl }}" class="text-xs uppercase tracking-[0.16em] py-1.5 flex items-center justify-between hover:opacity-70 transition" style="color: var(--t-text);">
                <span>00. Overview</span>
                <span class="text-[10px] opacity-50">↗</span>
            </a>
            <a href="{{ $storeCollectionUrl }}" class="text-xs uppercase tracking-[0.16em] py-1.5 flex items-center justify-between hover:opacity-70 transition" style="color: var(--t-accent);">
                <span>01. {{ $colTitleLabel }}</span>
                <span class="text-[10px]">All</span>
            </a>
            @foreach($cats->take(6) as $idx => $cat)
                <a href="{{ $catUrl($cat) }}" class="text-xs py-1 flex items-center justify-between hover:opacity-70 transition truncate" style="color: var(--t-muted);">
                    <span class="truncate">{{ str_pad((string)($idx + 2), 2, '0', STR_PAD_LEFT) }}. {{ $cat->name }}</span>
                    @if(isset($cat->products_count))
                        <span class="text-[10px] font-mono opacity-60">{{ $cat->products_count }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2 lg:hidden shrink-0">
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="p-2 border cursor-pointer" style="border-color: var(--t-border); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])
            </button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-2.5 py-1.5 text-xs font-mono border inline-flex items-center gap-1" style="border-color: var(--t-text); color: var(--t-text);">
                <span>BAG</span>
                <span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>
            </a>
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="p-2 border cursor-pointer" style="border-color: var(--t-border); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])
            </button>
        </div>
    </div>

    <div class="hidden lg:flex flex-col gap-3 pt-6 border-t" style="border-color: var(--t-border);">
        <button type="button" data-k71-open="k71-search-modal" class="w-full py-2 px-3 border text-xs uppercase tracking-[0.16em] flex items-center justify-between cursor-pointer hover:opacity-75 transition" style="border-color: var(--t-border); color: var(--t-text);">
            <span>Search Archive</span>
            @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-3.5 h-3.5'])
        </button>
        <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="w-full py-2.5 px-3 text-xs uppercase tracking-[0.16em] font-semibold flex items-center justify-between transition" style="background-color: var(--t-text); color: var(--t-bg);">
            <span>Acquisition Bag</span>
            <span>[<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>]</span>
        </a>
    </div>
</aside>