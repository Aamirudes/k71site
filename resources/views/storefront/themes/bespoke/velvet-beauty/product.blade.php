<section data-pdp-layout="{{ $pdpArch }}" data-bespoke-pdp="velvet-editorial-gift-pdp" class="max-w-7xl mx-auto px-4 sm:px-6 py-10">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <div class="lg:col-span-6 space-y-3">
            <button type="button" id="k71-pdp-main-trigger" data-k71-lightbox-src="{{ $images->first() }}" class="w-full aspect-[4/5] rounded-2xl overflow-hidden border block cursor-zoom-in" style="border-color: var(--t-border);">
                <img id="k71-pdp-main-img" src="{{ $images->first() }}" alt="{{ $product->title ?? $product->name }}" class="w-full h-full object-cover">
            </button>
            @if($images->count() > 1)
    <div class="flex items-center gap-2.5 overflow-x-auto k71-no-scrollbar pt-2">
        @foreach($images as $imgUrl)
            <button type="button" data-src="{{ $imgUrl }}"
                    onclick="var m=document.getElementById('k71-pdp-main-img'),t=document.getElementById('k71-pdp-main-trigger');if(m){m.src=this.dataset.src;}if(t){t.setAttribute('data-k71-lightbox-src',this.dataset.src);}"
                    class="w-16 h-20 shrink-0 overflow-hidden border cursor-pointer hover:opacity-75 transition" style="border-color: var(--t-border);">
                <img src="{{ $imgUrl }}" alt="{{ $product->title ?? $product->name }}" class="w-full h-full object-cover">
            </button>
        @endforeach
    </div>
@endif
        </div>
        <div class="lg:col-span-6 rounded-2xl border p-6 sm:p-8 space-y-5" style="background-color: var(--t-surface); border-color: var(--t-border);">
            <span class="text-[10px] uppercase tracking-[0.22em]" style="color: var(--t-accent);">{{ $product->category?->name ?? 'Boutique Edition' }}</span>
            <h1 class="k71-heading text-3xl sm:text-5xl">{{ $product->title ?? $product->name }}</h1>
            <p id="k71-pdp-price" class="text-2xl font-medium">{{ $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on Request' }}</p>
            @if(!empty($product->description))<p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ strip_tags((string) $product->description) }}</p>@endif
            @include('storefront.themes.pdp._purchase_form', ['ctaLabel' => 'Add to Bag'])
            @if(!empty($specs))
                <details class="pt-4 border-t text-xs" style="border-color: var(--t-border);">
                    <summary class="cursor-pointer uppercase tracking-widest text-[10px] font-mono">Formulation & Details</summary>
                    <dl class="pt-3 space-y-1.5">
                        @foreach($specs as $k => $v)
                            <div class="flex justify-between gap-4"><dt style="color: var(--t-muted);">{{ $k }}</dt><dd>{{ $v }}</dd></div>
                        @endforeach
                    </dl>
                </details>
            @endif
        </div>
    </div>
</section>