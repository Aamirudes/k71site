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
    $catName = $product->category?->name ?? 'Small-Batch Harvest';
    $priceLabel = $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on request';
    $compareLabel = $hasDiscount ? '₹' . number_format($comparePaise / 100, 0) : null;
    $isCataloguePreview = !empty($isCataloguePreview);
@endphp
<article data-bespoke-card="gourmet-weight-ticket" data-k71-card-item  class="group flex flex-col border overflow-hidden" style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="relative aspect-[4/3] overflow-hidden">
        <a href="{{ $productUrl }}" class="block w-full h-full">
            <img src="{{ $primaryImg }}" alt="{{ ($product->title ?? $product->name) }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
        </a>
        @include('storefront.themes.partials._card_media_controls')
    </div>
    <div class="p-3.5 space-y-1.5 border-t" style="border-color: var(--t-border);">
        <div class="flex items-center justify-between text-[10px] font-mono uppercase" style="color: var(--t-accent);">
            <span>{{ $catName }}</span>
            <span>{{ $product->weight_grams ? $product->weight_grams . 'g' : 'SMALL BATCH' }}</span>
        </div>
        <h3 class="k71-heading text-sm sm:text-base truncate" style="color: var(--t-text);">
            <a href="{{ $productUrl }}">{{ ($product->title ?? $product->name) }}</a>
        </h3>
        <div class="flex items-center justify-between pt-1">
            <span class="text-sm font-semibold tabular-nums" style="color: var(--t-text);">{{ $priceLabel }}</span>
            <a href="{{ $productUrl }}" class="text-[11px] uppercase tracking-wider font-semibold" style="color: var(--t-accent);">Select →</a>
        </div>
    </div>
</article>