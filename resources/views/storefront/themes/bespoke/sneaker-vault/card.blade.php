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
    $catName = $product->category?->name ?? 'VAULT // VERIFIED';
    $priceLabel = $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on request';
    $compareLabel = $hasDiscount ? '₹' . number_format($comparePaise / 100, 0) : null;
    $isCataloguePreview = !empty($isCataloguePreview);
@endphp
<article data-bespoke-card="sneaker-box-tag" data-k71-card-item  class="group flex flex-col border-2" style="background-color: var(--t-surface); border-color: var(--t-text);">
    <div class="px-2.5 py-1 border-b-2 flex items-center justify-between text-[10px] font-mono uppercase" style="border-color: var(--t-text); color: var(--t-muted);">
        <span>LOCKER #{{ str_pad((string)($product->id ?? 1), 2, '0', STR_PAD_LEFT) }}</span>
        <span class="font-bold" style="color: var(--t-accent);">AUTH VERIFIED</span>
    </div>
    <div class="relative aspect-square overflow-hidden border-b-2" style="border-color: var(--t-text);">
        <a href="{{ $productUrl }}" class="block w-full h-full">
            <img src="{{ $primaryImg }}" alt="{{ ($product->title ?? $product->name) }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
        </a>
        @include('storefront.themes.partials._card_media_controls')
    </div>
    <div class="p-3 space-y-1">
        <div class="flex items-center justify-between gap-2">
            <h3 class="k71-heading text-xs sm:text-sm uppercase font-extrabold truncate" style="color: var(--t-text);">
                <a href="{{ $productUrl }}">{{ ($product->title ?? $product->name) }}</a>
            </h3>
            <span class="text-xs font-mono font-bold shrink-0" style="color: var(--t-accent);">{{ $priceLabel }}</span>
        </div>
        <p class="text-[10px] font-mono uppercase" style="color: var(--t-muted);">{{ $variants->count() ?: 1 }} Sizes · Direct Vault</p>
    </div>
</article>