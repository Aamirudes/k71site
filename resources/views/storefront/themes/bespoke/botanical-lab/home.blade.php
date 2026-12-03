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
    $heroEyebrow = trim((string) ($heroCfg['eyebrow'] ?? '')) ?: 'Cold-Pressed Formulas';
    $heroCta = trim((string) ($heroCfg['cta_label'] ?? '')) ?: 'Explore Formulas';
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
    $colTitleLabel = 'Apothecary Index';
    $pdpCtaLabel = 'Add Formulation';
    $themeNum = '32';
@endphp
<div data-bespoke-home="botanical-split-apothecary" data-theme-id="botanical-lab">
    <section class="relative overflow-hidden border-b py-10 sm:py-16" style="border-color: var(--t-border);" data-k71-hero-stage>
        <div data-k71-3d-stage="liquid-shader" class="absolute inset-0 pointer-events-none"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-6 space-y-4">
                <span class="inline-block px-3 py-1 rounded-full text-[10px] uppercase tracking-[0.2em]" style="background-color: var(--t-surface); border: 1px solid var(--t-border); color: var(--t-accent);">{{ $heroEyebrow }}</span>
                <h1 class="k71-heading text-4xl sm:text-6xl leading-tight" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
                <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                <div class="grid grid-cols-3 gap-2 pt-2 text-[10px] font-mono uppercase">
                    <div class="p-2.5 rounded-xl border" style="background-color: var(--t-surface); border-color: var(--t-border); color: var(--t-text);">Cold-Pressed</div>
                    <div class="p-2.5 rounded-xl border" style="background-color: var(--t-surface); border-color: var(--t-border); color: var(--t-text);">Small Batch</div>
                    <div class="p-2.5 rounded-xl border" style="background-color: var(--t-surface); border-color: var(--t-border); color: var(--t-text);">100% Botanical</div>
                </div>
                <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary text-xs">{{ $heroCta }}</a>
            </div>
            <div class="lg:col-span-6 aspect-[4/5] rounded-t-full overflow-hidden border p-2" style="background-color: var(--t-surface); border-color: var(--t-border);" data-k71-parallax-y="-22">
                <img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover rounded-t-full">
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
                    @include('storefront.themes.bespoke.botanical-lab.card', ['product' => $product])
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