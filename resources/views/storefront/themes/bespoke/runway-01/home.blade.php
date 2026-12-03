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
@endphp<div data-bespoke-home="form-lab-experimental-studio" data-theme-id="runway-01">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 pt-8 pb-12 space-y-8" data-k71-hero-stage>
        <div class="border-b-2 pb-6" style="border-color: var(--t-text);">
            <div class="flex justify-between text-[10px] font-mono uppercase mb-3" style="color: var(--t-muted);">
                <span>FORM LAB · EXPERIMENTAL STUDIO 03</span>
                <span>INTERACTIVE ARCHIVE</span>
            </div>
            <h1 class="k71-heading text-5xl sm:text-7xl lg:text-8xl uppercase tracking-tighter leading-[0.88]" style="color: var(--t-text);">{{ $heroHeadline }}</h1>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-4 space-y-5 p-5 border-2" style="border-color: var(--t-text); background-color: var(--t-surface);">
                <span class="text-[10px] font-mono uppercase tracking-[0.2em]" style="color: var(--t-accent);">Studio Statement</span>
                <p class="text-sm leading-relaxed" style="color: var(--t-text);">{{ $heroSub }}</p>
                <a href="{{ $storeCollectionUrl }}" data-k71-magnetic class="k71-btn k71-btn-primary w-full text-center text-xs font-mono uppercase">Enter Lab Index →</a>
            </div>
            <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach($pool->take(2) as $idx => $fItem)
                    <a href="{{ $prodUrl($fItem) }}" data-k71-cursor-label="FORM 0{{ $idx + 1 }}" class="group block border-2 overflow-hidden {{ $idx === 1 ? 'sm:mt-10' : '' }}" style="border-color: var(--t-text);">
                        <div class="aspect-[4/5] overflow-hidden"><img src="{{ $pImg($fItem) }}" alt="{{ $fItem->title ?? $fItem->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"></div>
                        <div class="p-3 border-t-2 flex justify-between text-xs font-mono" style="border-color: var(--t-text);">
                            <span class="truncate font-bold uppercase">{{ $fItem->title ?? $fItem->name }}</span>
                            <span>{{ $pPrice($fItem) }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <div data-k71-kinetic-marquee class="w-full py-2.5 border-y-2 overflow-hidden whitespace-nowrap" style="border-color: var(--t-text); background-color: var(--t-surface);">
        <div data-k71-marquee-inner class="inline-flex gap-10 text-xs font-mono uppercase font-bold tracking-[0.24em]" style="color: var(--t-text);">
            <span>{{ strtoupper($storeName) }} // FORM LAB SYSTEM // MODULAR ARCHIVE //</span>
            <span>{{ strtoupper($storeName) }} // FORM LAB SYSTEM // MODULAR ARCHIVE //</span>
        </div>
    </div>

    <section data-k71-hscroll class="py-12 overflow-hidden border-b-2" style="border-color: var(--t-text);">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 mb-6 flex justify-between items-end">
            <h2 class="k71-heading text-2xl sm:text-4xl uppercase">Lateral Study</h2>
            <a href="{{ $storeCollectionUrl }}" class="text-xs font-mono underline uppercase">All Works →</a>
        </div>
        <div data-k71-hscroll-track class="flex gap-5 px-4 sm:px-6 overflow-x-auto md:overflow-visible snap-x snap-mandatory k71-no-scrollbar">
            @foreach($catalogFeed->take(6) as $product)
                <div class="w-[75vw] sm:w-[44vw] md:w-[320px] shrink-0 snap-start">@include('storefront.themes.bespoke.runway-01.card', ['product' => $product])</div>
            @endforeach
        </div>
    </section>
</div>