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
    $heroEyebrow = trim((string) ($heroCfg['eyebrow'] ?? '')) ?: 'OLED FOUNDRY';
    $heroCta = trim((string) ($heroCfg['cta_label'] ?? '')) ?: 'Explore Builds';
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
    $colTitleLabel = 'Hardware Index';
    $pdpCtaLabel = 'Order Build';
    $themeNum = '26';
@endphp
<div data-bespoke-home="oled-ledger-showcase" data-theme-id="pixel-foundry">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8" data-k71-hero-stage>
        <div class="grid grid-cols-1 lg:grid-cols-12 border" style="border-color: var(--t-border); background-color: var(--t-surface);">
            <div class="lg:col-span-5 p-6 sm:p-8 flex flex-col justify-between border-b lg:border-b-0 lg:border-r" style="border-color: var(--t-border);">
                <div class="space-y-3">
                    <div class="flex items-center justify-between text-[10px] font-mono uppercase" style="color: var(--t-accent);">
                        <span>{{ $heroEyebrow }}</span>
                        <span>SPEC.26</span>
                    </div>
                    <h1 class="k71-heading text-3xl sm:text-5xl leading-none" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
                    <p class="text-xs sm:text-sm leading-relaxed pt-2" style="color: var(--t-muted);">{{ $heroSub }}</p>
                </div>
                <div class="pt-6 mt-6 border-t space-y-3" style="border-color: var(--t-border);">
                    <div class="grid grid-cols-3 gap-2 text-[10px] font-mono">
                        <div class="p-2 border" style="border-color: var(--t-border);">
                            <span class="block opacity-60">CATALOG</span>
                            <strong style="color: var(--t-text);">{{ $catalogFeed->count() }} UNITS</strong>
                        </div>
                        <div class="p-2 border" style="border-color: var(--t-border);">
                            <span class="block opacity-60">CATS</span>
                            <strong style="color: var(--t-text);">{{ $cats->count() }} DEPTS</strong>
                        </div>
                        <div class="p-2 border" style="border-color: var(--t-border);">
                            <span class="block opacity-60">STATUS</span>
                            <strong style="color: var(--t-accent);">ONLINE</strong>
                        </div>
                    </div>
                    <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary w-full text-center text-xs font-mono uppercase">{{ $heroCta }}</a>
                </div>
            </div>
            <div class="lg:col-span-7 relative aspect-[16/10] lg:aspect-auto min-h-[340px] overflow-hidden" data-k71-hero-media>
                <img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover">
                <div data-k71-3d-stage="circuit-lattice" class="absolute inset-0 opacity-65 pointer-events-none"></div>
            </div>
        </div>
    </section>
    <section id="collection" class="w-full py-10 sm:py-14 px-4 sm:px-6 lg:px-8 border-t" style="border-color: var(--t-border);">
    <div class="max-w-7xl mx-auto space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-[11px] font-mono uppercase tracking-[0.2em]" style="color: var(--t-accent);">{{ $heroEyebrow }}</p>
                <h2 class="k71-heading text-2xl sm:text-4xl mt-1" style="color: var(--t-text);">{{ $colTitleLabel }}</h2>
            </div>
            <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-outline text-xs uppercase tracking-wider">Browse All →</a>
        </div>
        @if($catalogFeed->isNotEmpty())
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6" data-k71-stagger-reveal>
                @foreach($catalogFeed->take(8) as $product)
                    @include('storefront.themes.bespoke.pixel-foundry.card', ['product' => $product])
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