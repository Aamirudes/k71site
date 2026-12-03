@php
    $storeName = $storeName ?? ($vendor->shop_name ?? 'K71 Studio');
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $storeHomeUrl = $storeHomeUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=home') : ($vendor->storefront_url . (!empty($isPreview) ? '?preview=1' : '')));
    $storeCollectionUrl = $storeCollectionUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=collection') : route('storefront.collection', ['slug' => $vendor->slug]) . (!empty($isPreview) ? '?preview=1' : ''));
    $catUrl = fn ($cat) => $storeCollectionUrl . (str_contains($storeCollectionUrl, '?') ? '&' : '?') . 'category=' . urlencode($cat->slug);
    $prodUrl = fn ($p) => $frameBase ? ($frameBase . $frameGlue . 'page=product&product=' . urlencode($p->slug)) : route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $p->slug]) . (!empty($isPreview) ? '?preview=1' : '');
    $heroCfg = $themeConfig['hero'] ?? [];
    $heroHeadline = trim((string) ($heroCfg['headline'] ?? '')) ?: $storeName;
    $heroSub = trim((string) ($heroCfg['subheadline'] ?? '')) ?: \Illuminate\Support\Str::limit(strip_tags((string) ($vendor->description ?? 'Independently engineered commerce through K71 Marketplace.')), 180);
    $cats = ($vendorCategories ?? collect())->values();
    $pool = ($featuredProducts ?? collect())->isNotEmpty() ? $featuredProducts : ($products ?? collect());
    $catalogFeed = collect($products ?? collect())->isNotEmpty() ? $products : $pool;
    $fallbackArt = asset('images/theme-editorial/' . ($manifest['layout']['sample_art'] ?? 'fashion-editorial') . '.jpg');
    $heroImg = !empty($heroCfg['image_url']) ? $heroCfg['image_url'] : ($pool->first()?->images?->first()?->url ?? $vendor->banner_url ?? $fallbackArt);
    $pImg = fn ($p) => $p?->images?->first()?->url ?? $fallbackArt;
    $pPrice = fn ($p) => $p && ($p->base_price ?? 0) > 0 ? '₹' . number_format($p->base_price / 100, 0) : 'Price on Request';
    $items = $products ?? collect();
    $activeCatSlug = $activeCategorySlug ?? request('category');
    $activeCatObj = $cats->firstWhere('slug', $activeCatSlug);
@endphp<section data-k71-collection="form-lab-index" data-bespoke-collection="form-lab-index" class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-6">
    <div class="border-b-2 pb-4" style="border-color: var(--t-text);">
        <h1 class="k71-heading text-4xl sm:text-6xl uppercase">{{ $activeCatObj?->name ?? 'LAB DIRECTORY' }}</h1>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3 py-3 border-b text-xs" style="border-color: var(--t-border);">
        <div class="flex flex-wrap items-center gap-2 font-mono">
            <a href="{{ $storeCollectionUrl }}" class="px-3 py-1 border text-[11px]"
               style="{{ empty($activeCatSlug) ? 'background-color: var(--t-text); color: var(--t-bg); border-color: var(--t-text);' : 'border-color: var(--t-border);' }}">ALL</a>
            @foreach($cats as $cat)
                <a href="{{ $catUrl($cat) }}" class="px-3 py-1 border text-[11px]"
                   style="{{ $activeCatSlug === $cat->slug ? 'background-color: var(--t-text); color: var(--t-bg); border-color: var(--t-text);' : 'border-color: var(--t-border);' }}">{{ strtoupper($cat->name) }}</a>
            @endforeach
        </div>
        <form method="GET" action="{{ $storeCollectionUrl }}" class="flex items-center gap-2">
            @if($activeCatSlug)<input type="hidden" name="category" value="{{ $activeCatSlug }}">@endif
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Filter..." class="px-2.5 py-1 border text-xs bg-transparent w-32 sm:w-44" style="border-color: var(--t-border);">
            <select name="sort" onchange="this.form.submit()" class="px-2.5 py-1 border text-xs bg-transparent" style="border-color: var(--t-border);">
                <option value="newest" {{ request('sort', 'newest') === 'newest' ? 'selected' : '' }}>Latest</option>
                <option value="price_low" {{ request('sort') === 'price_low' ? 'selected' : '' }}>Price Low → High</option>
                <option value="price_high" {{ request('sort') === 'price_high' ? 'selected' : '' }}>Price High → Low</option>
            </select>
        </form>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($items as $product)@include('storefront.themes.bespoke.form-lab.card', ['product' => $product])@endforeach
    </div>
@if(method_exists($items, 'links'))
    <div class="pt-6 border-t" style="border-color: var(--t-border);">{{ $items->links() }}</div>
@endif
</section>
