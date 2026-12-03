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
@endphp<article data-bespoke-card="flux-velocity-card" data-k71-card-item class="border-2 flex flex-col group" style="background-color: var(--t-surface); border-color: var(--t-text);">
    <div class="p-2 border-b text-[10px] font-mono font-bold uppercase flex justify-between" style="border-color: var(--t-text);"><span>DROP #{{ $product->id ?? 1 }}</span><span style="color: var(--t-accent);">{{ $isSoldOut ? 'OUT' : 'LIVE' }}</span></div>
    <div class="relative aspect-square overflow-hidden"><a href="{{ $productUrl }}" class="block w-full h-full"><img src="{{ $primaryImg }}" alt="{{ $product->title }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"></a>@include('storefront.themes.partials._card_media_controls')</div>
    <div class="p-3 border-t flex justify-between items-baseline text-xs font-mono font-bold" style="border-color: var(--t-text);"><h3 class="uppercase truncate pr-2"><a href="{{ $productUrl }}">{{ $product->title }}</a></h3><span>{{ $priceLabel }}</span></div>
</article>
