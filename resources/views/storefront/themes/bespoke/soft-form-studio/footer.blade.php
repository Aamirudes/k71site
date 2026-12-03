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
@endphp<footer data-bespoke-footer="soft-form-baseline" data-theme-id="soft-form-studio" class="border-t py-14 px-4 sm:px-8 text-xs" style="border-color: var(--t-border); background: var(--t-surface-alt);">
    <div class="max-w-6xl mx-auto">
        <div class="grid sm:grid-cols-3 gap-8 pb-10 border-b" style="border-color: var(--t-border);">
            <div>
                <p class="text-xl font-medium" style="font-family: var(--t-font-display);">{{ $storeName }}</p>
                <p class="text-xs mt-3 leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
            </div>
            <div class="space-y-2">
                <span class="block uppercase tracking-[0.2em] text-[10px] font-medium mb-3" style="color: var(--t-muted);">Tactile Catalogue</span>
                <a href="{{ $storeHomeUrl }}" class="block hover:opacity-75">Home Sanctuary</a>
                <a href="{{ $storeCollectionUrl }}" class="block hover:opacity-75">Browse All Forms</a>
                @foreach($cats->take(4) as $c)
                    <a href="{{ $catUrl($c) }}" class="block hover:opacity-75">{{ $c->name }}</a>
                @endforeach
            </div>
            <div class="space-y-2">
                <span class="block uppercase tracking-[0.2em] text-[10px] font-medium mb-3" style="color: var(--t-muted);">Studio Details</span>
                <p>Atelier Location: {{ $vendor->city ?? 'India' }}</p>
                <p>Available Editions: {{ $items->count() }}</p>
                <p>Curated tactile objects &amp; homeware</p>
            </div>
        </div>
        <div class="pt-6 flex flex-wrap justify-between gap-4 text-[11px]" style="color: var(--t-muted);">
            <span>{{ $storeName }} · Soft Form Studio</span>
            <span>{{ $vendor->city ?? 'India' }} · © {{ date('Y') }}</span>
        </div>
    </div>
</footer>
