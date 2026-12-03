@php
    $storeName = $storeName ?? ($vendor->shop_name ?? 'K71 Studio');
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $storeHomeUrl = $storeHomeUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=home') : ($vendor->storefront_url . (!empty($isPreview) ? '?preview=1' : '')));
    $storeCollectionUrl = $storeCollectionUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=collection') : route('storefront.collection', ['slug' => $vendor->slug]) . (!empty($isPreview) ? '?preview=1' : ''));
    $catUrl = fn ($cat) => $storeCollectionUrl . (str_contains($storeCollectionUrl, '?') ? '&' : '?') . 'category=' . urlencode($cat->slug);
    $prodUrl = fn ($p) => $frameBase ? ($frameBase . $frameGlue . 'page=product&product=' . urlencode($p->slug)) : route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $p->slug]) . (!empty($isPreview) ? '?preview=1' : '');
    $heroCfg = $themeConfig['hero'] ?? [];
    $heroHeadline = trim((string) ($heroCfg['headline'] ?? '')) ?: $storeName;
    $heroSub = trim((string) ($heroCfg['subheadline'] ?? '')) ?: \Illuminate\Support\Str::limit(strip_tags((string) ($vendor->description ?? 'Independently engineered commerce through K71 Marketplace.')), 180);
    $cats = ($vendorCategories ?? collect())->values();
    $pool = ($featuredProducts ?? collect())->isNotEmpty() ? $featuredProducts : ($products ?? collect());
    $catalogFeed = collect($products ?? collect())->isNotEmpty() ? $products : $pool;
    $fallbackArt = asset('images/theme-editorial/' . ($manifest['layout']['sample_art'] ?? 'fashion-editorial') . '.jpg');
    $heroImg = !empty($heroCfg['image_url']) ? $heroCfg['image_url'] : ($pool->first()?->images?->first()?->url ?? $vendor->banner_url ?? $fallbackArt);
    $pImg = fn ($p) => $p?->images?->first()?->url ?? $fallbackArt;
    $pPrice = fn ($p) => $p && ($p->base_price ?? 0) > 0 ? '₹' . number_format($p->base_price / 100, 0) : 'Price on Request';
    $items = $products ?? collect();
    $activeCatSlug = $activeCategorySlug ?? request('category');
    $activeCatObj = $cats->firstWhere('slug', $activeCatSlug);
@endphp<div data-bespoke-home="studio-commerce-bento" data-theme-id="studio-commerce">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-10" data-k71-hero-stage>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            <div class="lg:col-span-5 rounded-xl border p-6 sm:p-8 flex flex-col justify-between" style="background-color: var(--t-surface); border-color: var(--t-border);">
                <div class="space-y-3">
                    <span class="text-[10px] font-mono uppercase tracking-[0.2em]" style="color: var(--t-accent);">Direction 06 · Studio Commerce</span>
                    <h1 class="k71-heading text-3xl sm:text-5xl leading-tight">{{ $heroHeadline }}</h1>
                    <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                </div>
                <div class="pt-6 flex flex-wrap gap-2">
                    <a href="{{ $storeCollectionUrl }}" data-k71-magnet class="k71-btn k71-btn-primary text-xs">Shop Releases →</a>
                    @foreach($cats->take(3) as $cat)<a href="{{ $catUrl($cat) }}" class="px-3 py-2 border rounded text-xs" style="border-color: var(--t-border);">{{ $cat->name }}</a>@endforeach
                </div>
            </div>
            <div class="lg:col-span-7 grid grid-cols-2 gap-4">
                @foreach($pool->take(2) as $spot)
                    <a href="{{ $prodUrl($spot) }}" class="group relative rounded-xl overflow-hidden border aspect-[4/5]" style="border-color: var(--t-border);">
                        <img src="{{ $pImg($spot) }}" alt="{{ $spot->title }}" class="w-full h-full object-cover group-hover:scale-104 transition-transform duration-700">
                        <div class="absolute inset-x-0 bottom-0 p-3.5" style="background: linear-gradient(to top, rgba(0,0,0,0.92), rgba(0,0,0,0.52), transparent);">
                            <p class="k71-heading text-sm truncate" style="color: #ffffff;">{{ $spot->title }}</p>
                            <p class="text-xs font-mono" style="color: rgba(255,255,255,0.88);">{{ $pPrice($spot) }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-5" data-k71-stagger-reveal>
            @foreach($catalogFeed->take(6) as $product)@include('storefront.themes.bespoke.studio-commerce.card', ['product' => $product])@endforeach
        </div>
    </section>

{{-- editorial-band-added --}}
<section class="border-t py-10 px-4 sm:px-6" style="border-color:var(--t-border);background-color:var(--t-surface);"><div class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-3 gap-6 text-xs"><div><p class="font-mono uppercase tracking-widest mb-1" style="color:var(--t-accent);">01 / Direct Atelier</p><p style="color:var(--t-muted);">Published and fulfilled directly by {{ $storeName }} via K71 Marketplace.</p></div><div><p class="font-mono uppercase tracking-widest mb-1" style="color:var(--t-accent);">02 / Curated Series</p><p style="color:var(--t-muted);">{{ $catalogFeed->count() }} pieces active across {{ max(1, $cats->count()) }} departments.</p></div><div><p class="font-mono uppercase tracking-widest mb-1" style="color:var(--t-accent);">03 / Location</p><p style="color:var(--t-muted);">{{ $vendor->city ?? 'India Studio' }}</p></div></div></section>
</div>
