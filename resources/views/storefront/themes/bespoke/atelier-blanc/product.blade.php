<section data-pdp-layout="{{ $pdpArch }}" data-bespoke-pdp="plinth-specimen-dossier" class="max-w-6xl mx-auto px-4 sm:px-8 lg:px-12 py-10 sm:py-16">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <div class="lg:col-span-6 p-6 sm:p-8 border" style="background-color: var(--t-surface); border-color: var(--t-border);">
            <button type="button" id="k71-pdp-main-trigger" data-k71-lightbox-src="{{ $images->first() }}" class="w-full aspect-square p-4 border block cursor-zoom-in" style="background-color: var(--t-bg); border-color: var(--t-border);">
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
        <div class="lg:col-span-6 space-y-6">
            <div class="border-b pb-5 space-y-2" style="border-color: var(--t-border);">
                <span class="text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--t-muted);">Specimen #{{ str_pad((string)($product->id ?? 1), 3, '0', STR_PAD_LEFT) }} · {{ $product->category?->name ?? 'Archive' }}</span>
                <h1 class="k71-heading text-3xl sm:text-5xl" style="color: var(--t-text);">{{ $product->title ?? $product->name }}</h1>
                <p id="k71-pdp-price" class="text-2xl font-mono pt-1" style="color: var(--t-text);">{{ $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on request' }}</p>
            </div>
            @if(!empty($product->description))<p class="text-sm leading-relaxed" style="color: var(--t-muted);">{{ strip_tags((string) $product->description) }}</p>@endif
            @include('storefront.themes.pdp._purchase_form', ['ctaLabel' => 'Acquire Object'])
            @if(!empty($specs))
                <div class="pt-4 border-t" style="border-color: var(--t-border);">
                    <p class="text-[10px] font-mono uppercase mb-2" style="color: var(--t-muted);">Material & Technical Notes</p>
                    <dl class="divide-y text-xs font-mono" style="border-color: var(--t-border);">
                        @foreach($specs as $k => $v)
                            <div class="py-2 flex justify-between gap-4"><dt style="color: var(--t-muted);">{{ $k }}</dt><dd style="color: var(--t-text);">{{ $v }}</dd></div>
                        @endforeach
                    </dl>
                </div>
            @endif
        </div>
    </div>
</section>