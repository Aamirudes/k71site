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
    $eyebrowLabel = 'Specialist Reference';
    $colTitleLabel = 'Technical Catalogue';
@endphp
<header data-bespoke-header="command-palette-hud" data-theme-id="the-specialist" class="sticky top-0 z-40 w-full border-b backdrop-blur-md" style="background-color: color-mix(in srgb, var(--t-surface) 92%, transparent); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-14 flex items-center justify-between gap-3 font-mono">
        <div class="flex items-center gap-3 min-w-0">
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-1.5 border cursor-pointer" style="border-color: var(--t-border); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])
            </button>
            <a href="{{ $storeHomeUrl }}" class="flex items-center gap-2 min-w-0">
                <span class="px-1.5 py-0.5 text-[10px] font-bold" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">SYS.49</span>
                <span class="k71-heading text-sm sm:text-base uppercase tracking-wider truncate" style="color: var(--t-text);">{{ $storeName }}</span>
            </a>
        </div>

        <button type="button" data-k71-open="k71-search-modal" class="hidden md:flex items-center justify-between gap-8 px-3.5 py-1.5 border text-[11px] cursor-pointer hover:opacity-80" style="background-color: var(--t-bg); border-color: var(--t-border); color: var(--t-muted);">
            <span>Search {{ $colTitleLabel }}...</span>
            <span class="px-1.5 py-0.5 text-[9px] border" style="border-color: var(--t-border);">⌘K</span>
        </button>

        <div class="flex items-center gap-3 shrink-0">
            <nav aria-label="HUD sections" class="hidden lg:flex items-center gap-4 text-[11px] uppercase">
                <a href="{{ $storeCollectionUrl }}" style="color: var(--t-accent);">/Catalog</a>
                @foreach($cats->take(3) as $cat)
                    <a href="{{ $catUrl($cat) }}" class="hover:opacity-75" style="color: var(--t-muted);">/{{ $cat->name }}</a>
                @endforeach
            </nav>
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="md:hidden p-1.5 border cursor-pointer" style="border-color: var(--t-border); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])
            </button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-3 py-1.5 border text-[11px] font-bold inline-flex items-center gap-2" style="border-color: var(--t-accent); color: var(--t-text);">
                <span>CART</span>
                <span class="px-1.5 py-0.5" style="background-color: var(--t-accent); color: var(--t-accent-contrast);" data-k71-cart-count>{{ $cartCount ?? 0 }}</span>
            </a>
        </div>
    </div>
</header>