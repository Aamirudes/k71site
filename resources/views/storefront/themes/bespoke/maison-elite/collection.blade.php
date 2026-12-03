@php
    $storeName = $storeName ?? ($vendor->shop_name ?? 'K71 Store');
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $storeHomeUrl = $storeHomeUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=home') : ($vendor->storefront_url . (!empty($isPreview) ? '?preview=1' : '')));
    $storeCollectionUrl = $storeCollectionUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=collection') : route('storefront.collection', ['slug' => $vendor->slug]) . (!empty($isPreview) ? '?preview=1' : ''));
    $catUrl = fn ($cat) => $storeCollectionUrl . (str_contains($storeCollectionUrl, '?') ? '&' : '?') . 'category=' . urlencode($cat->slug);
    $prodUrl = fn ($p) => $frameBase ? ($frameBase . $frameGlue . 'page=product&product=' . urlencode($p->slug)) : route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $p->slug]) . (!empty($isPreview) ? '?preview=1' : '');

    $baseAction = !empty($isCataloguePreview) ? ($previewFrameBaseUrl ?? $storeCollectionUrl) : $storeCollectionUrl;
    $currentSearch = trim((string) request('search', ''));
    $currentCategory = trim((string) ($activeCategorySlug ?? request('category', '')));
    $currentSort = trim((string) request('sort', 'newest'));
    $activeCatObj = ($vendorCategories ?? collect())->firstWhere('slug', $currentCategory);
    $headingText = $activeCatObj?->name ?? ($currentSearch !== '' ? 'Search: "' . $currentSearch . '"' : 'Runway Catalogue');
    $items = $products ?? collect();
    $totalItems = method_exists($items, 'total') ? $items->total() : (is_countable($items) ? count($items) : 0);
    $pImg = fn ($p) => $p?->images?->first()?->url ?? asset('images/theme-editorial/' . ($manifest['layout']['sample_art'] ?? 'fashion-editorial') . '.jpg');
    $pPrice = fn ($p) => $p && ($p->base_price ?? 0) > 0 ? '₹' . number_format($p->base_price / 100, 0) : 'Price on Request';
@endphp

