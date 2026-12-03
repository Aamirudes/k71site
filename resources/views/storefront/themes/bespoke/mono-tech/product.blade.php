<section data-pdp-layout="{{ $pdpArch }}" data-bespoke-pdp="monochrome-grid-pdp" class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-px bg-black border border-black">
        <div class="lg:col-span-7 bg-white p-4">
            <button type="button" id="k71-pdp-main-trigger" data-k71-lightbox-src="{{ $images->first() }}" class="w-full aspect-square overflow-hidden block cursor-zoom-in">
                <img id="k71-pdp-main-img" src="{{ $images->first() }}" alt="{{ $product->title ?? $product->name }}" class="w-full h-full object-cover grayscale contrast-125">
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
        <div class="lg:col-span-5 bg-white text-black p-6 sm:p-8 space-y-5">
            <h1 class="k71-heading text-3xl sm:text-4xl uppercase">{{ $product->title ?? $product->name }}</h1>
            <p id="k71-pdp-price" class="text-2xl font-mono font-bold">{{ $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on Request' }}</p>
            @if(!empty($product->description))<p class="text-sm leading-relaxed text-neutral-600">{{ strip_tags((string) $product->description) }}</p>@endif
            @include('storefront.themes.pdp._purchase_form', ['ctaLabel' => 'Acquire Object'])
        </div>
    </div>
</section>