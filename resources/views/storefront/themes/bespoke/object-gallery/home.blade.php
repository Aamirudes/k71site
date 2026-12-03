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
@endphp<div data-bespoke-home="object-gallery-museum" data-theme-id="object-gallery" class="divide-y" style="border-color: var(--t-border);">
    <section class="p-6 sm:p-10 lg:p-14 space-y-10" data-k71-hero-stage>
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 border-b pb-8" style="border-color: var(--t-border);">
            <div>
                <span class="text-[10px] font-mono uppercase tracking-[0.28em]" style="color: var(--t-accent);">Curated Exhibition · Design Objects</span>
                <h1 class="k71-heading text-4xl sm:text-6xl mt-2" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
            </div>
            <div class="max-w-sm space-y-3">
                <p class="text-xs sm:text-sm leading-relaxed" style="color: var(--t-muted);">{{ $heroSub }}</p>
                <a href="{{ $storeCollectionUrl }}" class="k71-btn k71-btn-primary text-xs font-mono uppercase">Browse Complete Archive →</a>
            </div>
        </div>

        {{-- Curated Pedestal Triptych (Hover Optical Loupe Inspector Enabled) --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 sm:gap-8 items-start" data-k71-stagger-reveal>
            @foreach($pool->take(3) as $idx => $piece)
                <a href="{{ $prodUrl($piece) }}" class="group block border p-4 sm:p-6 transition hover:shadow-md" style="background-color: var(--t-surface); border-color: var(--t-border);">
                    <div class="flex justify-between text-[10px] font-mono uppercase pb-3" style="color: var(--t-muted);">
                        <span>OBJ. 0{{ $idx + 1 }}</span><span>{{ $piece->category?->name ?? 'Design Study' }}</span>
                    </div>
                    <div data-k71-magnifier class="aspect-square p-5 border overflow-hidden cursor-crosshair" style="background-color: var(--t-bg); border-color: var(--t-border);">
                        <img src="{{ $pImg($piece) }}" alt="{{ $piece->title ?? $piece->name }}" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-104">
                    </div>
                    <div class="pt-4 flex justify-between items-baseline gap-2">
                        <h2 class="k71-heading text-base truncate" style="color: var(--t-text);">{{ $piece->title ?? $piece->name }}</h2>
                        <span class="text-xs font-mono shrink-0" style="color: var(--t-muted);">{{ $pPrice($piece) }}</span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Asymmetric Spatial Feature Plate + Placard Story --}}
    @if($pool->skip(1)->first())
        @php $study = $pool->skip(1)->first(); @endphp
        <section class="p-6 sm:p-10 lg:p-14 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center" style="background-color: var(--t-surface);">
            <div class="lg:col-span-7 aspect-[16/10] border overflow-hidden" data-k71-magnifier style="border-color: var(--t-border);">
                <img src="{{ $pImg($study) }}" alt="{{ $study->title }}" class="w-full h-full object-cover">
            </div>
            <div class="lg:col-span-5 space-y-4">
                <p class="text-[10px] font-mono uppercase tracking-[0.26em]" style="color: var(--t-accent);">Specimen Highlight · Hover to Magnify</p>
                <h2 class="k71-heading text-2xl sm:text-4xl">{{ $study->title }}</h2>
                <p class="text-xs sm:text-sm leading-relaxed" style="color: var(--t-muted);">
                    {{ \Illuminate\Support\Str::limit(strip_tags((string) ($study->description ?? 'Sculptural object selected for enduring material presence.')), 180) }}
                </p>
                <div class="pt-2 flex items-center gap-4">
                    <a href="{{ $prodUrl($study) }}" class="k71-btn k71-btn-outline text-xs font-mono uppercase">Inspect Dossier →</a>
                    <span class="text-sm font-mono font-bold">{{ $pPrice($study) }}</span>
                </div>
            </div>
        </section>
    @endif

    <section class="p-6 sm:p-10 lg:p-14 space-y-6">
        <div class="flex items-end justify-between border-b pb-4" style="border-color: var(--t-border);">
            <h2 class="k71-heading text-2xl sm:text-3xl">Catalogued Editions</h2>
            <a href="{{ $storeCollectionUrl }}" class="text-xs font-mono underline uppercase">View Index ({{ $catalogFeed->count() }}) →</a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-7">
            @foreach($catalogFeed->take(6) as $product)
                @include('storefront.themes.bespoke.object-gallery.card', ['product' => $product])
            @endforeach
        </div>
    </section>
</div>
