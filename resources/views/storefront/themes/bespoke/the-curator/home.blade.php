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
@endphp<div data-bespoke-home="edition-house-broadsheet-frontpage" data-theme-id="the-curator">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-8 border-b-2 space-y-6" style="border-color: var(--t-text);" data-k71-hero-stage>
        <div class="border-b pb-6" style="border-color: var(--t-border);">
            <span class="text-[10px] font-mono uppercase tracking-[0.24em]" style="color: var(--t-accent);">Issue Vol. IV · Lead Editorial</span>
            <h1 class="k71-heading text-4xl sm:text-6xl lg:text-7xl leading-[0.94] mt-2">{{ $heroHeadline }}</h1>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <div class="lg:col-span-7 border-b lg:border-b-0 lg:border-r pb-6 lg:pb-0 lg:pr-8 space-y-4" style="border-color: var(--t-border);">
                <div class="aspect-[16/10] overflow-hidden border" style="border-color: var(--t-border);"><img src="{{ $heroImg }}" alt="{{ $heroHeadline }}" class="w-full h-full object-cover"></div>
                <blockquote class="italic font-serif text-lg sm:text-xl leading-snug border-l-2 pl-4" style="border-color: var(--t-accent); color: var(--t-text);">"{{ $heroSub }}"</blockquote>
            </div>
            <div class="lg:col-span-5 flex flex-col justify-between">
                <div>
                    <div class="text-xs font-mono uppercase font-bold pb-2 border-b" style="border-color: var(--t-text);">Dispatches & Releases</div>
                    <div class="divide-y" style="border-color: var(--t-border);">
                        @foreach($pool->take(4) as $idx => $ep)
                            <a href="{{ $prodUrl($ep) }}" class="py-3 flex justify-between items-center gap-3 group">
                                <div class="min-w-0"><span class="text-[10px] font-mono" style="color: var(--t-accent);">ARTICLE 0{{ $idx + 1 }}</span><p class="k71-heading text-base group-hover:underline truncate">{{ $ep->title ?? $ep->name }}</p></div>
                                <span class="text-xs font-mono font-bold shrink-0">{{ $pPrice($ep) }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
                <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary w-full text-center text-xs font-mono uppercase mt-6">Read Complete Issue →</a>
            </div>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-6">
        <h2 class="k71-heading text-2xl sm:text-3xl">Archive Clippings</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(6) as $product)@include('storefront.themes.bespoke.the-curator.card', ['product' => $product])@endforeach
        </div>
    </section>
</div>