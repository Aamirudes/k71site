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
<header data-bespoke-header="hypermarket-aisle-search" data-theme-id="market-studio" class="sticky top-0 z-40 w-full border-b shadow-sm" style="background-color: var(--t-bg); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 shrink-0">
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Aisles" class="lg:hidden p-2 rounded-lg border cursor-pointer" style="border-color: var(--t-border); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])
            </button>
            <a href="{{ $storeHomeUrl }}" class="k71-heading text-lg sm:text-2xl font-bold truncate max-w-[44vw]" style="color: var(--t-text);">
                {{ $storeName }}
            </a>
        </div>

        <form action="{{ explode('?', $storeCollectionUrl)[0] }}" method="GET" class="hidden md:flex flex-1 max-w-xl items-center rounded-xl border px-3.5 py-2 gap-2.5" style="background-color: var(--t-surface); border-color: var(--t-border);">
            @if(!empty($isCataloguePreview))<input type="hidden" name="page" value="collection">@endif
            @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4 shrink-0'])
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search {{ $storeName }} departments & items..." class="w-full bg-transparent text-xs outline-none" style="color: var(--t-text);">
            <button type="submit" class="px-2.5 py-1 rounded-lg text-[11px] font-bold shrink-0 cursor-pointer" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">Go</button>
        </form>

        <div class="flex items-center gap-2 shrink-0">
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="md:hidden p-2 rounded-lg border cursor-pointer" style="border-color: var(--t-border); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])
            </button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-3.5 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-2" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">
                @include('storefront.themes.partials.icon', ['name' => 'bag', 'class' => 'w-4 h-4'])
                <span>Basket (<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>)</span>
            </a>
        </div>
    </div>
    @if($cats->isNotEmpty())
        <div class="hidden lg:block border-t" style="background-color: var(--t-surface); border-color: var(--t-border);">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-9 flex items-center gap-6 overflow-x-auto text-xs font-medium">
                <a href="{{ $storeCollectionUrl }}" class="font-bold shrink-0" style="color: var(--t-accent);">{{ $colTitleLabel }}</a>
                @foreach($cats->take(8) as $cat)
                    <a href="{{ $catUrl($cat) }}" class="shrink-0 hover:opacity-75 transition" style="color: var(--t-text);">{{ $cat->name }}</a>
                @endforeach
            </div>
        </div>
    @endif
</header>