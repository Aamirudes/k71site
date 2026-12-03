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
    $eyebrowLabel = 'Modular Engineering';
    $colTitleLabel = 'Engineering Matrix';
@endphp
<header data-bespoke-header="instant-search-studio" data-theme-id="circuit"
        class="sticky top-0 z-40 w-full border-b"
        style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 shrink-0">
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-2 border rounded cursor-pointer" style="border-color: var(--t-border); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])
            </button>
            <a href="{{ $storeHomeUrl }}" class="k71-heading text-lg sm:text-xl font-bold tracking-tight truncate max-w-[42vw]" style="color: var(--t-text);">
                {{ $storeName }}
            </a>
        </div>

        <form action="{{ explode('?', $storeCollectionUrl)[0] }}" method="GET" class="hidden md:flex flex-1 max-w-md items-center border rounded px-3 py-1.5 gap-2" style="background-color: var(--t-bg); border-color: var(--t-border);">
            @if(!empty($isCataloguePreview))<input type="hidden" name="page" value="collection">@endif
            @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4 shrink-0'])
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search {{ $colTitleLabel }}..." class="w-full bg-transparent text-xs outline-none" style="color: var(--t-text);">
        </form>

        <div class="flex items-center gap-3 shrink-0">
            <nav aria-label="Studio links" class="hidden xl:flex items-center gap-4">
                <a href="{{ $storeCollectionUrl }}" class="text-xs font-semibold" style="color: var(--t-accent);">All SKUs</a>
                @foreach($cats->take(3) as $cat)
                    <a href="{{ $catUrl($cat) }}" class="text-xs hover:opacity-75 transition" style="color: var(--t-muted);">{{ $cat->name }}</a>
                @endforeach
            </nav>
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="md:hidden p-2 border rounded cursor-pointer" style="border-color: var(--t-border); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])
            </button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-3.5 py-2 rounded text-xs font-semibold inline-flex items-center gap-1.5" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">
                @include('storefront.themes.partials.icon', ['name' => 'bag', 'class' => 'w-3.5 h-3.5'])
                <span>Bag</span>
                <span class="font-mono" data-k71-cart-count>{{ $cartCount ?? 0 }}</span>
            </a>
        </div>
    </div>
</header>