@php
    $storeName = $storeName ?? ($vendor->shop_name ?? 'Noir Atelier');
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $storeHomeUrl = $storeHomeUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=home') : ($vendor->storefront_url . (!empty($isPreview) ? '?preview=1' : '')));
    $storeCollectionUrl = $storeCollectionUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=collection') : route('storefront.collection', ['slug' => $vendor->slug]) . (!empty($isPreview) ? '?preview=1' : ''));
    $catUrl = fn ($cat) => $storeCollectionUrl . (str_contains($storeCollectionUrl, '?') ? '&' : '?') . 'category=' . urlencode($cat->slug);
    $cats = ($vendorCategories ?? collect())->values();
@endphp

<header data-bespoke-header="noir-atelier-couture-bar" data-theme-id="noir-atelier"
        class="sticky top-0 z-40 w-full border-b backdrop-blur-md transition-colors"
        style="background-color: color-mix(in srgb, var(--t-bg) 90%, transparent); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 h-16 sm:h-20 flex items-center justify-between gap-4">
        <div class="flex items-center gap-5">
            <details class="relative group hidden lg:block">
                <summary class="list-none cursor-pointer text-[11px] font-mono uppercase tracking-[0.22em] hover:opacity-70 select-none" style="color: var(--t-text);">
                    Atelier Index +
                </summary>
                <div class="absolute left-0 top-full mt-3 w-72 p-4 border shadow-2xl z-50 space-y-2.5"
                     style="background-color: var(--t-surface); border-color: var(--t-border);">
                    <p class="text-[9px] font-mono uppercase tracking-[0.25em] pb-2 border-b" style="border-color: var(--t-border); color: var(--t-muted);">Collections</p>
                    <a href="{{ $storeCollectionUrl }}" class="block text-xs uppercase tracking-[0.18em] py-1 hover:underline" style="color: var(--t-accent);">All Silhouettes</a>
                    @foreach($cats->take(6) as $cat)
                        <a href="{{ $catUrl($cat) }}" class="flex items-center justify-between text-xs py-1 hover:opacity-70" style="color: var(--t-text);">
                            <span>{{ $cat->name }}</span>
                            <span class="text-[10px] font-mono" style="color: var(--t-muted);">{{ $cat->products_count ?? '' }}</span>
                        </a>
                    @endforeach
                </div>
            </details>
            <a href="{{ $storeCollectionUrl }}" class="hidden xl:inline-block text-[11px] font-mono uppercase tracking-[0.2em] hover:opacity-70" style="color: var(--t-muted);">Runway Edit</a>
        </div>

        <a href="{{ $storeHomeUrl }}" class="k71-heading text-xl sm:text-3xl tracking-[0.18em] uppercase text-center truncate" style="color: var(--t-text);">
            {{ $storeName }}
        </a>

        <div class="flex items-center gap-3 sm:gap-5">
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search catalogue"
                    class="inline-flex items-center gap-1.5 text-[11px] font-mono uppercase tracking-[0.2em] cursor-pointer hover:opacity-70" style="color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])
                <span class="hidden sm:inline">Search</span>
            </button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer"
               class="inline-flex items-center gap-2 text-[11px] font-mono uppercase tracking-[0.2em]" style="color: var(--t-text);">
                <span class="hidden sm:inline">Bag</span>
                <span class="w-7 h-7 rounded-full border inline-flex items-center justify-center text-[10px]" style="border-color: var(--t-text);" data-k71-cart-count>{{ $cartCount ?? 0 }}</span>
            </a>
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Open menu" class="lg:hidden p-1.5 cursor-pointer" style="color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-5 h-5'])
            </button>
        </div>
    </div>
</header>

{{-- Mobile Horizontal Editorial Category Ribbon (Unobtrusive, Zero Blocking Overlays) --}}
<div class="lg:hidden border-b px-4 py-2 flex items-center gap-4 overflow-x-auto k71-no-scrollbar text-[10px] font-mono uppercase tracking-[0.2em]"
     style="background-color: var(--t-surface); border-color: var(--t-border); color: var(--t-text);">
    <a href="{{ $storeHomeUrl }}" class="shrink-0 whitespace-nowrap" style="color: var(--t-accent);">Maison</a>
    <a href="{{ $storeCollectionUrl }}" class="shrink-0 whitespace-nowrap">Complete Archive</a>
    @foreach($cats->take(4) as $cat)
        <a href="{{ $catUrl($cat) }}" class="shrink-0 whitespace-nowrap opacity-75">{{ $cat->name }}</a>
    @endforeach
</div>
