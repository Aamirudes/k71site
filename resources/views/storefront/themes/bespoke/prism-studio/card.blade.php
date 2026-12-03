@php
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $productUrl = $frameBase ? ($frameBase . $frameGlue . 'page=product&product=' . urlencode($product->slug)) : route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $product->slug]) . (!empty($isPreview) ? '?preview=1' : '');
    $primaryImg = $product->images?->first()?->url ?? asset('images/theme-editorial/' . ($manifest['layout']['sample_art'] ?? 'fashion-editorial') . '.jpg');
    $variants = $product->variants ?? collect();
    $totalStock = $variants->isNotEmpty() ? (int) $variants->sum('stock') : (int) ($product->total_stock ?? $product->stock_quantity ?? 0);
    $isSoldOut = $totalStock <= 0;
    $firstVariant = $variants->first(fn ($v) => (int) ($v->stock ?? 0) > 0) ?? $variants->first();
    $pricePaise = (int) ($product->base_price ?? 0);
    $priceLabel = $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on Request';
    $catName = $product->category?->name ?? 'Studio Edition';
    $idxPad = str_pad((string) ($loop->iteration ?? 1), 2, '0', STR_PAD_LEFT);
@endphp<article data-bespoke-card="prism-glass-pod" data-k71-card-item data-k71-tilt data-k71-sheen class="k71-sheen-surface group rounded-3xl border p-3 backdrop-blur-md flex flex-col" style="background-color: color-mix(in srgb, var(--t-surface) 86%, transparent); border-color: var(--t-border);">
    <div class="relative aspect-square rounded-2xl overflow-hidden" style="background-color: var(--t-bg);">
        <a href="{{ $productUrl }}" class="block w-full h-full"><img src="{{ $primaryImg }}" alt="{{ $product->title }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"></a>
        @include('storefront.themes.partials._card_media_controls')
    </div>
    <div class="pt-3 flex items-center justify-between gap-2 px-1">
        <h3 class="k71-heading text-sm font-semibold truncate"><a href="{{ $productUrl }}">{{ $product->title }}</a></h3>
        <span class="px-2.5 py-1 rounded-full text-xs font-semibold shrink-0" style="background-color: var(--t-surface-alt);">{{ $priceLabel }}</span>
    </div>
</article>
