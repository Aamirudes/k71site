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
    $catName = $product->category?->name ?? 'Issue Vol. IV';
    $priceLabel = $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on request';
    $compareLabel = $hasDiscount ? '₹' . number_format($comparePaise / 100, 0) : null;
    $isCataloguePreview = !empty($isCataloguePreview);
@endphp
<article data-bespoke-card="broadsheet-clipping" data-k71-card-item  class="group flex flex-col border-t-2 pt-2.5 pb-3 border-b" style="border-color: var(--t-text); border-bottom-color: var(--t-border);">
    <div class="flex items-center justify-between text-[10px] font-mono uppercase mb-1.5" style="color: var(--t-muted);">
        <span class="truncate">{{ $catName }}</span>
        <span>{{ $priceLabel }}</span>
    </div>
    <h3 class="k71-heading text-base sm:text-lg leading-tight mb-2.5 truncate" style="color: var(--t-text);">
        <a href="{{ $productUrl }}" class="hover:underline">{{ ($product->title ?? $product->name) }}</a>
    </h3>
    <div class="relative aspect-[4/3] overflow-hidden border" style="border-color: var(--t-border);">
        <a href="{{ $productUrl }}" class="block w-full h-full">
            <img src="{{ $primaryImg }}" alt="{{ ($product->title ?? $product->name) }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-103">
        </a>
        @include('storefront.themes.partials._card_media_controls')
    </div>
    <div class="pt-2 flex items-center justify-between text-[11px] font-mono" style="color: var(--t-muted);">
        <span>{{ $variants->count() > 0 ? $variants->count() . ' editions' : 'Standard issue' }}</span>
        <a href="{{ $productUrl }}" class="underline font-bold" style="color: var(--t-text);">Read & Buy →</a>
    </div>
</article>