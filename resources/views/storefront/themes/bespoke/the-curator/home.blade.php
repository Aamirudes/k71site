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
    $heroEyebrow = trim((string) ($heroCfg['eyebrow'] ?? '')) ?: 'Issue Vol. IV';
    $heroCta = trim((string) ($heroCfg['cta_label'] ?? '')) ?: 'Read the Edit';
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
    $colTitleLabel = 'Editorial Index';
    $pdpCtaLabel = 'Select Edition';
    $themeNum = '05';
@endphp
<div data-bespoke-home="broadsheet-frontpage" data-theme-id="the-curator">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 border-b-2" style="border-color: var(--t-text);" data-k71-hero-stage>
        <div class="border-b pb-6 mb-6" style="border-color: var(--t-border);">
            <p class="text-[10px] font-mono uppercase tracking-[0.24em]" style="color: var(--t-accent);">FRONT PAGE DISPATCH // {{ $heroEyebrow }}</p>
            <h1 class="k71-heading text-4xl sm:text-6xl lg:text-7xl leading-[0.95] mt-2" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            <div class="lg:col-span-7 border-b lg:border-b-0 lg:border-r pb-6 lg:pb-0 lg:pr-6" style="border-color: var(--t-border);" data-k71-hero-media>
                <div class="aspect-[16/10] overflow-hidden border mb-3" style="border-color: var(--t-border);">
                    <img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover">
                </div>
                <div class="flex items-center justify-between gap-4">
                    <p class="text-xs sm:text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                    <a href="{{ $storeCollectionUrl }}" class="px-4 py-2 text-xs font-mono uppercase font-bold shrink-0" style="background-color: var(--t-text); color: var(--t-bg);">{{ $heroCta }}</a>
                </div>
            </div>
            <div class="lg:col-span-5 flex flex-col justify-between gap-4">
                <div class="text-xs font-mono uppercase font-bold pb-2 border-b" style="border-color: var(--t-text); color: var(--t-text);">Lead Editions & Dispatches</div>
                <div class="space-y-3 divide-y" style="border-color: var(--t-border);">
                    @foreach($pool->take(4) as $idx => $leadP)
                        <a href="{{ $prodUrl($leadP) }}" class="pt-3 first:pt-0 flex items-center justify-between gap-3 group">
                            <div class="min-w-0">
                                <span class="text-[10px] font-mono" style="color: var(--t-accent);">EDITION 0{{ $idx + 1 }}</span>
                                <h3 class="k71-heading text-base group-hover:underline truncate" style="color: var(--t-text);">{{ ($leadP->title ?? $leadP->name) }}</h3>
                            </div>
                            <span class="text-xs font-mono font-bold shrink-0" style="color: var(--t-text);">{{ $pPrice($leadP) }}</span>
                        </a>
                    @endforeach
                </div>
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
                    @include('storefront.themes.bespoke.the-curator.card', ['product' => $product])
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