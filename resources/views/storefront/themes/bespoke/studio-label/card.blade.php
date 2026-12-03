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
    $catName = $product->category?->name ?? 'Studio Catalog';
    $priceLabel = $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on request';
    $compareLabel = $hasDiscount ? '₹' . number_format($comparePaise / 100, 0) : null;
    $isCataloguePreview = !empty($isCataloguePreview);
@endphp
<article data-bespoke-card="studio-variant-chips" data-k71-card-item  class="group flex flex-col border rounded-lg overflow-hidden" style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="relative aspect-square overflow-hidden" style="background-color: var(--t-bg);">
        <a href="{{ $productUrl }}" class="block w-full h-full">
            <img src="{{ $primaryImg }}" alt="{{ ($product->title ?? $product->name) }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-104">
        </a>
        @include('storefront.themes.partials._card_media_controls')
    </div>
    <div class="p-3 flex flex-col gap-2 flex-1 justify-between">
        <div>
            <div class="flex items-center justify-between gap-2 text-[10px] font-mono" style="color: var(--t-accent);">
                <span class="truncate uppercase">{{ $catName }}</span>
                <span>SKU-{{ $product->id ?? '01' }}</span>
            </div>
            <h3 class="k71-heading text-sm font-semibold mt-1 truncate" style="color: var(--t-text);">
                <a href="{{ $productUrl }}">{{ ($product->title ?? $product->name) }}</a>
            </h3>
            @if($variants->isNotEmpty())
                <div class="flex flex-wrap gap-1 mt-1.5">
                    @foreach($variants->take(3) as $v)
                        <span class="px-1.5 py-0.5 text-[9px] font-mono border rounded" style="border-color: var(--t-border); color: var(--t-muted);">{{ $v->size ?: 'STD' }}</span>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="pt-2 border-t flex items-center justify-between gap-2" style="border-color: var(--t-border);">
            <span class="text-sm font-bold tabular-nums" style="color: var(--t-text);">{{ $priceLabel }}</span>
            <a href="{{ $productUrl }}" class="px-2.5 py-1 rounded text-[11px] font-semibold" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">Select</a>
        </div>
    </div>
</article>