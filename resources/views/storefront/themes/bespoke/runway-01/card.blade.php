@php
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $productUrl = $frameBase
        ? ($frameBase . $frameGlue . 'page=product&product=' . urlencode($product->slug))
        : route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $product->slug]) . (!empty($isPreview) ? '?preview=1' : '');
    $fallbackArt = asset('images/theme-editorial/' . ($manifest['layout']['sample_art'] ?? 'fashion-editorial') . '.jpg');
    $images = $product->images ?? collect();
    $primaryImg = $images->first()?->url ?? $fallbackArt;
    $secondaryImg = $images->skip(1)->first()?->url ?? null;
    $variants = $product->variants ?? collect();
    $firstVariant = $variants->first(fn ($v) => (int) ($v->stock ?? 0) > 0) ?? $variants->first();
    $pricePaise = (int) ($product->base_price ?? 0);
    $comparePaise = (int) ($product->compare_at_price ?? 0);
    $hasDiscount = $comparePaise > $pricePaise && $pricePaise > 0;
    $discountPct = $hasDiscount ? (int) round((($comparePaise - $pricePaise) / $comparePaise) * 100) : 0;
    $totalStock = $variants->isNotEmpty() ? (int) $variants->sum('stock') : (int) ($product->total_stock ?? $product->stock_quantity ?? 1);
    $isSoldOut = $totalStock <= 0;
    $catName = $product->category?->name ?? 'Collection';
    $priceLabel = $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on request';
    $compareLabel = $hasDiscount ? '₹' . number_format($comparePaise / 100, 0) : null;
    $isCataloguePreview = !empty($isCataloguePreview);
@endphp<article data-bespoke-card="form-lab-modular-crop" data-k71-card-item data-k71-tilt class="group flex flex-col border-2" style="background-color: var(--t-bg); border-color: var(--t-text);">
    <div class="relative aspect-[4/5] overflow-hidden border-b-2" style="border-color: var(--t-text);" data-k71-cursor-label="INSPECT">
        <a href="{{ $productUrl }}" class="block w-full h-full">
            <img src="{{ $primaryImg }}" alt="{{ $product->title ?? $product->name }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
        </a>
        <span class="absolute top-2.5 left-2.5 px-2 py-0.5 text-[9px] font-mono uppercase font-bold" style="background-color: var(--t-text); color: var(--t-bg);">{{ $catName }}</span>
        @include('storefront.themes.partials._card_media_controls')
    </div>
    <div class="p-3 flex items-baseline justify-between gap-2 font-mono text-xs">
        <h3 class="uppercase font-bold truncate" style="color: var(--t-text);"><a href="{{ $productUrl }}">{{ $product->title ?? $product->name }}</a></h3>
        <span class="shrink-0 font-bold" style="color: var(--t-accent);">{{ $priceLabel }}</span>
    </div>
</article>