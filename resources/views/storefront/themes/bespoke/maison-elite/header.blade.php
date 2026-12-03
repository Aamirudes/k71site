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
@endphp

<header data-bespoke-header="atelier-noir-couture" data-theme-id="maison-elite"
        class="sticky top-0 z-40 w-full border-b backdrop-blur-md"
        style="background-color: color-mix(in srgb, var(--t-bg) 90%, transparent); border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 h-16 flex items-center justify-between gap-4">
        {{-- Left: Minimal Menu / Index Toggle --}}
        <div class="flex items-center gap-5 flex-1 min-w-0">
            <button type="button" data-k71-open="k71-mobile-drawer" aria-label="Menu" class="lg:hidden p-1.5 -ml-1.5 cursor-pointer" style="color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'menu', 'class' => 'w-5 h-5'])
            </button>
            <button type="button"
                    onclick="var p=document.getElementById('k71-atelier-index-panel');if(p){p.classList.toggle('hidden');}"
                    class="hidden lg:inline-flex items-center gap-2 text-[11px] uppercase tracking-[0.24em] cursor-pointer hover:opacity-60 transition"
                    style="color: var(--t-text);">
                <span>Atelier Index</span>
                <span class="text-[9px]">+</span>
            </button>
            <a href="{{ $storeCollectionUrl }}" class="hidden xl:inline-block text-[11px] uppercase tracking-[0.24em] hover:opacity-60 transition" style="color: var(--t-muted);">
                Runway Archive
            </a>
        </div>

        {{-- Center: Flagship Wordmark --}}
        <a href="{{ $storeHomeUrl }}" class="k71-heading text-xl sm:text-2xl tracking-[0.14em] uppercase text-center truncate max-w-[54vw]" style="color: var(--t-text);">
            {{ $storeName }}
        </a>

        {{-- Right: Search & Acquisition Bag --}}
        <div class="flex items-center justify-end gap-4 sm:gap-6 flex-1">
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search collection" class="text-[11px] uppercase tracking-[0.22em] inline-flex items-center gap-1.5 cursor-pointer hover:opacity-60 transition" style="color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-3.5 h-3.5'])
                <span class="hidden sm:inline">Search</span>
            </button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" data-k71-magnetic class="text-[11px] uppercase tracking-[0.22em] inline-flex items-center gap-2 font-medium" style="color: var(--t-text);">
                <span>Bag</span>
                <span class="w-6 h-6 rounded-full border inline-flex items-center justify-center text-[10px] font-mono" style="border-color: var(--t-text);" data-k71-cart-count>{{ $cartCount ?? 0 }}</span>
            </a>
        </div>
    </div>

    {{-- Expanded Desktop Editorial Atelier Menu Drawer (Collapsed by default with zero CDN FOUC) --}}
    <div id="k71-atelier-index-panel" class="hidden border-t" style="background-color: var(--t-bg); border-color: var(--t-border);">
        <div class="max-w-7xl mx-auto px-10 py-8 grid grid-cols-12 gap-8">
            <div class="col-span-4 space-y-2 border-r pr-8" style="border-color: var(--t-border);">
                <p class="text-[10px] font-mono uppercase tracking-[0.24em]" style="color: var(--t-accent);">Atelier Noir · Direction 01</p>
                <p class="k71-heading text-2xl" style="color: var(--t-text);">{{ $storeName }}</p>
                <p class="text-xs leading-relaxed" style="color: var(--t-muted);">{{ \Illuminate\Support\Str::limit(strip_tags((string) ($vendor->description ?? 'Architectural silhouette studies and bespoke craftsmanship.')), 140) }}</p>
            </div>
            <div class="col-span-5 grid grid-cols-2 gap-3 text-xs">
                <a href="{{ $storeHomeUrl }}" class="py-1 uppercase tracking-[0.18em] hover:underline" style="color: var(--t-text);">00 · Maison Home</a>
                <a href="{{ $storeCollectionUrl }}" class="py-1 uppercase tracking-[0.18em] font-semibold hover:underline" style="color: var(--t-accent);">01 · Complete Catalogue</a>
                @foreach($cats->take(6) as $idx => $cat)
                    <a href="{{ $catUrl($cat) }}" class="py-1 uppercase tracking-[0.16em] hover:opacity-65 truncate" style="color: var(--t-muted);">0{{ $idx + 2 }} · {{ $cat->name }}</a>
                @endforeach
            </div>
            <div class="col-span-3 flex flex-col justify-between text-right text-[11px] font-mono" style="color: var(--t-muted);">
                <span>{{ $vendor->city ?? 'Curated Atelier' }}</span>
                <a href="{{ $storeCollectionUrl }}" class="underline uppercase tracking-[0.18em]" style="color: var(--t-text);">Enter Collection →</a>
            </div>
        </div>
    </div>
</header>
