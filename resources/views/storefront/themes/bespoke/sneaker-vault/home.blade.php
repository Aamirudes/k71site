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
    $heroEyebrow = trim((string) ($heroCfg['eyebrow'] ?? '')) ?: 'VAULT // VERIFIED';
    $heroCta = trim((string) ($heroCfg['cta_label'] ?? '')) ?: 'OPEN VAULT';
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
    $colTitleLabel = 'DEADSTOCK ARCHIVE';
    $pdpCtaLabel = 'LOCK IN PAIR';
    $themeNum = '13';
@endphp
<div data-bespoke-home="vault-locker-showcase" data-theme-id="sneaker-vault">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6" data-k71-hero-stage>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 border-2" style="border-color: var(--t-text); background-color: var(--t-surface);">
            <div class="lg:col-span-5 p-6 sm:p-8 flex flex-col justify-between border-b-2 lg:border-b-0 lg:border-r-2 relative overflow-hidden" style="border-color: var(--t-text);">
                <div data-k71-3d-stage="obsidian-gem" class="absolute inset-0 opacity-25 pointer-events-none"></div>
                <div class="relative z-10 space-y-3">
                    <span class="px-2 py-1 text-[10px] font-mono font-bold uppercase" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">{{ $heroEyebrow }}</span>
                    <h1 class="k71-heading text-4xl sm:text-5xl uppercase font-extrabold leading-none" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
                    <p class="text-xs sm:text-sm" style="color: var(--t-muted);">{{ $heroSub }}</p>
                </div>
                <a href="{{ $storeCollectionUrl }}" class="relative z-10 mt-6 block w-full py-3 text-center text-xs font-mono font-bold uppercase" style="background-color: var(--t-text); color: var(--t-bg);">{{ $heroCta }} →</a>
            </div>
            <div class="lg:col-span-7 grid grid-cols-2">
                @foreach($pool->take(2) as $idx => $vaultP)
                    <a href="{{ $prodUrl($vaultP) }}" class="group p-4 border-r last:border-r-0 flex flex-col justify-between" style="border-color: var(--t-text);">
                        <span class="text-[10px] font-mono font-bold" style="color: var(--t-accent);">LOCKER 0{{ $idx + 1 }}</span>
                        <div class="aspect-square overflow-hidden my-3 border" style="border-color: var(--t-border);">
                            <img src="{{ $pImg($vaultP) }}" alt="{{ ($vaultP->title ?? $vaultP->name) }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        </div>
                        <div class="flex items-center justify-between text-xs font-mono font-bold" style="color: var(--t-text);">
                            <span class="truncate">{{ ($vaultP->title ?? $vaultP->name) }}</span>
                            <span>{{ $pPrice($vaultP) }}</span>
                        </div>
                    </a>
                @endforeach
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
                    @include('storefront.themes.bespoke.sneaker-vault.card', ['product' => $product])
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