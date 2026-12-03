@php
    $storeName = $storeName ?? ($vendor->shop_name ?? 'K71 Store');
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $storeHomeUrl = $storeHomeUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=home') : ($vendor->storefront_url . (!empty($isPreview) ? '?preview=1' : '')));
    $storeCollectionUrl = $storeCollectionUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=collection') : route('storefront.collection', ['slug' => $vendor->slug]) . (!empty($isPreview) ? '?preview=1' : ''));
    $catUrl = fn ($cat) => $storeCollectionUrl . (str_contains($storeCollectionUrl, '?') ? '&' : '?') . 'category=' . urlencode($cat->slug);
    $prodUrl = fn ($p) => $frameBase ? ($frameBase . $frameGlue . 'page=product&product=' . urlencode($p->slug)) : route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $p->slug]) . (!empty($isPreview) ? '?preview=1' : '');

    $heroCfg = $themeConfig['hero'] ?? [];
    $heroHeadline = trim((string) ($heroCfg['headline'] ?? '')) ?: $storeName;
    $heroSub = trim((string) ($heroCfg['subheadline'] ?? '')) ?: \Illuminate\Support\Str::limit(strip_tags((string) ($vendor->description ?? 'Curated direct-to-collector releases and signature editions.')), 170);
    $heroEyebrow = trim((string) ($heroCfg['eyebrow'] ?? '')) ?: 'Haute Couture Maison';
    $heroCta = trim((string) ($heroCfg['cta_label'] ?? '')) ?: 'Explore Collection';
    $heroCtaHref = trim((string) ($heroCfg['cta_url'] ?? '')) ?: $storeCollectionUrl;

    $pool = ($featuredProducts ?? collect())->isNotEmpty()
        ? $featuredProducts
        : (($newArrivals ?? collect())->isNotEmpty() ? $newArrivals : ($products ?? collect()));
    $catalogFeed = collect($products ?? collect())->isNotEmpty() ? $products : $pool;
    $cats = ($vendorCategories ?? collect())->values();

    $fallbackArt = asset('images/theme-editorial/' . ($manifest['layout']['sample_art'] ?? 'fashion-editorial') . '.jpg');
    $heroImg = !empty($heroCfg['image_url']) ? $heroCfg['image_url'] : ($pool->first()?->images?->first()?->url ?? $vendor->banner_url ?? $fallbackArt);
    $pImg = fn ($p, $alt = null) => $p?->images?->first()?->url ?? ($alt ?? $heroImg);
    $pPrice = fn ($p) => $p && ($p->base_price ?? 0) > 0 ? '₹' . number_format($p->base_price / 100, 0) : 'Explore';
    $colTitleLabel = 'Runway Catalogue';
    $pdpCtaLabel = 'Acquire Piece';
    $themeNum = '01';
@endphp
@php
    $baseAction = !empty($isCataloguePreview) ? ($previewFrameBaseUrl ?? $storeCollectionUrl) : $storeCollectionUrl;
    $currentSearch = trim((string) request('search', ''));
    $currentCategory = trim((string) ($activeCategorySlug ?? request('category', '')));
    $currentSort = trim((string) request('sort', 'newest'));
    $activeCatObj = ($vendorCategories ?? collect())->firstWhere('slug', $currentCategory);
    $headingText = $activeCatObj?->name ?? ($currentSearch !== '' ? 'Search: "' . $currentSearch . '"' : $colTitleLabel);
    $totalItems = method_exists($products ?? null, 'total') ? $products->total() : (is_countable($products ?? []) ? count($products) : 0);
    $items = $products ?? collect();
