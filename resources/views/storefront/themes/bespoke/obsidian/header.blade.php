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
    $eyebrowLabel = 'Nocturnal Atelier';
    $colTitleLabel = 'Midnight Edit';
@endphp
<header data-bespoke-header="obsidian-glass-overlay" data-theme-id="obsidian"
        class="sticky top-0 z-40 w-full backdrop-blur-xl border-b"
        style="background-color: color-mix(in srgb, var(--t-bg) 82%, transparent); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-2 rounded-full border cursor-pointer" style="border-color: var(--t-border); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])
            </button>
            <a href="{{ $storeHomeUrl }}" class="flex items-center gap-2.5 min-w-0">
                <span class="w-2 h-2 rounded-full shrink-0" style="background-color: var(--t-accent); box-shadow: 0 0 10px var(--t-accent);"></span>
                <span class="k71-heading text-lg sm:text-xl tracking-[0.1em] uppercase truncate" style="color: var(--t-text);">{{ $storeName }}</span>
            </a>
        </div>

        <nav aria-label="Showroom links" class="hidden lg:flex items-center gap-1 px-2 py-1 rounded-full border" style="background-color: var(--t-surface); border-color: var(--t-border);">
            <a href="{{ $storeCollectionUrl }}" class="px-3.5 py-1 rounded-full text-[11px] uppercase tracking-[0.16em] font-medium" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">Showroom</a>
            @foreach($cats->take(4) as $cat)
                <a href="{{ $catUrl($cat) }}" class="px-3 py-1 rounded-full text-[11px] uppercase tracking-[0.14em] hover:opacity-80 transition truncate max-w-[130px]" style="color: var(--t-muted);">{{ $cat->name }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2 shrink-0">
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="w-9 h-9 rounded-full border flex items-center justify-center cursor-pointer hover:opacity-80 transition" style="border-color: var(--t-border); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])
            </button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="h-9 px-3.5 rounded-full inline-flex items-center gap-2 text-xs font-semibold" style="background-color: var(--t-surface); border: 1px solid var(--t-accent); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'bag', 'class' => 'w-3.5 h-3.5'])
                <span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>
            </a>
        </div>
    </div>
</header>