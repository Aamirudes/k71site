@php
    $storeName = $storeName ?? ($vendor->shop_name ?? 'K71 Store');
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $storeHomeUrl = $storeHomeUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=home') : ($vendor->storefront_url . (!empty($isPreview) ? '?preview=1' : '')));
    $storeCollectionUrl = $storeCollectionUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=collection') : route('storefront.collection', ['slug' => $vendor->slug]) . (!empty($isPreview) ? '?preview=1' : ''));
    $catUrl = fn ($cat) => $storeCollectionUrl . (str_contains($storeCollectionUrl, '?') ? '&' : '?') . 'category=' . urlencode($cat->slug);
    $prodUrl = fn ($p) => $frameBase ? ($frameBase . $frameGlue . 'page=product&product=' . urlencode($p->slug)) : route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $p->slug]) . (!empty($isPreview) ? '?preview=1' : '');
    $cats = ($vendorCategories ?? collect())->values();
    $pool = ($featuredProducts ?? collect())->isNotEmpty() ? $featuredProducts : ($products ?? collect());
    $catalogFeed = collect($products ?? collect())->isNotEmpty() ? $products : $pool;
    $heroCfg = $themeConfig['hero'] ?? [];
    $fallbackArt = asset('images/theme-editorial/' . ($manifest['layout']['sample_art'] ?? 'fashion-editorial') . '.jpg');
    $heroImg = !empty($heroCfg['image_url']) ? $heroCfg['image_url'] : ($pool->first()?->images?->first()?->url ?? $vendor->banner_url ?? $fallbackArt);
    $pImg = fn ($p) => $p?->images?->first()?->url ?? $heroImg;
    $pPrice = fn ($p) => $p && ($p->base_price ?? 0) > 0 ? '₹' . number_format($p->base_price / 100, 0) : 'Price on Request';
    $heroHeadline = trim((string) ($heroCfg['headline'] ?? '')) ?: $storeName;
    $heroSub = trim((string) ($heroCfg['subheadline'] ?? '')) ?: \Illuminate\Support\Str::limit(strip_tags((string) ($vendor->description ?? 'Curated storefront collection.')), 170);
@endphp<div data-bespoke-home="studio-commerce-brand-mosaic" data-theme-id="studio-label">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-10" data-k71-hero-stage>
        {{-- Asymmetric Brand Opening + Mosaic Spotlight --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            <div class="lg:col-span-5 rounded-xl border p-6 sm:p-8 flex flex-col justify-between" style="background-color: var(--t-surface); border-color: var(--t-border);">
                <div class="space-y-3">
                    <span class="text-[10px] font-mono uppercase tracking-[0.2em]" style="color: var(--t-accent);">Direction 06 · Studio Commerce</span>
                    <h1 class="k71-heading text-3xl sm:text-5xl leading-tight" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
                    <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                </div>
                <div class="pt-6 flex flex-wrap gap-2">
                    <a href="{{ $storeCollectionUrl }}" data-k71-magnetic class="k71-btn k71-btn-primary text-xs">Shop Releases →</a>
                    @foreach($cats->take(3) as $cat)
                        <a href="{{ $catUrl($cat) }}" class="px-3 py-2 border rounded text-xs" style="border-color: var(--t-border); color: var(--t-text);">{{ $cat->name }}</a>
                    @endforeach
                </div>
            </div>
            <div class="lg:col-span-7 grid grid-cols-2 gap-4">
                @foreach($pool->take(2) as $spot)
                    <a href="{{ $prodUrl($spot) }}" class="group relative rounded-xl overflow-hidden border aspect-[4/5]" style="border-color: var(--t-border);">
                        <img src="{{ $pImg($spot) }}" alt="{{ $spot->title ?? $spot->name }}" class="w-full h-full object-cover group-hover:scale-104 transition-transform duration-700">
                        <div class="absolute inset-x-0 bottom-0 p-3.5 bg-gradient-to-t from-black/90 via-black/55 to-transparent text-white">
                            <p class="k71-heading text-sm truncate">{{ $spot->title ?? $spot->name }}</p>
                            <p class="text-xs font-mono opacity-85">{{ $pPrice($spot) }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-3 gap-5" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(6) as $product)
                @include('storefront.themes.bespoke.studio-label.card', ['product' => $product])
            @endforeach
        </div>
    </section>
</div>