@endphp
<section data-k71-collection="asymmetric-stagger-gallery" data-bespoke-collection="asymmetric-stagger-gallery" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4 border-b pb-5" style="border-color: var(--t-border);">
        <div>
            <p class="text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--t-accent);">{{ $heroEyebrow }}</p>
            <h1 class="k71-heading text-3xl sm:text-5xl mt-1" style="color: var(--t-text);">{{ $headingText }}</h1>
        </div>
        <span class="text-xs font-mono" style="color: var(--t-muted);">{{ $totalItems }} curated works</span>
    </div>
    <div x-data="{ mobileFilterOpen: false }" class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-3 py-4 border-y" style="border-color: var(--t-border);">
        <div class="flex items-center gap-2 overflow-x-auto k71-no-scrollbar max-w-full">
            <a href="{{ $storeCollectionUrl }}" class="px-3 py-1.5 border text-xs font-medium shrink-0" style="background-color: {{ $currentCategory === '' ? 'var(--t-accent)' : 'transparent' }}; color: {{ $currentCategory === '' ? 'var(--t-accent-contrast)' : 'var(--t-text)' }}; border-color: var(--t-border);">All ({{ $totalItems }})</a>
            @foreach(($vendorCategories ?? collect()) as $cat)
                <a href="{{ $catUrl($cat) }}" class="px-3 py-1.5 border text-xs shrink-0 hover:opacity-80" style="background-color: {{ $currentCategory === $cat->slug ? 'var(--t-accent)' : 'transparent' }}; color: {{ $currentCategory === $cat->slug ? 'var(--t-accent-contrast)' : 'var(--t-text)' }}; border-color: var(--t-border);">{{ $cat->name }}</a>
            @endforeach
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" @click="mobileFilterOpen = !mobileFilterOpen" class="sm:hidden px-3 py-1.5 border text-xs font-medium cursor-pointer" style="border-color: var(--t-border); color: var(--t-text);">
                Filter & Sort
            </button>
            <form action="{{ explode('?', $baseAction)[0] }}" method="GET" class="hidden sm:flex items-center border px-2.5 py-1" style="border-color: var(--t-border); background-color: var(--t-surface);">
                @if(!empty($isCataloguePreview))<input type="hidden" name="page" value="collection">@endif
                @if($currentCategory !== '')<input type="hidden" name="category" value="{{ $currentCategory }}">@endif
                <input type="search" name="search" value="{{ $currentSearch }}" placeholder="Filter..." class="bg-transparent text-xs outline-none w-36" style="color: var(--t-text);">
            </form>
            <select onchange="window.location.href=this.value" aria-label="Sort products" class="hidden sm:block px-2.5 py-1.5 border text-xs" style="border-color: var(--t-border); background-color: var(--t-surface); color: var(--t-text);">
                <option value="{{ $storeCollectionUrl }}{{ str_contains($storeCollectionUrl, '?') ? '&' : '?' }}sort=newest{{ $currentCategory ? '&category=' . urlencode($currentCategory) : '' }}" {{ $currentSort === 'newest' ? 'selected' : '' }}>Newest</option>
                <option value="{{ $storeCollectionUrl }}{{ str_contains($storeCollectionUrl, '?') ? '&' : '?' }}sort=price_low{{ $currentCategory ? '&category=' . urlencode($currentCategory) : '' }}" {{ $currentSort === 'price_low' ? 'selected' : '' }}>Price: Low-High</option>
                <option value="{{ $storeCollectionUrl }}{{ str_contains($storeCollectionUrl, '?') ? '&' : '?' }}sort=price_high{{ $currentCategory ? '&category=' . urlencode($currentCategory) : '' }}" {{ $currentSort === 'price_high' ? 'selected' : '' }}>Price: High-Low</option>
            </select>
        </div>
    </div>

    {{-- Clean Mobile Collapsible Filter Sheet --}}
    <div x-show="mobileFilterOpen" x-collapse class="sm:hidden p-4 border space-y-3" style="background-color: var(--t-surface); border-color: var(--t-border);">
        <form action="{{ explode('?', $baseAction)[0] }}" method="GET" class="flex gap-2">
            @if(!empty($isCataloguePreview))<input type="hidden" name="page" value="collection">@endif
            @if($currentCategory !== '')<input type="hidden" name="category" value="{{ $currentCategory }}">@endif
            <input type="search" name="search" value="{{ $currentSearch }}" placeholder="Search collection..." class="flex-1 px-3 py-2 border text-xs" style="border-color: var(--t-border); background-color: var(--t-bg); color: var(--t-text);">
            <button type="submit" class="px-3 py-2 text-xs font-bold" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">Go</button>
        </form>
        <div class="flex flex-wrap gap-2 text-xs">
            <a href="{{ $storeCollectionUrl }}{{ str_contains($storeCollectionUrl, '?') ? '&' : '?' }}sort=newest{{ $currentCategory ? '&category=' . urlencode($currentCategory) : '' }}" class="px-2.5 py-1 border" style="border-color: var(--t-border);">Newest</a>
            <a href="{{ $storeCollectionUrl }}{{ str_contains($storeCollectionUrl, '?') ? '&' : '?' }}sort=price_low{{ $currentCategory ? '&category=' . urlencode($currentCategory) : '' }}" class="px-2.5 py-1 border" style="border-color: var(--t-border);">Low → High</a>
            <a href="{{ $storeCollectionUrl }}{{ str_contains($storeCollectionUrl, '?') ? '&' : '?' }}sort=price_high{{ $currentCategory ? '&category=' . urlencode($currentCategory) : '' }}" class="px-2.5 py-1 border" style="border-color: var(--t-border);">High → Low</a>
        </div>
    </div>
</div>
    @if($items->isNotEmpty())
        @php $leadItem = $items->first(); @endphp
        @if($leadItem)
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 border p-4 sm:p-6" style="background-color: var(--t-surface); border-color: var(--t-border);">
                <div class="lg:col-span-6 aspect-[16/10] overflow-hidden">
                    <a href="{{ $prodUrl($leadItem) }}" class="block w-full h-full">
                        <img src="{{ $pImg($leadItem) }}" alt="{{ ($leadItem->title ?? $leadItem->name) }}" class="w-full h-full object-cover">
                    </a>
                </div>
                <div class="lg:col-span-6 flex flex-col justify-between p-2">
                    <div class="space-y-2">
                        <span class="text-[10px] font-mono uppercase" style="color: var(--t-accent);">LEAD EDITION</span>
                        <h2 class="k71-heading text-2xl sm:text-4xl" style="color: var(--t-text);">{{ ($leadItem->title ?? $leadItem->name) }}</h2>
                        <p class="text-sm" style="color: var(--t-muted);">{{ \Illuminate\Support\Str::limit(strip_tags((string) ($leadItem->description ?? '')), 140) }}</p>
                    </div>
                    <div class="pt-4 flex items-center justify-between">
                        <span class="text-lg font-mono font-bold" style="color: var(--t-text);">{{ $pPrice($leadItem) }}</span>
                        <a href="{{ $prodUrl($leadItem) }}" class="k71-btn k71-btn-primary text-xs">{{ $pdpCtaLabel }} →</a>
                    </div>
                </div>
            </div>
        @endif
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6 pt-2" data-k71-stagger-reveal>
            @foreach($items->skip(1) as $product)
                @include('storefront.themes.bespoke.maison-elite.card', ['product' => $product])
            @endforeach
        </div>
    @else
        <div class="p-10 text-center border" style="border-color: var(--t-border); color: var(--t-muted);">No matching items found.</div>
    @endif
    @if(method_exists($items, 'links'))
    <div class="pt-6">{{ $items->withQueryString()->links() }}</div>
@endif
</section>