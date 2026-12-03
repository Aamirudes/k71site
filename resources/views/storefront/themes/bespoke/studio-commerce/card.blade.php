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
@endphp<article data-bespoke-card="studio-sku-tile" data-k71-card-item class="group flex flex-col border rounded-lg overflow-hidden" style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="relative aspect-square overflow-hidden" style="background-color: var(--t-bg);">
        <a href="{{ $productUrl }}" class="block w-full h-full"><img src="{{ $primaryImg }}" alt="{{ $product->title }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-104"></a>
        @include('storefront.themes.partials._card_media_controls')
    </div>
    <div class="p-3.5 flex flex-col gap-2">
        <span class="text-[10px] font-mono uppercase" style="color: var(--t-accent);">{{ $catName }}</span>
        <h3 class="k71-heading text-sm font-semibold truncate"><a href="{{ $productUrl }}">{{ $product->title }}</a></h3>
        <div class="flex items-center justify-between pt-2 border-t" style="border-color: var(--t-border);"><span class="text-sm font-bold">{{ $priceLabel }}</span><a href="{{ $productUrl }}" class="text-xs font-semibold underline" style="color: var(--t-accent);">Inspect →</a></div>
    </div>
</article>
