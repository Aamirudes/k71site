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
    $eyebrowLabel = 'Dermatological Lab';
    $colTitleLabel = 'Active Formulas';
@endphp
<header data-bespoke-header="clinical-regimen-bar" data-theme-id="pure-science" class="sticky top-0 z-40 w-full border-b" style="background-color: var(--t-bg); border-color: var(--t-border);">
    <div class="w-full py-1 px-4 text-center text-[10px] font-mono uppercase tracking-[0.2em] border-b" style="background-color: var(--t-surface); border-color: var(--t-border); color: var(--t-accent);">
        LAB PROTOCOL 34 · {{ $eyebrowLabel }} · BATCH VERIFIED
    </div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-14 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-1.5 border cursor-pointer" style="border-color: var(--t-border); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-4 h-4'])
            </button>
            <a href="{{ $storeHomeUrl }}" class="k71-heading text-lg sm:text-xl tracking-tight font-semibold truncate max-w-[48vw]" style="color: var(--t-text);">{{ $storeName }}</a>
        </div>
        <nav aria-label="Lab formulations" class="hidden lg:flex items-center gap-5">
            <a href="{{ $storeCollectionUrl }}" class="text-xs font-semibold px-3 py-1 rounded border" style="border-color: var(--t-accent); color: var(--t-accent);">All Formulations</a>
            @foreach($cats->take(4) as $cat)
                <a href="{{ $catUrl($cat) }}" class="text-xs hover:opacity-70" style="color: var(--t-muted);">{{ $cat->name }}</a>
            @endforeach
        </nav>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search" class="p-2 border cursor-pointer" style="border-color: var(--t-border); color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])
            </button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="px-3.5 py-2 text-xs font-semibold inline-flex items-center gap-1.5" style="background-color: var(--t-text); color: var(--t-bg);">
                <span>Regimen Bag</span>
                <span class="font-mono" data-k71-cart-count>{{ $cartCount ?? 0 }}</span>
            </a>
        </div>
    </div>
</header>