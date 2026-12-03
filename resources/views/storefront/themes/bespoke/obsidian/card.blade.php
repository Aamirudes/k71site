@php
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $productUrl = $frameBase
        ? ($frameBase . $frameGlue . 'page=product&product=' . urlencode($product->slug))
        : route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $product->slug]) . (!empty($isPreview) ? '?preview=1' : '');
    $fallbackArt = asset('images/theme-editorial/' . ($manifest['layout']['sample_art'] ?? 'fashion-editorial') . '.jpg');
    $images = $product->images ?? collect();
    $primaryImg = $images->first()?->url ?? $fallbackArt;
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
    $isCataloguePreview = !empty($isCataloguePreview);
@endphp<article data-bespoke-card="signature-chamfer-slab" data-k71-card-item data-k71-tilt data-k71-sheen class="k71-sheen-surface group relative overflow-hidden border" style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="relative aspect-[4/5] overflow-hidden">
        <a href="{{ $productUrl }}" class="block w-full h-full"><img src="{{ $primaryImg }}" alt="{{ $product->title ?? $product->name }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"></a>
        <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/20 to-transparent pointer-events-none"></div>
        @include('storefront.themes.partials._card_media_controls')
        <div class="absolute inset-x-0 bottom-0 p-3.5 sm:p-4 pointer-events-none">
            <span class="text-[9px] font-mono uppercase tracking-[0.2em] block mb-1" style="color: var(--t-accent);">{{ $catName }}</span>
            <div class="flex items-end justify-between gap-2">
                <h3 class="k71-heading text-sm sm:text-base text-white truncate">{{ $product->title ?? $product->name }}</h3>
                <span class="text-xs font-mono text-white shrink-0">{{ $priceLabel }}</span>
            </div>
        </div>
    </div>
</article>