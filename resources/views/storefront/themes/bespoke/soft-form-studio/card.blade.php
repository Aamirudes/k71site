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
    $catName = $product->category?->name ?? 'Object';
    $idxPad = str_pad((string) ($loop->iteration ?? 1), 2, '0', STR_PAD_LEFT);
@endphp<article data-bespoke-card="soft-form-linen-plate" data-k71-card-item class="rounded-2xl border p-3.5 flex flex-col gap-3 group" style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="relative aspect-[4/5] rounded-xl overflow-hidden"><a href="{{ $productUrl }}" class="block w-full h-full"><img src="{{ $primaryImg }}" alt="{{ $product->title }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-103 transition-transform duration-700"></a>@include('storefront.themes.partials._card_media_controls')</div>
    <div class="flex justify-between items-baseline px-1"><h3 class="k71-heading text-sm truncate pr-2"><a href="{{ $productUrl }}">{{ $product->title }}</a></h3><span class="text-xs font-medium shrink-0" style="color: var(--t-accent);">{{ $priceLabel }}</span></div>
</article>
