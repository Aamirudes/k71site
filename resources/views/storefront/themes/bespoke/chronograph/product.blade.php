<section data-pdp-layout="{{ $pdpArch }}" data-bespoke-pdp="chrome-spec-datasheet" class="max-w-7xl mx-auto px-4 sm:px-6 py-10">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-7 border p-4" style="background-color: var(--t-surface); border-color: var(--t-border);">
            <button type="button" id="k71-pdp-main-trigger" data-k71-lightbox-src="{{ $images->first() }}" class="w-full aspect-square overflow-hidden block cursor-zoom-in">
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
        <div class="lg:col-span-5 lg:sticky lg:top-20 border p-6 space-y-5" style="background-color: var(--t-surface); border-color: var(--t-border);">
            <span class="text-[10px] font-mono uppercase tracking-[0.2em]" style="color: var(--t-accent);">{{ $product->category?->name ?? 'Instrument' }}</span>
            <h1 class="k71-heading text-3xl sm:text-4xl">{{ $product->title ?? $product->name }}</h1>
            <p id="k71-pdp-price" class="text-2xl font-mono font-bold">{{ $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on Request' }}</p>
            @if(!empty($product->description))<p class="text-sm" style="color: var(--t-muted);">{{ strip_tags((string) $product->description) }}</p>@endif
            @include('storefront.themes.pdp._purchase_form', ['ctaLabel' => 'Acquire Edition'])
            @if(!empty($specs))
                <dl class="pt-4 border-t divide-y text-xs font-mono" style="border-color: var(--t-border);">
                    @foreach($specs as $k => $v)
                        <div class="py-1.5 flex justify-between gap-4"><dt style="color: var(--t-muted);">{{ $k }}</dt><dd>{{ $v }}</dd></div>
                    @endforeach
                </dl>
            @endif
        </div>
    </div>
</section>