<section data-pdp-layout="{{ $pdpArch }}" data-bespoke-pdp="telemetry-datasheet-lab" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
    <nav class="text-xs font-mono mb-5 flex items-center gap-2" style="color: var(--t-muted);">
        <a href="{{ $storeHomeUrl }}" class="hover:underline">Home</a><span>/</span>
        <a href="{{ $storeCollectionUrl }}" class="hover:underline">Catalog</a><span>/</span>
        <span style="color: var(--t-text);">{{ ($product->title ?? $product->name) }}</span>
    </nav>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 items-start">
        <div class="lg:col-span-7 border p-3 sm:p-4" style="background-color: var(--t-surface); border-color: var(--t-border);">
            <button type="button" id="k71-pdp-main-trigger" data-k71-lightbox-src="{{ $images->first() }}" class="w-full aspect-[4/3] overflow-hidden block cursor-zoom-in">
                <img id="k71-pdp-main-img" src="{{ $images->first() }}" alt="{{ ($product->title ?? $product->name) }}" class="w-full h-full object-cover">
            </button>
            @if($images->count() > 1)
    <div class="flex items-center gap-2.5 overflow-x-auto k71-no-scrollbar pt-2">
        @foreach($images as $imgUrl)
            <button type="button" data-src="{{ $imgUrl }}"
                    onclick="var m=document.getElementById('k71-pdp-main-img'),t=document.getElementById('k71-pdp-main-trigger');if(m){m.src=this.dataset.src;}if(t){t.setAttribute('data-k71-lightbox-src',this.dataset.src);}"
                    class="w-16 h-20 shrink-0 overflow-hidden border cursor-pointer hover:opacity-80"
                    style="border-color: var(--t-border);">
                <img src="{{ $imgUrl }}" alt="{{ ($product->title ?? $product->name) }}" class="w-full h-full object-cover">
            </button>
        @endforeach
    </div>
@endif
            <div class="mt-4 relative h-32 border overflow-hidden flex items-end p-3" style="background-color: var(--t-surface); border-color: var(--t-border);"><div data-k71-3d-stage="wind-tunnel-particles" class="absolute inset-0 opacity-75"></div><span class="relative z-10 text-[9px] font-mono uppercase" style="color: var(--t-accent);">AMBIENT 3D MATERIAL LIGHTING STAGE</span></div>
        </div>
        <div class="lg:col-span-5 lg:sticky lg:top-20 border p-5 sm:p-7" style="background-color: var(--t-surface); border-color: var(--t-border);">
            <div class="space-y-4">
    <div class="flex items-center justify-between gap-2 text-[10px] font-mono uppercase tracking-[0.2em]" style="color: var(--t-accent);">
        <span>{{ $product->category?->name ?? 'Aero Biomechanics' }}</span>
        <span>{{ $isSoldOut ? 'OUT OF STOCK' : 'IN STOCK' }}</span>
    </div>
    <h1 class="k71-heading text-2xl sm:text-4xl leading-tight" style="color: var(--t-text);">{{ ($product->title ?? $product->name) }}</h1>
    <div class="flex items-baseline gap-3">
        <span id="k71-pdp-price" class="text-2xl sm:text-3xl font-semibold tabular-nums" style="color: var(--t-text);">
            {{ $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on request' }}
        </span>
        @if($hasDiscount)
            <span class="text-sm line-through opacity-50 tabular-nums">₹{{ number_format($comparePaise / 100, 0) }}</span>
            <span class="px-2 py-0.5 text-[10px] font-bold uppercase" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">-{{ $discountPct }}%</span>
        @endif
    </div>
    @if(!empty($product->description))
        <p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ strip_tags((string) $product->description) }}</p>
    @endif

    @include('storefront.themes.pdp._purchase_form', ['ctaLabel' => 'Configure Pair'])

    @if(!empty($specs))
        <div class="pt-4 border-t space-y-2" style="border-color: var(--t-border);">
            <p class="text-[10px] font-mono uppercase tracking-[0.2em]" style="color: var(--t-muted);">Specifications</p>
            <dl class="divide-y text-xs" style="border-color: var(--t-border);">
                @foreach($specs as $k => $v)
                    <div class="py-1.5 flex items-center justify-between gap-3">
                        <dt style="color: var(--t-muted);">{{ $k }}</dt>
                        <dd class="font-medium text-right" style="color: var(--t-text);">{{ $v }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    @endif
</div>
        </div>
    </div>
</section>