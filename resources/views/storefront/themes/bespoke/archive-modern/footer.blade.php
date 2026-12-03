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
@endphp<footer data-bespoke-footer="archive-ledger-footer" data-theme-id="archive-modern" class="border-t py-12 px-6 sm:px-10 text-xs font-mono" style="border-color: var(--t-border); background: var(--t-surface);">
    <div class="grid sm:grid-cols-2 lg:grid-cols-12 gap-8 pb-8 border-b" style="border-color: var(--t-border);">
        <div class="lg:col-span-5">
            <span class="text-[10px] uppercase tracking-[0.24em] block" style="color: var(--t-accent);">ARC-18 · CHRONOLOGY</span>
            <p class="text-xl font-bold mt-2 font-sans">{{ $storeName }}</p>
            <p class="text-[11px] mt-3 leading-relaxed font-sans max-w-sm" style="color: var(--t-muted);">{{ $heroSub }}</p>
        </div>
        <div class="lg:col-span-3 space-y-2">
            <span class="text-[10px] uppercase tracking-[0.22em] block mb-3" style="color: var(--t-muted);">Archive Index</span>
            <a href="{{ $storeHomeUrl }}" class="block hover:underline">Index Overview</a>
            <a href="{{ $storeCollectionUrl }}" class="block hover:underline">All Archived Lots</a>
            @foreach($cats->take(4) as $c)
                <a href="{{ $catUrl($c) }}" class="block hover:underline">{{ $c->name }}</a>
            @endforeach
        </div>
        <div class="lg:col-span-4 space-y-2">
            <span class="text-[10px] uppercase tracking-[0.22em] block mb-3" style="color: var(--t-muted);">Provenance Ledger</span>
            <p>Origin: {{ $vendor->city ?? 'India' }}</p>
            <p>Indexed Records: {{ $items->count() }}</p>
            <p>Chronological archive storefront</p>
        </div>
    </div>
    <div class="pt-6 flex flex-wrap justify-between gap-4 text-[10px] uppercase tracking-[0.2em]" style="color: var(--t-muted);">
        <span>{{ $storeName }} · Archive Modern</span>
        <span>{{ $vendor->city ?? 'India' }} · © {{ date('Y') }}</span>
    </div>
</footer>
