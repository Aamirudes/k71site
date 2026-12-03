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
<article data-bespoke-card="velvet-swatch-card" data-k71-card-item class="group flex flex-col">
    <div class="relative aspect-[3/4] overflow-hidden border" style="background-color: var(--t-surface); border-color: var(--t-border);">
        <a href="{{ $productUrl }}" class="block w-full h-full">
            <img src="{{ $primaryImg }}" alt="{{ ($product->title ?? $product->name) }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
            @if($secondaryImg)
                <img src="{{ $secondaryImg }}" alt="{{ ($product->title ?? $product->name) }}" loading="lazy" class="hidden sm:block absolute inset-0 w-full h-full object-cover opacity-0 group-hover:opacity-100 transition-opacity duration-500">
            @endif
        </a>
        @include('storefront.themes.partials._card_media_controls')
    </div>
    <div class="pt-3 pb-2 flex items-start justify-between gap-2 border-b" style="border-color: var(--t-border);">
        <div class="min-w-0">
            <div class="flex items-center gap-1 pt-1"><span class="w-3 h-3 rounded-full border" style="background-color: var(--t-accent); border-color: var(--t-border);"></span><span class="w-3 h-3 rounded-full border" style="background-color: var(--t-text); border-color: var(--t-border);"></span><span class="w-3 h-3 rounded-full border" style="background-color: var(--t-surface-alt); border-color: var(--t-border);"></span></div>
            <h3 class="k71-heading text-sm sm:text-base leading-snug truncate mt-0.5" style="color: var(--t-text);">
                <a href="{{ $productUrl }}">{{ ($product->title ?? $product->name) }}</a>
            </h3>
        </div>
        <div class="text-right shrink-0">
            <span class="text-sm font-medium tabular-nums block" style="color: var(--t-text);">{{ $priceLabel }}</span>
            @if($compareLabel)
                <span class="text-[11px] line-through opacity-50 tabular-nums">{{ $compareLabel }}</span>
            @endif
        </div>
    </div>
</article>