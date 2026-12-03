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
    $catName = $product->category?->name ?? 'Atelier Piece';
    $indexNum = str_pad((string) ($loop->iteration ?? 1), 2, '0', STR_PAD_LEFT);
@endphp

<article data-bespoke-card="noir-atelier-couture-plate" data-k71-card-item class="group flex flex-col">
    <div class="relative aspect-[3/4] overflow-hidden border" style="background-color: var(--t-surface); border-color: var(--t-border);">
        <a href="{{ $productUrl }}" data-k71-cursor-label="INSPECT {{ $indexNum }}" class="block w-full h-full">
            <img src="{{ $primaryImg }}" alt="{{ $product->title ?? $product->name }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-1000 group-hover:scale-105">
        </a>
        <span class="absolute top-3 left-3 text-[9px] font-mono uppercase tracking-[0.22em] px-2 py-0.5 border" style="background-color: color-mix(in srgb, var(--t-bg) 88%, transparent); color: var(--t-text); border-color: var(--t-border);">
            NO. {{ $indexNum }}
        </span>
        @include('storefront.themes.partials._card_media_controls')
    </div>
    <div class="pt-3.5 pb-3 flex items-start justify-between gap-3 border-b" style="border-color: var(--t-border);">
        <div class="min-w-0">
            <p class="text-[9px] font-mono uppercase tracking-[0.22em]" style="color: var(--t-muted);">{{ $catName }}</p>
            <h3 class="k71-heading text-base truncate mt-0.5" style="color: var(--t-text);">
                <a href="{{ $productUrl }}">{{ $product->title ?? $product->name }}</a>
            </h3>
        </div>
        <span class="text-xs font-mono pt-1 shrink-0" style="color: var(--t-text);">{{ $priceLabel }}</span>
    </div>
</article>
