<section data-pdp-layout="{{ $pdpArch }}" data-bespoke-pdp="noir-atelier-couture-pdp"
         class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 py-8 sm:py-14 space-y-16 pb-24 lg:pb-16">
    <nav class="text-[10px] font-mono uppercase tracking-[0.22em] flex flex-wrap items-center gap-2" style="color: var(--t-muted);">
        <a href="{{ $storeHomeUrl }}" class="hover:underline">Maison</a>
        <span>/</span>
        <a href="{{ $storeCollectionUrl }}" class="hover:underline">Collection</a>
        @if($product->category)
            <span>/</span>
            <span>{{ $product->category->name }}</span>
        @endif
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-start">
        {{-- Left Full-Bleed Campaign Lookbook Gallery --}}
        <div class="lg:col-span-7 space-y-4">
            <button type="button" id="k71-pdp-main-trigger" data-k71-lightbox-src="{{ $images->first() }}"
                    data-k71-cursor-label="ZOOM PLATE"
                    class="w-full aspect-[3/4] overflow-hidden border block cursor-zoom-in" style="background-color: var(--t-surface); border-color: var(--t-border);">
                <img id="k71-pdp-main-img" src="{{ $images->first() }}" alt="{{ $product->title }}" class="w-full h-full object-cover transition-transform duration-700 hover:scale-103">
            </button>

            @if($images->count() > 1)
                <div class="grid grid-cols-4 sm:grid-cols-5 gap-3">
                    @foreach($images as $idx => $imgUrl)
                        <button type="button" data-k71-thumb-src="{{ $imgUrl }}"
                                class="k71-pdp-thumb aspect-[3/4] overflow-hidden border cursor-pointer {{ $idx === 0 ? 'ring-2' : '' }}"
                                style="border-color: var(--t-border); --tw-ring-color: var(--t-accent);">
                            <img src="{{ $imgUrl }}" alt="{{ $product->title }} plate {{ $idx + 1 }}" class="w-full h-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Right Sticky Haute Couture Purchase Salon --}}
        <div class="lg:col-span-5 lg:sticky lg:top-24 space-y-6 p-6 sm:p-8 border" style="background-color: var(--t-surface); border-color: var(--t-border);">
            <div class="space-y-2 border-b pb-4" style="border-color: var(--t-border);">
                <div class="flex items-center justify-between text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--t-accent);">
                    <span>{{ $product->category?->name ?? 'Atelier Release' }}</span>
                    <span>{{ $isSoldOut ? 'Archived / Out' : 'Available' }}</span>
                </div>
                <h1 class="k71-heading text-3xl sm:text-5xl leading-[0.98]" style="color: var(--t-text);">{{ $product->title }}</h1>
                <div class="flex items-baseline gap-3 pt-1">
                    <span id="k71-pdp-price" class="text-xl sm:text-2xl font-mono font-bold" style="color: var(--t-text);">
                        {{ $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on Request' }}
                    </span>
                    @if($hasDiscount)
                        <span class="text-sm font-mono line-through" style="color: var(--t-muted);">₹{{ number_format($comparePaise / 100, 0) }}</span>
                        <span class="text-[10px] font-mono px-2 py-0.5 uppercase" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">-{{ $discountPct }}%</span>
                    @endif
                </div>
                @if($reviews->isNotEmpty())
                    <p class="text-[11px] font-mono" style="color: var(--t-muted);">Verified Rating: {{ $avgRating }} / 5 ({{ $reviews->count() }})</p>
                @endif
            </div>

            @if(!empty($product->description))
                <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ strip_tags((string) $product->description) }}</p>
            @endif

            @include('storefront.themes.pdp._purchase_form', ['ctaLabel' => 'Acquire Piece', 'ctaClass' => '!rounded-none', 'variantBtnClass' => '!rounded-none', 'qtyBoxClass' => '!rounded-none'])

            @if(!empty($specs))
                <div class="pt-4 border-t space-y-2 text-xs" style="border-color: var(--t-border);">
                    <p class="text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--t-accent);">Specifications</p>
                    <dl class="divide-y" style="border-color: var(--t-border);">
                        @foreach($specs as $k => $v)
                            <div class="py-2 flex justify-between gap-4">
                                <dt class="font-mono uppercase text-[10px]" style="color: var(--t-muted);">{{ $k }}</dt>
                                <dd class="text-right font-medium" style="color: var(--t-text);">{{ $v }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endif
        </div>
    </div>

    @if($reviews->isNotEmpty())
        <div class="border-t pt-10 space-y-5" style="border-color: var(--t-border);">
            <h2 class="k71-heading text-2xl sm:text-3xl">Client Impressions</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($reviews->take(3) as $rev)
                    <blockquote class="p-5 border space-y-2 text-xs" style="background-color: var(--t-surface); border-color: var(--t-border);">
                        <div class="font-mono text-[10px]" style="color: var(--t-accent);">RATING {{ $rev->rating }}/5</div>
                        <p class="leading-relaxed" style="color: var(--t-text);">{{ $rev->comment }}</p>
                        <footer class="font-mono text-[10px]" style="color: var(--t-muted);">{{ $rev->user?->name ?? 'Verified Client' }}</footer>
                    </blockquote>
                @endforeach
            </div>
        </div>
    @endif

    @if(($relatedProducts ?? collect())->isNotEmpty())
        <div class="border-t pt-10 space-y-6" style="border-color: var(--t-border);">
            <h2 class="k71-heading text-2xl sm:text-3xl">Companion Works</h2>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($relatedProducts->take(4) as $rel)
                    @include('storefront.themes.bespoke.noir-atelier.card', ['product' => $rel])
                @endforeach
            </div>
        </div>
    @endif
</section>
