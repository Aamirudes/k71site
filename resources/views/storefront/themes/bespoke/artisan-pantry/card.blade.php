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
@endphp<article data-bespoke-card="bottega-craft-tag" data-k71-card-item class="group flex flex-col border border-dashed p-3" style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="relative aspect-[4/3] overflow-hidden border" style="border-color: var(--t-border);">
        <a href="{{ $productUrl }}" class="block w-full h-full"><img src="{{ $primaryImg }}" alt="{{ $product->title ?? $product->name }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"></a>
        @include('storefront.themes.partials._card_media_controls')
    </div>
    <div class="pt-3 space-y-1">
        <div class="flex justify-between text-[10px] font-mono uppercase" style="color: var(--t-accent);"><span>{{ $catName }}</span><span>{{ $product->material ?: 'ARTISAN' }}</span></div>
        <div class="flex justify-between items-baseline gap-2">
            <h3 class="k71-heading text-sm truncate"><a href="{{ $productUrl }}">{{ $product->title ?? $product->name }}</a></h3>
            <span class="text-xs font-mono font-bold shrink-0">{{ $priceLabel }}</span>
        </div>
    </div>
</article>