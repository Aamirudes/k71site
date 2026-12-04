<section data-pdp-layout="{{ $pdpArch }}" data-bespoke-pdp="oscuro-atelier-garment-salon"
         class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 py-8 sm:py-12 space-y-16 pb-24 lg:pb-16">

    {{-- Top Editorial Breadcrumb --}}
    <nav class="text-[10px] font-mono uppercase tracking-[0.24em] flex flex-wrap items-center gap-2" style="color: var(--oa-grey);" aria-label="Breadcrumb">
        <a href="{{ $storeHomeUrl }}" class="hover:text-white transition">{{ $storeName }}</a>
        <span>/</span>
        <a href="{{ $storeCollectionUrl }}" class="hover:text-white transition">Archive</a>
        @if($product->category)
            <span>/</span>
            <span style="color: var(--oa-cyan);">{{ $product->category->name }}</span>
        @endif
        <span>/</span>
        <span style="color: var(--oa-red);" class="truncate max-w-[200px]">{{ $product->title }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">

        {{-- Left Column: High-Fashion Multi-Angle Lookbook Gallery --}}
        <div class="lg:col-span-7 space-y-4">
            <div class="oa-edge-panel relative overflow-hidden p-2 sm:p-3">
                <div class="relative aspect-[3/4] rounded-2xl overflow-hidden bg-black">
                    <button type="button" id="k71-pdp-main-trigger"
                            data-k71-lightbox-src="{{ $images->first() }}"
                            data-k71-lightbox-alt="{{ e($product->title) }}"
                            class="w-full h-full block cursor-zoom-in focus:outline-none">
                        <img id="k71-pdp-main-img" src="{{ $images->first() }}" alt="{{ $product->title }}"
                             class="w-full h-full object-cover transition-transform duration-700 hover:scale-103">
                    </button>

                    <div class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[10px] font-mono uppercase tracking-[0.2em] border pointer-events-none"
                         style="background-color: rgba(5, 6, 9, 0.78); border-color: rgba(34, 211, 238, 0.35); color: var(--oa-ivory);">
                        Tap Plate to Zoom
                    </div>

                    @if($images->count() > 1)
                        <div class="absolute bottom-3 right-3 flex items-center gap-2">
                            <button type="button" data-oa-gallery-step="-1" aria-label="Previous product photo"
                                    class="w-10 h-10 rounded-full border flex items-center justify-center text-sm font-mono cursor-pointer transition hover:border-cyan-400"
                                    style="background-color: rgba(5, 6, 9, 0.85); border-color: rgba(243, 239, 230, 0.25); color: var(--oa-ivory);">←</button>
                            <button type="button" data-oa-gallery-step="1" aria-label="Next product photo"
                                    class="w-10 h-10 rounded-full border flex items-center justify-center text-sm font-mono cursor-pointer transition hover:border-cyan-400"
                                    style="background-color: rgba(5, 6, 9, 0.85); border-color: rgba(243, 239, 230, 0.25); color: var(--oa-ivory);">→</button>
                        </div>
                    @endif
                </div>
            </div>

            @if($images->count() > 1)
                <div class="grid grid-cols-4 sm:grid-cols-5 gap-3" role="list" aria-label="Garment views">
                    @foreach($images as $idx => $imgUrl)
                        <button type="button" data-k71-thumb-src="{{ $imgUrl }}" data-oa-gallery-idx="{{ $idx }}"
                                aria-label="View photo {{ $idx + 1 }}"
                                class="k71-pdp-thumb aspect-[3/4] rounded-xl overflow-hidden border cursor-pointer transition"
                                style="background-color: var(--oa-navy); border-color: {{ $idx === 0 ? 'var(--oa-cyan)' : 'rgba(243, 239, 230, 0.14)' }};">
                            <img src="{{ $imgUrl }}" alt="{{ $product->title }} view {{ $idx + 1 }}" class="w-full h-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Right Column: Midnight Navy Sticky Garment Purchase Salon --}}
        <div class="lg:col-span-5 lg:sticky lg:top-24">
            <div class="oa-edge-panel oa-edge-panel-cyan p-6 sm:p-8 space-y-6">
                <div class="space-y-3 border-b pb-5" style="border-color: rgba(243, 239, 230, 0.12);">
                    <div class="flex items-center justify-between gap-2 text-[10px] font-mono uppercase tracking-[0.22em]">
                        <span style="color: var(--oa-red);">{{ $product->category?->name ?? 'Atelier Piece' }}</span>
                        <span style="color: {{ $isSoldOut ? 'var(--oa-grey)' : 'var(--oa-cyan)' }};">
                            {{ $isSoldOut ? 'Sold Out' : 'Available · ' . $totalStock . ' in stock' }}
                        </span>
                    </div>

                    <h1 class="oa-display-title text-3xl sm:text-5xl leading-[0.96]" style="color: var(--oa-ivory);">
                        {{ $product->title }}
                    </h1>

                    <div class="flex flex-wrap items-baseline gap-3 pt-1">
                        <span id="k71-pdp-price" class="text-2xl sm:text-3xl font-mono font-bold" style="color: var(--oa-ivory);">
                            {{ $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on Request' }}
                        </span>
                        @if($hasDiscount)
                            <span class="text-sm font-mono line-through" style="color: var(--oa-grey);">₹{{ number_format($comparePaise / 100, 0) }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-mono uppercase" style="background-color: var(--oa-red); color: #ffffff;">-{{ $discountPct }}%</span>
                        @endif
                    </div>

                    @if($reviews->isNotEmpty())
                        <p class="text-[11px] font-mono" style="color: var(--oa-grey);">
                            Verified Score: <span style="color: var(--oa-ivory);">{{ $avgRating }} / 5</span> ({{ $reviews->count() }})
                        </p>
                    @endif
                </div>

                @if(!empty($product->description))
                    <p class="text-xs sm:text-sm leading-relaxed" style="color: rgba(243, 239, 230, 0.85);">
                        {{ strip_tags((string) $product->description) }}
                    </p>
                @endif

                {{-- Full Functional K71 Variants, Stock, Quantity & Add-to-Bag Purchase Form --}}
                @include('storefront.themes.pdp._purchase_form', [
                    'variantHeading' => 'Select Size / Edition',
                    'variantBtnClass' => 'rounded-lg font-mono text-xs',
                    'qtyBoxClass' => 'rounded-full',
                    'ctaLabel' => 'Add to Bag',
                    'ctaClass' => 'oa-btn-ivory',
                ])

                @if(!empty($specs))
                    <div class="pt-4 border-t space-y-2.5 text-xs" style="border-color: rgba(243, 239, 230, 0.12);">
                        <p class="text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--oa-cyan);">Garment Specifications</p>
                        <dl class="divide-y" style="border-color: rgba(243, 239, 230, 0.08);">
                            @foreach($specs as $specKey => $specVal)
                                <div class="py-2 flex items-baseline justify-between gap-4">
                                    <dt class="font-mono uppercase text-[10px]" style="color: var(--oa-grey);">{{ $specKey }}</dt>
                                    <dd class="text-right font-medium" style="color: var(--oa-ivory);">{{ $specVal }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if($reviews->isNotEmpty())
        <div class="border-t pt-10 space-y-6" style="border-color: rgba(243, 239, 230, 0.12);">
            <h2 class="oa-display-title text-2xl sm:text-4xl" style="color: var(--oa-ivory);">Client Notes</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($reviews->take(3) as $rev)
                    <blockquote class="oa-edge-panel p-5 space-y-2.5 text-xs">
                        <div class="font-mono text-[10px] uppercase" style="color: var(--oa-red);">Rating {{ $rev->rating }} / 5</div>
                        <p class="leading-relaxed" style="color: var(--oa-ivory);">{{ $rev->comment }}</p>
                        <footer class="font-mono text-[10px]" style="color: var(--oa-grey);">{{ $rev->user?->name ?? 'Verified Client' }}</footer>
                    </blockquote>
                @endforeach
            </div>
        </div>
    @endif

    @if(($relatedProducts ?? collect())->isNotEmpty())
        <div class="border-t pt-12 space-y-6" style="border-color: rgba(243, 239, 230, 0.12);">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-[10px] font-mono uppercase tracking-[0.24em]" style="color: var(--oa-cyan);">Pairings</p>
                    <h2 class="oa-display-title text-2xl sm:text-4xl mt-1" style="color: var(--oa-ivory);">More From This House</h2>
                </div>
                <a href="{{ $storeCollectionUrl }}" class="oa-btn-ghost !min-h-[40px] !py-2">All Garments →</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($relatedProducts->take(4) as $rIdx => $relProduct)
                    @include('storefront.themes.bespoke.oscuro-atelier.card', ['product' => $relProduct, 'cardIndex' => $rIdx + 1])
                @endforeach
            </div>
        </div>
    @endif
</section>
