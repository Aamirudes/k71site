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
    $catName = $product->category?->name ?? 'Edition';
    $idxPad = str_pad((string) ($loop->iteration ?? 1), 2, '0', STR_PAD_LEFT);
@endphp<article data-bespoke-card="form-lab-specimen" data-k71-card-item class="border-2 flex flex-col group" style="background-color: var(--t-surface); border-color: var(--t-text);">
    <div class="relative aspect-[3/4] overflow-hidden border-b-2" style="border-color: var(--t-text);">
        <a href="{{ $productUrl }}" class="block w-full h-full"><img src="{{ $primaryImg }}" alt="{{ $product->title ?? $product->name }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"></a>
        <span class="absolute top-2 left-2 px-2 py-0.5 text-[10px] font-mono font-bold" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">#{{ $idxPad }}</span>
        @include('storefront.themes.partials._card_media_controls')
    </div>
    <div class="p-3.5 flex items-baseline justify-between gap-2 font-mono text-xs">
        <h3 class="font-bold uppercase truncate"><a href="{{ $productUrl }}">{{ $product->title ?? $product->name }}</a></h3>
        <span class="shrink-0 font-bold" style="color: var(--t-accent);">{{ $priceLabel }}</span>
    </div>
</article>
