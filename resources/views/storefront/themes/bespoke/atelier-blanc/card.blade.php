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
    $catName = $product->category?->name ?? 'Collection';
    $priceLabel = $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on request';
    $compareLabel = $hasDiscount ? '₹' . number_format($comparePaise / 100, 0) : null;
    $isCataloguePreview = !empty($isCataloguePreview);
@endphp<article data-bespoke-card="museum-object-plinth" data-k71-card-item class="group flex flex-col p-4 sm:p-6 border" style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="flex items-center justify-between text-[10px] font-mono uppercase pb-3" style="color: var(--t-muted);">
        <span>ACC. #{{ str_pad((string)($product->id ?? 1), 3, '0', STR_PAD_LEFT) }}</span>
        <span>{{ $isSoldOut ? 'ARCHIVED' : 'READY' }}</span>
    </div>
    <div class="relative aspect-square p-4 border overflow-hidden" style="background-color: var(--t-bg); border-color: var(--t-border);">
        <a href="{{ $productUrl }}" class="block w-full h-full overflow-hidden">
            <img src="{{ $primaryImg }}" alt="{{ $product->title ?? $product->name }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
        </a>
        @include('storefront.themes.partials._card_media_controls')
    </div>
    <div class="pt-4 space-y-1 text-center">
        <p class="text-[10px] font-mono uppercase tracking-[0.2em]" style="color: var(--t-accent);">{{ $catName }}</p>
        <h3 class="k71-heading text-sm sm:text-base truncate" style="color: var(--t-text);"><a href="{{ $productUrl }}">{{ $product->title ?? $product->name }}</a></h3>
        <p class="text-xs font-mono pt-1" style="color: var(--t-text);">{{ $priceLabel }}</p>
    </div>
</article>