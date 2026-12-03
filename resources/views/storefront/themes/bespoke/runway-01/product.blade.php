<section data-pdp-layout="{{ $pdpArch }}" data-bespoke-pdp="form-lab-poster-split" class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
    <div class="grid grid-cols-1 lg:grid-cols-12 border-2" style="border-color: var(--t-text);">
        <div class="lg:col-span-7 border-b-2 lg:border-b-0 lg:border-r-2 p-4" style="border-color: var(--t-text);">
            <button type="button" id="k71-pdp-main-trigger" data-k71-lightbox-src="{{ $images->first() }}" data-k71-cursor-label="ZOOM" class="w-full aspect-[4/5] overflow-hidden block cursor-zoom-in">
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
        <div class="lg:col-span-5 p-6 sm:p-8 flex flex-col justify-between space-y-6" style="background-color: var(--t-surface);">
            <div class="space-y-3">
                <span class="text-[10px] font-mono uppercase tracking-widest" style="color: var(--t-accent);">FL // {{ $product->category?->name ?? 'OBJECT' }}</span>
                <h1 class="k71-heading text-3xl sm:text-5xl uppercase leading-none">{{ $product->title ?? $product->name }}</h1>
                <p id="k71-pdp-price" class="text-2xl font-mono font-bold">{{ $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on Request' }}</p>
                @if(!empty($product->description))<p class="text-sm" style="color: var(--t-muted);">{{ strip_tags((string) $product->description) }}</p>@endif
            </div>
            @include('storefront.themes.pdp._purchase_form', ['ctaLabel' => 'Add Form'])
        </div>
    </div>
</section>