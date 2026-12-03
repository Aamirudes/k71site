<section data-pdp-layout="{{ $pdpArch }}" data-bespoke-pdp="form-lab-poster-sheet" class="max-w-7xl mx-auto px-4 sm:px-6 py-10">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-7 border-2 overflow-hidden" style="border-color: var(--t-text);">
            <button type="button" id="k71-pdp-main-trigger" data-k71-lightbox-src="{{ $images->first() }}" class="w-full aspect-[4/5] block cursor-zoom-in">
                <img id="k71-pdp-main-img" src="{{ $images->first() }}" alt="{{ $product->title }}" class="w-full h-full object-cover">
            </button>
        </div>
        <div class="lg:col-span-5 border-2 p-6 space-y-5" style="background-color: var(--t-surface); border-color: var(--t-text);">
            <span class="px-2 py-0.5 text-[10px] font-mono uppercase" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">{{ $product->category?->name ?? 'LAB OBJECT' }}</span>
            <h1 class="k71-heading text-4xl sm:text-5xl uppercase leading-none">{{ $product->title }}</h1>
            <p id="k71-pdp-price" class="text-2xl font-mono font-bold">{{ $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on Request' }}</p>
            @if(!empty($product->description))<p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ strip_tags((string) $product->description) }}</p>@endif
            @include('storefront.themes.pdp._purchase_form', ['ctaLabel' => 'ACQUIRE UNIT →', 'ctaClass' => '!rounded-none font-mono uppercase', 'variantBtnClass' => '!rounded-none', 'qtyBoxClass' => '!rounded-none'])
        </div>
    </div>

    @if(isset($images) && $images->count() > 1)
        <div class="pt-6 border-t" style="border-color: var(--t-border);">
            <p class="text-[10px] font-mono uppercase tracking-[0.2em] mb-3" style="color: var(--t-muted);">Additional Views</p>
            <div class="flex flex-wrap gap-3">
                @foreach($images as $vIdx => $imgUrl)
                    <button type="button" data-k71-thumb-src="{{ $imgUrl }}" class="k71-pdp-thumb w-16 h-16 sm:w-20 sm:h-20 border overflow-hidden cursor-pointer hover:opacity-80" style="border-color: var(--t-border);">
                        <img src="{{ $imgUrl }}" alt="{{ $product->title }} view {{ $vIdx + 1 }}" class="w-full h-full object-cover">
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    @if(isset($reviews) && $reviews->isNotEmpty())
        <div class="pt-8 border-t space-y-4" style="border-color: var(--t-border);">
            <h2 class="k71-heading text-xl sm:text-2xl">Verified Reviews ({{ $reviews->count() }} · Avg {{ $avgRating }}/5)</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($reviews->take(3) as $rev)
                    <div class="p-4 border text-xs space-y-1.5" style="background-color: var(--t-surface); border-color: var(--t-border);">
                        <span class="font-mono text-[10px]" style="color: var(--t-accent);">{{ $rev->rating }} / 5 STARS</span>
                        <p class="leading-relaxed" style="color: var(--t-text);">{{ $rev->comment }}</p>
                        <p class="font-mono text-[10px]" style="color: var(--t-muted);">{{ $rev->user?->name ?? 'Verified Client' }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if(isset($relatedProducts) && $relatedProducts->isNotEmpty())
        <div class="pt-8 border-t space-y-5" style="border-color: var(--t-border);">
            <h2 class="k71-heading text-xl sm:text-2xl">Related Works</h2>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach($relatedProducts->take(4) as $rel)
                    @include('storefront.themes.bespoke.' . ($manifest['id'] ?? 'noir-atelier') . '.card', ['product' => $rel])
                @endforeach
            </div>
        </div>
    @endif
</section>
