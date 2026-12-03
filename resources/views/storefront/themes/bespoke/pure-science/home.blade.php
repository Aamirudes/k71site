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
    $heroEyebrow = trim((string) ($heroCfg['eyebrow'] ?? '')) ?: 'Dermatological Lab';
    $heroCta = trim((string) ($heroCfg['cta_label'] ?? '')) ?: 'View Actives';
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
    $colTitleLabel = 'Active Formulas';
    $pdpCtaLabel = 'Select Formula';
    $themeNum = '34';
@endphp
<div data-bespoke-home="clinical-metrics-matrix" data-theme-id="pure-science">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-8" data-k71-hero-stage>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 border p-6 sm:p-10" style="background-color: var(--t-surface); border-color: var(--t-border);">
            <div class="lg:col-span-7 space-y-4">
                <span class="text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--t-accent);">CLINICAL DOSSIER // {{ $heroEyebrow }}</span>
                <h1 class="k71-heading text-3xl sm:text-5xl leading-tight" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
                <p class="text-sm" style="color: var(--t-muted);">{{ $heroSub }}</p>
                <div class="grid grid-cols-3 gap-3 pt-2">
                    <div class="p-3 border" style="background-color: var(--t-bg); border-color: var(--t-border);">
                        <p class="text-lg sm:text-2xl font-mono font-bold" style="color: var(--t-accent);">98%</p>
                        <p class="text-[10px] uppercase" style="color: var(--t-muted);">Barrier Purity</p>
                    </div>
                    <div class="p-3 border" style="background-color: var(--t-bg); border-color: var(--t-border);">
                        <p class="text-lg sm:text-2xl font-mono font-bold" style="color: var(--t-text);">pH 5.2</p>
                        <p class="text-[10px] uppercase" style="color: var(--t-muted);">Lab Balanced</p>
                    </div>
                    <div class="p-3 border" style="background-color: var(--t-bg); border-color: var(--t-border);">
                        <p class="text-lg sm:text-2xl font-mono font-bold" style="color: var(--t-text);">0%</p>
                        <p class="text-[10px] uppercase" style="color: var(--t-muted);">Synthetic Dye</p>
                    </div>
                </div>
                <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary text-xs">{{ $heroCta }}</a>
            </div>
            <div class="lg:col-span-5 aspect-square overflow-hidden border" style="border-color: var(--t-border);">
                <img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover">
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
                    @include('storefront.themes.bespoke.pure-science.card', ['product' => $product])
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