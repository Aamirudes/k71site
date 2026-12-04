@php
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $productUrl = $frameBase
        ? ($frameBase . $frameGlue . 'page=product&product=' . urlencode($product->slug))
        : route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $product->slug]) . (!empty($isPreview) ? '?preview=1' : '');

    $imgs = ($product->images ?? collect())->values();
    $primaryImg = $imgs->first()?->url ?? asset('images/theme-editorial/' . ($manifest['layout']['sample_art'] ?? 'fashion-runway') . '.jpg');
    $altImg = $imgs->count() > 1 ? $imgs->get(1)?->url : null;

    $variants = $product->variants ?? collect();
    $totalStock = $variants->isNotEmpty() ? (int) $variants->sum('stock') : (int) ($product->total_stock ?? $product->stock_quantity ?? 0);
    $isSoldOut = $totalStock <= 0;
    $firstVariant = $variants->first(fn ($v) => (int) ($v->stock ?? 0) > 0) ?? $variants->first();

    $pricePaise = (int) ($product->base_price ?? 0);
    $comparePaise = (int) ($product->compare_at_price ?? 0);
    $hasDiscount = $comparePaise > $pricePaise && $pricePaise > 0;
    $priceLabel = $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on Request';
    $idxCode = str_pad((string) ($cardIndex ?? ($loop->iteration ?? 1)), 2, '0', STR_PAD_LEFT);
    $catName = $product->category?->name ?? 'Archive';
@endphp
<article data-bespoke-card="oscuro-atelier-plate" data-k71-card-item data-product-id="{{ $product->id }}"
         class="oa-card group overflow-hidden flex flex-col justify-between p-3 sm:p-4">
    <div>
        <div class="flex items-center justify-between text-[10px] font-mono uppercase tracking-[0.2em] pb-2.5 px-1">
            <span style="color: var(--oa-red);">NO. {{ $idxCode }}</span>
            <span class="truncate max-w-[65%]" style="color: var(--oa-grey);">{{ $catName }}</span>
        </div>

        <div class="relative aspect-[3/4] rounded-xl overflow-hidden bg-black">
            <a href="{{ $productUrl }}" class="block w-full h-full">
                <img src="{{ $primaryImg }}" alt="{{ $product->title ?? $product->name }}" decoding="async"
                     class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-104">
                @if($altImg)
                    <img src="{{ $altImg }}" alt="" aria-hidden="true" decoding="async"
                         class="hidden md:block absolute inset-0 w-full h-full object-cover opacity-0 transition-opacity duration-500 group-hover:opacity-100">
                @endif
            </a>
            @include('storefront.themes.partials._card_media_controls')
        </div>
    </div>

    <div class="pt-3.5 px-1 space-y-1.5">
        <div class="flex items-baseline justify-between gap-2">
            <h3 class="oa-display-title text-base sm:text-lg leading-snug truncate" style="color: var(--oa-ivory);">
                <a href="{{ $productUrl }}" class="hover:underline">{{ $product->title ?? $product->name }}</a>
            </h3>
        </div>
        <div class="flex items-baseline justify-between gap-2 text-xs font-mono">
            <div class="flex items-baseline gap-2">
                <span class="font-bold" style="color: var(--oa-ivory);">{{ $priceLabel }}</span>
                @if($hasDiscount)
                    <span class="line-through text-[11px]" style="color: var(--oa-grey);">₹{{ number_format($comparePaise / 100, 0) }}</span>
                @endif
            </div>
            @if($isSoldOut)
                <span class="text-[10px] uppercase tracking-wider" style="color: var(--oa-grey);">Sold Out</span>
            @elseif($variants->count() > 1)
                <span class="text-[10px]" style="color: var(--oa-cyan);">{{ $variants->count() }} options</span>
            @endif
        </div>
    </div>
</article>
