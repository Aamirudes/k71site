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
    $catName = $product->category?->name ?? 'Modular Engineering';
    $priceLabel = $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on request';
    $compareLabel = $hasDiscount ? '₹' . number_format($comparePaise / 100, 0) : null;
    $isCataloguePreview = !empty($isCataloguePreview);
@endphp
<article data-bespoke-card="carbon-spec-tile" data-k71-card-item data-k71-tilt class="group flex flex-col border p-3" style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="flex items-center justify-between text-[10px] font-mono uppercase mb-2" style="color: var(--t-accent);">
        <span>SPEC // {{ strtoupper(\Illuminate\Support\Str::limit($catName, 14, '')) }}</span>
        <span style="color: var(--t-muted);">ID:{{ $product->id ?? 0 }}</span>
    </div>
    <div class="relative aspect-[4/3] overflow-hidden border" style="background-color: var(--t-bg); border-color: var(--t-border);">
        <a href="{{ $productUrl }}" class="block w-full h-full">
            <img src="{{ $primaryImg }}" alt="{{ ($product->title ?? $product->name) }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
        </a>
        @include('storefront.themes.partials._card_media_controls')
    </div>
    <div class="pt-3 flex items-end justify-between gap-2">
        <div class="min-w-0">
            <h3 class="k71-heading text-sm font-bold truncate" style="color: var(--t-text);">
                <a href="{{ $productUrl }}">{{ ($product->title ?? $product->name) }}</a>
            </h3>
            <span class="text-[10px] font-mono" style="color: var(--t-muted);">{{ $variants->count() > 0 ? $variants->count() . ' configs' : 'Standard spec' }}</span>
        </div>
        <span class="text-sm font-mono font-bold shrink-0 tabular-nums" style="color: var(--t-accent);">{{ $priceLabel }}</span>
    </div>
</article>