<section data-k71-collection="atelier-noir-lookbook" data-bespoke-collection="atelier-noir-lookbook"
         x-data="{ mobileFilter: false, mobileCols: 1 }"
         class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 py-10 sm:py-16 space-y-8">
    <div class="border-b pb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4" style="border-color: var(--t-border);">
        <div class="space-y-2">
            <p class="text-[10px] font-mono uppercase tracking-[0.26em]" style="color: var(--t-accent);">Atelier Noir · Direction 01</p>
            <h1 class="k71-heading text-4xl sm:text-6xl leading-none" style="color: var(--t-text);">{{ $headingText }}</h1>
        </div>
        <div class="flex items-center gap-4 text-xs font-mono" style="color: var(--t-muted);">
            <span>{{ $totalItems }} PIECES</span>
            <div class="flex sm:hidden items-center gap-1 border p-0.5" style="border-color: var(--t-border);">
                <button type="button" @click="mobileCols = 1" class="px-2 py-0.5 text-[10px] cursor-pointer" :style="mobileCols === 1 ? 'background:var(--t-text);color:var(--t-bg)' : ''">1-Col</button>
                <button type="button" @click="mobileCols = 2" class="px-2 py-0.5 text-[10px] cursor-pointer" :style="mobileCols === 2 ? 'background:var(--t-text);color:var(--t-bg)' : ''">2-Col</button>
            </div>
        </div>
    </div>

    {{-- Minimal Line Category Filter + Inline Search + Collapsible Mobile Controls --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-5 overflow-x-auto k71-no-scrollbar max-w-full pb-1 text-xs uppercase tracking-[0.18em]">
            <a href="{{ $storeCollectionUrl }}" class="shrink-0 pb-1 border-b" style="border-color: {{ $currentCategory === '' ? 'var(--t-text)' : 'transparent' }}; color: {{ $currentCategory === '' ? 'var(--t-text)' : 'var(--t-muted)' }};">All</a>
            @foreach(($vendorCategories ?? collect()) as $cat)
                <a href="{{ $catUrl($cat) }}" class="shrink-0 pb-1 border-b hover:opacity-75" style="border-color: {{ $currentCategory === $cat->slug ? 'var(--t-text)' : 'transparent' }}; color: {{ $currentCategory === $cat->slug ? 'var(--t-text)' : 'var(--t-muted)' }};">{{ $cat->name }}</a>
            @endforeach
        </div>

        <div class="flex items-center gap-3">
            <button type="button" onclick="var f=document.getElementById('k71-noir-mobile-filter');if(f){f.classList.toggle('hidden');}" class="sm:hidden px-3 py-1.5 border text-[11px] uppercase tracking-widest cursor-pointer" style="border-color: var(--t-border); color: var(--t-text);">Refine</button>
            <form action="{{ explode('?', $baseAction)[0] }}" method="GET" class="hidden sm:flex items-center border-b py-1" style="border-color: var(--t-border);">
                @if(!empty($isCataloguePreview))<input type="hidden" name="page" value="collection">@endif
                @if($currentCategory !== '')<input type="hidden" name="category" value="{{ $currentCategory }}">@endif
                <input type="search" name="search" value="{{ $currentSearch }}" placeholder="Search looks..." class="bg-transparent text-xs outline-none w-36" style="color: var(--t-text);">
            </form>
            <select onchange="window.location.href=this.value" aria-label="Sort collection" class="hidden sm:block bg-transparent border-b py-1 text-xs uppercase tracking-wider" style="border-color: var(--t-border); color: var(--t-text);">
                <option value="{{ $storeCollectionUrl }}{{ str_contains($storeCollectionUrl, '?') ? '&' : '?' }}sort=newest{{ $currentCategory ? '&category=' . urlencode($currentCategory) : '' }}" {{ $currentSort === 'newest' ? 'selected' : '' }}>Curated Order</option>
                <option value="{{ $storeCollectionUrl }}{{ str_contains($storeCollectionUrl, '?') ? '&' : '?' }}sort=price_low{{ $currentCategory ? '&category=' . urlencode($currentCategory) : '' }}" {{ $currentSort === 'price_low' ? 'selected' : '' }}>Price ↑</option>
                <option value="{{ $storeCollectionUrl }}{{ str_contains($storeCollectionUrl, '?') ? '&' : '?' }}sort=price_high{{ $currentCategory ? '&category=' . urlencode($currentCategory) : '' }}" {{ $currentSort === 'price_high' ? 'selected' : '' }}>Price ↓</option>
            </select>
        </div>
    </div>

    <div id="k71-noir-mobile-filter" class="hidden sm:hidden p-4 border space-y-3" style="background-color: var(--t-surface); border-color: var(--t-border);">
        <form action="{{ explode('?', $baseAction)[0] }}" method="GET" class="flex gap-2">
            @if(!empty($isCataloguePreview))<input type="hidden" name="page" value="collection">@endif
            @if($currentCategory !== '')<input type="hidden" name="category" value="{{ $currentCategory }}">@endif
            <input type="search" name="search" value="{{ $currentSearch }}" placeholder="Search atelier..." class="flex-1 px-3 py-2 border text-xs" style="border-color: var(--t-border); background-color: var(--t-bg); color: var(--t-text);">
            <button type="submit" class="px-4 py-2 text-xs uppercase" style="background-color: var(--t-text); color: var(--t-bg);">Find</button>
        </form>
        <div class="flex flex-wrap gap-2 text-[11px] uppercase">
            <a href="{{ $storeCollectionUrl }}{{ str_contains($storeCollectionUrl, '?') ? '&' : '?' }}sort=newest{{ $currentCategory ? '&category=' . urlencode($currentCategory) : '' }}" class="px-2.5 py-1 border" style="border-color: var(--t-border);">Curated</a>
            <a href="{{ $storeCollectionUrl }}{{ str_contains($storeCollectionUrl, '?') ? '&' : '?' }}sort=price_low{{ $currentCategory ? '&category=' . urlencode($currentCategory) : '' }}" class="px-2.5 py-1 border" style="border-color: var(--t-border);">Price ↑</a>
            <a href="{{ $storeCollectionUrl }}{{ str_contains($storeCollectionUrl, '?') ? '&' : '?' }}sort=price_high{{ $currentCategory ? '&category=' . urlencode($currentCategory) : '' }}" class="px-2.5 py-1 border" style="border-color: var(--t-border);">Price ↓</a>
        </div>
    </div>

    @if($items->isNotEmpty())
        @php $leadLook = $items->first(); @endphp
        @if($leadLook)
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-10 border-b pb-10 items-center" style="border-color: var(--t-border);">
                <a href="{{ $prodUrl($leadLook) }}" data-k71-cursor-label="CAMPAIGN LOOK" class="lg:col-span-7 block aspect-[16/10] overflow-hidden border" style="border-color: var(--t-border);">
                    <img src="{{ $pImg($leadLook) }}" alt="{{ $leadLook->title ?? $leadLook->name }}" class="w-full h-full object-cover transition-transform duration-1000 hover:scale-104">
                </a>
                <div class="lg:col-span-5 space-y-4">
                    <span class="text-[10px] font-mono uppercase tracking-[0.24em]" style="color: var(--t-accent);">Signature Look 01</span>
                    <h2 class="k71-heading text-3xl sm:text-4xl" style="color: var(--t-text);">{{ $leadLook->title ?? $leadLook->name }}</h2>
                    <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ \Illuminate\Support\Str::limit(strip_tags((string) ($leadLook->description ?? '')), 150) }}</p>
                    <div class="flex items-center justify-between pt-2">
                        <span class="text-lg font-mono" style="color: var(--t-text);">{{ $pPrice($leadLook) }}</span>
                        <a href="{{ $prodUrl($leadLook) }}" data-k71-magnetic class="k71-btn k71-btn-primary text-xs uppercase tracking-[0.18em]">Acquire Piece →</a>
                    </div>
                </div>
            </div>
        @endif

        <div :class="mobileCols === 2 ? 'grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 gap-x-4 sm:gap-x-8 gap-y-8 sm:gap-y-12' : 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-12'" data-k71-stagger-reveal>
            @foreach($items->skip(1) as $product)
                @include('storefront.themes.bespoke.maison-elite.card', ['product' => $product])
            @endforeach
        </div>
    @else
        <div class="p-14 text-center border" style="border-color: var(--t-border); color: var(--t-muted);">No silhouettes match your current filter.</div>
    @endif

    @if(method_exists($items, 'links'))
        <div class="pt-6">{{ $items->withQueryString()->links() }}</div>
    @endif
</section>
