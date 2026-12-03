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
    $catName = $product->category?->name ?? 'Season 01';
    $priceLabel = $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on request';
    $compareLabel = $hasDiscount ? '₹' . number_format($comparePaise / 100, 0) : null;
    $isCataloguePreview = !empty($isCataloguePreview);
@endphp
<article data-bespoke-card="frameless-runway-crop" data-k71-card-item  class="group flex flex-col">
    <div class="relative aspect-[4/5] overflow-hidden" style="background-color: var(--t-surface);">
        <a href="{{ $productUrl }}" class="block w-full h-full">
            <img src="{{ $primaryImg }}" alt="{{ ($product->title ?? $product->name) }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
        </a>
        <span class="absolute top-2.5 left-2.5 px-1.5 py-0.5 text-[9px] font-mono uppercase bg-black text-white">LOOK</span>
        @include('storefront.themes.partials._card_media_controls')
    </div>
    <div class="pt-2.5 flex items-baseline justify-between gap-2">
        <h3 class="text-xs sm:text-sm uppercase tracking-[0.08em] font-semibold truncate" style="color: var(--t-text);">
            <a href="{{ $productUrl }}">{{ ($product->title ?? $product->name) }}</a>
        </h3>
        <span class="text-xs sm:text-sm font-mono shrink-0 tabular-nums" style="color: var(--t-muted);">{{ $priceLabel }}</span>
    </div>
</article>