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
    $catName = $product->category?->name ?? 'Dermatological Lab';
    $priceLabel = $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on request';
    $compareLabel = $hasDiscount ? '₹' . number_format($comparePaise / 100, 0) : null;
    $isCataloguePreview = !empty($isCataloguePreview);
@endphp
<article data-bespoke-card="clinical-lab-index" data-k71-card-item  class="group flex flex-col border" style="background-color: var(--t-surface); border-color: var(--t-border);">
    <div class="px-3 py-1.5 border-b flex items-center justify-between text-[10px] font-mono" style="border-color: var(--t-border); color: var(--t-accent);">
        <span>FORMULA {{ str_pad((string)($product->id ?? 1), 2, '0', STR_PAD_LEFT) }}</span>
        <span>pH VERIFIED</span>
    </div>
    <div class="relative aspect-square overflow-hidden" style="background-color: var(--t-bg);">
        <a href="{{ $productUrl }}" class="block w-full h-full">
            <img src="{{ $primaryImg }}" alt="{{ ($product->title ?? $product->name) }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-103">
        </a>
        @include('storefront.themes.partials._card_media_controls')
    </div>
    <div class="p-3.5 space-y-2 border-t" style="border-color: var(--t-border);">
        <h3 class="k71-heading text-sm font-semibold truncate" style="color: var(--t-text);">
            <a href="{{ $productUrl }}">{{ ($product->title ?? $product->name) }}</a>
        </h3>
        <div class="flex items-center justify-between">
            <span class="text-sm font-mono font-bold tabular-nums" style="color: var(--t-text);">{{ $priceLabel }}</span>
            <a href="{{ $productUrl }}" class="text-[11px] font-mono underline" style="color: var(--t-accent);">Protocol →</a>
        </div>
    </div>
</article>