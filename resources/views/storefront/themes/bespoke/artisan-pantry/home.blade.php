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
    $heroEyebrow = trim((string) ($heroCfg['eyebrow'] ?? '')) ?: 'Small-Batch Harvest';
    $heroCta = trim((string) ($heroCfg['cta_label'] ?? '')) ?: 'Explore Harvest';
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
    $colTitleLabel = 'Pantry Reserves';
    $pdpCtaLabel = 'Reserve Jar';
    $themeNum = '39';
@endphp
<div data-bespoke-home="four-col-curtain-strip" data-theme-id="artisan-pantry">
    <section class="w-full border-b" style="border-color: var(--t-border);" data-k71-hero-stage>
        <div class="grid grid-cols-2 lg:grid-cols-4 border-b" style="border-color: var(--t-border);" data-k71-hero-media>
            @foreach($pool->take(4) as $idx => $sliceItem)
                <a href="{{ $prodUrl($sliceItem) }}" class="group relative aspect-[3/5] overflow-hidden border-r last:border-r-0" style="border-color: var(--t-border);">
                    <img src="{{ $pImg($sliceItem) }}" alt="{{ ($sliceItem->title ?? $sliceItem->name) }}" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-transparent to-transparent"></div>
                    <div class="absolute bottom-3 left-3 right-3 text-white">
                        <span class="text-[9px] font-mono uppercase tracking-[0.2em] block opacity-75">CURTAIN 0{{ $idx + 1 }}</span>
                        <span class="k71-heading text-sm sm:text-base block truncate">{{ ($sliceItem->title ?? $sliceItem->name) }}</span>
                    </div>
                </a>
            @endforeach
            @if($pool->isEmpty())
                <div class="col-span-4 aspect-[16/6] overflow-hidden">
                    <img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover">
                </div>
            @endif
        </div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <p class="text-[10px] uppercase tracking-[0.24em]" style="color: var(--t-accent);">{{ $heroEyebrow }}</p>
                <h1 class="k71-heading text-3xl sm:text-5xl mt-1" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
            </div>
            <div class="max-w-md space-y-3">
                <p class="text-xs sm:text-sm" style="color: var(--t-muted);">{{ $heroSub }}</p>
                <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary text-xs">{{ $heroCta }}</a>
            </div>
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
                    @include('storefront.themes.bespoke.artisan-pantry.card', ['product' => $product])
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