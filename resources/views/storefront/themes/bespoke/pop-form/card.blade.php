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
    $catName = $product->category?->name ?? 'Playful Editions';
    $priceLabel = $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on request';
    $compareLabel = $hasDiscount ? '₹' . number_format($comparePaise / 100, 0) : null;
    $isCataloguePreview = !empty($isCataloguePreview);
@endphp
<article data-bespoke-card="pop-sticker-card" data-k71-card-item  class="group rounded-2xl border-2 p-2.5 flex flex-col" style="background-color: var(--t-surface); border-color: var(--t-text);">
    <div class="relative aspect-square rounded-xl overflow-hidden border-2" style="background-color: var(--t-bg); border-color: var(--t-text);">
        <a href="{{ $productUrl }}" class="block w-full h-full">
            <img src="{{ $primaryImg }}" alt="{{ ($product->title ?? $product->name) }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
        </a>
        <span class="absolute bottom-2 left-2 px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase -rotate-3 border" style="background-color: var(--t-accent); color: var(--t-accent-contrast); border-color: var(--t-text);">{{ $catName }}</span>
        @include('storefront.themes.partials._card_media_controls')
    </div>
    <div class="pt-3 pb-1 px-1 flex items-center justify-between gap-2">
        <h3 class="k71-heading text-sm font-bold truncate" style="color: var(--t-text);">
            <a href="{{ $productUrl }}">{{ ($product->title ?? $product->name) }}</a>
        </h3>
        <span class="text-sm font-black shrink-0 tabular-nums" style="color: var(--t-accent);">{{ $priceLabel }}</span>
    </div>
</article>