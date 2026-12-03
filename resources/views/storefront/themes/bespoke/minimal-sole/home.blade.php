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
    $heroEyebrow = trim((string) ($heroCfg['eyebrow'] ?? '')) ?: 'Pure Footwear';
    $heroCta = trim((string) ($heroCfg['cta_label'] ?? '')) ?: 'See Collection';
    $heroCtaHref = trim((string) ($heroCfg['cta_url'] ?? '')) ?: $storeCollectionUrl;

    $pool = ($featuredProducts ?? collect())->isNotEmpty()
        ? $featuredProducts
        : (($newArrivals ?? collect())->isNotEmpty() ? $newArrivals : ($products ?? collect()));
    $catalogFeed = collect($products ?? collect())->isNotEmpty() ? $products : $pool;
    $newFeed = ($newArrivals ?? collect())->isNotEmpty() ? $newArrivals : $pool;
    $cats = ($vendorCategories ?? collect())->values();

    $fallbackArt = asset('images/theme-editorial/' . ($manifest['layout']['sample_art'] ?? 'fashion-editorial') . '.jpg');
    $heroImg = !empty($heroCfg['image_url']) ? $heroCfg['image_url'] : ($pool->first()?->images?->first()?->url ?? $vendor->banner_url ?? $fallbackArt);
    $pImg = fn ($p, $alt = null) => $p?->images?->first()?->url ?? ($alt ?? $heroImg);
    $pPrice = fn ($p) => $p && ($p->base_price ?? 0) > 0 ? '₹' . number_format($p->base_price / 100, 0) : 'Explore';
    $colTitleLabel = 'Footwear Directory';
    $pdpCtaLabel = 'Add Pair';
    $themeNum = '17';
@endphp
<div data-bespoke-home="airy-zero-hero-pedestal" data-theme-id="minimal-sole">
    <section class="w-full py-8 sm:py-12 px-4 sm:px-6 lg:px-8 border-b" style="border-color: var(--t-border);" data-k71-hero-stage>
        <div class="max-w-7xl mx-auto flex flex-col md:flex-row md:items-end justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
                <p class="text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--t-accent);">{{ $heroEyebrow }}</p>
                <h1 class="k71-heading text-3xl sm:text-5xl leading-tight" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
                <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary text-xs">{{ $heroCta }}</a>
                @foreach($cats->take(5) as $cat)
                    <a href="{{ $catUrl($cat) }}" class="px-3.5 py-2 border text-xs font-medium hover:opacity-75" style="border-color: var(--t-border); color: var(--t-text);">{{ $cat->name }}</a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="w-full py-10 sm:py-14 px-4 sm:px-6 lg:px-8" data-k71-reveal>
        <div class="max-w-7xl mx-auto">
            @if($catalogFeed->isNotEmpty())
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-10" data-k71-stagger-grid>
                    @foreach($catalogFeed->take(12) as $product)
                        @include('storefront.themes.bespoke.minimal-sole.card', ['product' => $product])
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</div>