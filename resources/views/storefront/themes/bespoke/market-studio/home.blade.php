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
    $heroEyebrow = trim((string) ($heroCfg['eyebrow'] ?? '')) ?: 'Direct Department Store';
    $heroCta = trim((string) ($heroCfg['cta_label'] ?? '')) ?: 'Browse Departments';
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
    $colTitleLabel = 'Complete Directory';
    $pdpCtaLabel = 'Add to Cart';
    $themeNum = '44';
@endphp
<div data-bespoke-home="department-tiles-matrix" data-theme-id="market-studio">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12" data-k71-hero-stage>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="md:col-span-2 md:row-span-2 rounded-2xl border p-6 sm:p-8 flex flex-col justify-between min-h-[360px] relative overflow-hidden" style="background-color: var(--t-surface); border-color: var(--t-border);" data-k71-hero-media>
                <div class="relative z-10 space-y-3 max-w-md">
                    <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-mono uppercase font-bold" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">{{ $heroEyebrow }}</span>
                    <h1 class="k71-heading text-3xl sm:text-4xl leading-tight" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
                    <p class="text-xs sm:text-sm" style="color: var(--t-muted);">{{ $heroSub }}</p>
                </div>
                <div class="relative z-10 pt-6 flex items-center gap-3">
                    <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary text-xs">{{ $heroCta }}</a>
                </div>
            </div>

            <div class="md:col-span-2 rounded-2xl border overflow-hidden aspect-[16/9] md:aspect-auto" style="border-color: var(--t-border);">
                <img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover">
            </div>

            @foreach($cats->take(2) as $cat)
                <a href="{{ $catUrl($cat) }}" class="rounded-2xl border p-5 flex flex-col justify-between hover:opacity-85 transition" style="background-color: var(--t-surface); border-color: var(--t-border);">
                    <span class="text-[10px] font-mono uppercase" style="color: var(--t-accent);">Department</span>
                    <div class="pt-4">
                        <p class="k71-heading text-lg font-bold truncate" style="color: var(--t-text);">{{ $cat->name }}</p>
                        <p class="text-xs" style="color: var(--t-muted);">Browse selection →</p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
    <section id="collection" class="w-full py-10 sm:py-14 px-4 sm:px-6 lg:px-8 border-t" style="border-color: var(--t-border);" data-k71-reveal>
    <div class="max-w-7xl mx-auto space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-[11px] font-mono uppercase tracking-[0.2em]" style="color: var(--t-accent);">{{ $heroEyebrow }}</p>
                <h2 class="k71-heading text-2xl sm:text-4xl mt-1" style="color: var(--t-text);">{{ $colTitleLabel }}</h2>
            </div>
            <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-outline text-xs uppercase tracking-wider">Browse All →</a>
        </div>
        @if($catalogFeed->isNotEmpty())
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6" data-k71-stagger-grid>
                @foreach($catalogFeed->take(8) as $product)
                    @include('storefront.themes.bespoke.market-studio.card', ['product' => $product])
                @endforeach
            </div>
        @else
            <div class="p-10 text-center border" style="background-color: var(--t-surface); border-color: var(--t-border);">
                <p class="text-sm" style="color: var(--t-muted);">New releases are being curated for {{ $storeName }}.</p>
            </div>
        @endif
    </div>
</section>
</div>