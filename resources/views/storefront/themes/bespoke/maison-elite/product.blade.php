<section data-pdp-layout="{{ $pdpArch }}" data-bespoke-pdp="atelier-noir-campaign-pdp" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 py-8 sm:py-14 space-y-10">
    <nav class="text-[11px] font-mono uppercase tracking-[0.2em] flex flex-wrap items-center gap-2" style="color: var(--t-muted);">
        <a href="{{ $storeHomeUrl }}" class="hover:underline">Maison</a>
        <span>/</span>
        <a href="{{ $storeCollectionUrl }}" class="hover:underline">Runway Catalogue</a>
        <span>/</span>
        <span style="color: var(--t-text);">{{ $product->title ?? $product->name }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-start">
        {{-- Left Column: Campaign Imagery Stack + Mobile Touch Strip --}}
        <div class="lg:col-span-7 space-y-4">
            <button type="button" id="k71-pdp-main-trigger" data-k71-lightbox-src="{{ $images->first() }}"
                    data-k71-cursor-label="ZOOM PLATE"
                    class="w-full aspect-[3/4] overflow-hidden border block cursor-zoom-in"
                    style="border-color: var(--t-border); background-color: var(--t-surface);">
                <img id="k71-pdp-main-img" src="{{ $images->first() }}" alt="{{ $product->title ?? $product->name }}" class="w-full h-full object-cover">
            </button>

            @if($images->count() > 1)
                <div class="grid grid-cols-4 sm:grid-cols-5 gap-2.5 pt-1">
                    @foreach($images as $imgUrl)
                        <button type="button" data-src="{{ $imgUrl }}"
                                onclick="var m=document.getElementById('k71-pdp-main-img'),t=document.getElementById('k71-pdp-main-trigger');if(m){m.src=this.dataset.src;}if(t){t.setAttribute('data-k71-lightbox-src',this.dataset.src);}"
                                class="aspect-[3/4] overflow-hidden border cursor-pointer hover:opacity-75 transition"
                                style="border-color: var(--t-border);">
                            <img src="{{ $imgUrl }}" alt="{{ $product->title ?? $product->name }}" class="w-full h-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Right Column: Sticky Luxury Acquisition Dossier --}}
        <div class="lg:col-span-5 lg:sticky lg:top-24 space-y-6">
            <div class="space-y-3 border-b pb-5" style="border-color: var(--t-border);">
                <div class="flex items-center justify-between text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--t-accent);">
                    <span>{{ $product->category?->name ?? 'Atelier Collection' }}</span>
                    <span>{{ $isSoldOut ? 'ARCHIVED / SOLD OUT' : 'AVAILABLE' }}</span>
                </div>
                <h1 class="k71-heading text-3xl sm:text-5xl leading-[0.98]" style="color: var(--t-text);">{{ $product->title ?? $product->name }}</h1>
                <div class="flex items-baseline gap-3 pt-1">
                    <span id="k71-pdp-price" class="text-2xl font-mono tabular-nums" style="color: var(--t-text);">
                        {{ $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on request' }}
                    </span>
                    @if($hasDiscount)
                        <span class="text-sm font-mono line-through opacity-50 tabular-nums">₹{{ number_format($comparePaise / 100, 0) }}</span>
                        <span class="px-2 py-0.5 text-[10px] font-mono uppercase" style="background-color: var(--t-text); color: var(--t-bg);">-{{ $discountPct }}%</span>
                    @endif
                </div>
            </div>

            @if(!empty($product->description))
                <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ strip_tags((string) $product->description) }}</p>
            @endif

            @include('storefront.themes.pdp._purchase_form', ['ctaLabel' => 'Acquire Piece'])

            {{-- Clean Expandable Provenance & Specification Accordion (Native HTML <details> for 0-latency & offline safety) --}}
            @if(!empty($specs) || $processingDays > 0 || $returnDays > 0)
                <div class="border-t divide-y text-xs" style="border-color: var(--t-border);">
                    @if(!empty($specs))
                        <details open class="py-3 group">
                            <summary class="list-none w-full flex items-center justify-between uppercase tracking-[0.2em] text-[10px] font-mono cursor-pointer select-none" style="color: var(--t-text);">
                                <span>Silhouette Specifications</span>
                                <span class="text-xs">+ / —</span>
                            </summary>
                            <dl class="pt-3 space-y-1.5">
                                @foreach($specs as $k => $v)
                                    <div class="flex justify-between gap-4">
                                        <dt style="color: var(--t-muted);">{{ $k }}</dt>
                                        <dd class="font-mono text-right" style="color: var(--t-text);">{{ $v }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </details>
                    @endif
                    @if($processingDays > 0 || $returnDays > 0)
                        <details class="py-3 group">
                            <summary class="list-none w-full flex items-center justify-between uppercase tracking-[0.2em] text-[10px] font-mono cursor-pointer select-none" style="color: var(--t-text);">
                                <span>Atelier Dispatch & Care</span>
                                <span class="text-xs">+ / —</span>
                            </summary>
                            <div class="pt-3 space-y-1" style="color: var(--t-muted);">
                                @if($processingDays > 0)<p>Dispatched within {{ $processingDays }} business days.</p>@endif
                                @if($isReturnable && $returnDays > 0)<p>Eligible for {{ $returnDays }}-day return inspection.</p>@endif
                            </div>
                        </details>
                    @endif
                </div>
            @endif
        </div>
    </div>
</section>
