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
    $catName = $product->category?->name ?? 'Direct Department Store';
    $priceLabel = $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on request';
    $compareLabel = $hasDiscount ? '₹' . number_format($comparePaise / 100, 0) : null;
    $isCataloguePreview = !empty($isCataloguePreview);
@endphp
<article data-bespoke-card="hypermarket-fast-card" data-k71-card-item  class="group flex flex-col rounded-xl border overflow-hidden shadow-xs" style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="relative aspect-square overflow-hidden" style="background-color: var(--t-bg);">
        <a href="{{ $productUrl }}" class="block w-full h-full">
            <img src="{{ $primaryImg }}" alt="{{ ($product->title ?? $product->name) }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-104">
        </a>
        @if($hasDiscount)
            <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-full text-[10px] font-bold" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">-{{ $discountPct }}%</span>
        @endif
        @include('storefront.themes.partials._card_media_controls')
    </div>
    <div class="p-3 flex-1 flex flex-col justify-between gap-2">
        <div>
            <span class="text-[10px] font-semibold uppercase tracking-wide block" style="color: var(--t-muted);">{{ $catName }}</span>
            <h3 class="k71-heading text-sm font-semibold leading-snug mt-0.5 line-clamp-2" style="color: var(--t-text);">
                <a href="{{ $productUrl }}">{{ ($product->title ?? $product->name) }}</a>
            </h3>
        </div>
        <div class="flex items-center justify-between gap-2 pt-2 border-t" style="border-color: var(--t-border);">
            <div>
                <span class="text-sm font-bold tabular-nums" style="color: var(--t-text);">{{ $priceLabel }}</span>
                @if($compareLabel)
                    <span class="text-[11px] line-through opacity-50 ml-1">{{ $compareLabel }}</span>
                @endif
            </div>
            <a href="{{ $productUrl }}" class="px-3 py-1.5 rounded-lg text-[11px] font-bold" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">Add to Cart</a>
        </div>
    </div>
</article>