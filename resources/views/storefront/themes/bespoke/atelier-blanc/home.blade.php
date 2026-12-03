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
    $heroEyebrow = trim((string) ($heroCfg['eyebrow'] ?? '')) ?: 'Exhibition Space';
    $heroCta = trim((string) ($heroCfg['cta_label'] ?? '')) ?: 'View Exhibition';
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
    $colTitleLabel = 'Archive Index';
    $pdpCtaLabel = 'Add to Acquisition';
    $themeNum = '02';
@endphp
<div data-bespoke-home="museum-plinth-wall" data-theme-id="atelier-blanc">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-10" data-k71-hero-stage>
        <div class="border-b pb-8 flex flex-col md:flex-row md:items-end justify-between gap-6" style="border-color: var(--t-border);">
            <div class="space-y-3 max-w-2xl">
                <p class="text-[10px] font-mono uppercase tracking-[0.26em]" style="color: var(--t-accent);">ROOM 2 · {{ $heroEyebrow }}</p>
                <h1 class="k71-heading text-4xl sm:text-6xl leading-[0.95]" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
                <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
            </div>
            <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary text-xs shrink-0">{{ $heroCta }}</a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 sm:gap-8" data-k71-stagger-reveal>
            @foreach($pool->take(3) as $idx => $exhibit)
                <a href="{{ $prodUrl($exhibit) }}" class="group border p-5 flex flex-col justify-between" style="background-color: var(--t-surface); border-color: var(--t-border);">
                    <div class="flex justify-between text-[10px] font-mono pb-3" style="color: var(--t-muted);">
                        <span>PLINTH 0{{ $idx + 1 }}</span>
                        <span>{{ $pPrice($exhibit) }}</span>
                    </div>
                    <div class="aspect-square overflow-hidden border p-4" style="background-color: var(--t-bg); border-color: var(--t-border);" data-k71-wipe>
                        <img src="{{ $pImg($exhibit) }}" alt="{{ ($exhibit->title ?? $exhibit->name) }}" class="w-full h-full object-cover group-hover:scale-104 transition-transform duration-700">
                    </div>
                    <p class="k71-heading text-base pt-4 truncate" style="color: var(--t-text);">{{ ($exhibit->title ?? $exhibit->name) }}</p>
                </a>
            @endforeach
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
                    @include('storefront.themes.bespoke.atelier-blanc.card', ['product' => $product])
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