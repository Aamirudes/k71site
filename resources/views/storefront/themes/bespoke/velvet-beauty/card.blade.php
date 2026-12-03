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
    $catName = $product->category?->name ?? 'Couture Beauty';
    $priceLabel = $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on request';
    $compareLabel = $hasDiscount ? '₹' . number_format($comparePaise / 100, 0) : null;
    $isCataloguePreview = !empty($isCataloguePreview);
@endphp
<article data-bespoke-card="velvet-swatch-card" data-k71-card-item  class="group flex flex-col border overflow-hidden" style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="relative aspect-[3/4] overflow-hidden">
        <a href="{{ $productUrl }}" class="block w-full h-full">
            <img src="{{ $primaryImg }}" alt="{{ ($product->title ?? $product->name) }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
        </a>
        @include('storefront.themes.partials._card_media_controls')
    </div>
    <div class="p-3 space-y-2">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5" aria-label="Available finish shades">
                <span class="w-3.5 h-3.5 rounded-full border ring-1 ring-offset-1" style="background-color: var(--t-accent); border-color: var(--t-border);"></span>
                <span class="w-3.5 h-3.5 rounded-full border" style="background-color: color-mix(in srgb, var(--t-accent) 60%, #fff); border-color: var(--t-border);"></span>
                <span class="w-3.5 h-3.5 rounded-full border" style="background-color: var(--t-text); border-color: var(--t-border);"></span>
            </div>
            <span class="text-[10px] uppercase tracking-[0.16em]" style="color: var(--t-muted);">{{ $catName }}</span>
        </div>
        <div class="flex items-baseline justify-between gap-2">
            <h3 class="k71-heading text-sm sm:text-base truncate" style="color: var(--t-text);">
                <a href="{{ $productUrl }}">{{ ($product->title ?? $product->name) }}</a>
            </h3>
            <span class="text-xs sm:text-sm font-semibold shrink-0 tabular-nums" style="color: var(--t-text);">{{ $priceLabel }}</span>
        </div>
    </div>
</article>