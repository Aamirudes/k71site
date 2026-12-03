<section data-pdp-layout="{{ $pdpArch }}" data-bespoke-pdp="studio-quad-mosaic-pdp" class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-7 grid grid-cols-2 gap-3">
            <button type="button" id="k71-pdp-main-trigger" data-k71-lightbox-src="{{ $images->first() }}" class="col-span-2 aspect-[4/3] rounded-lg overflow-hidden border block cursor-zoom-in" style="border-color: var(--t-border);">
                <img id="k71-pdp-main-img" src="{{ $images->first() }}" alt="{{ $product->title ?? $product->name }}" class="w-full h-full object-cover">
            </button>
            @foreach($images->skip(1)->take(2) as $ex)
                <div class="aspect-square rounded-lg overflow-hidden border" style="border-color: var(--t-border);"><img src="{{ $ex }}" alt="{{ $product->title ?? $product->name }}" class="w-full h-full object-cover"></div>
            @endforeach
        </div>
        <div class="lg:col-span-5 lg:sticky lg:top-20 border rounded-xl p-6 space-y-4" style="background-color: var(--t-surface); border-color: var(--t-border);">
            <span class="text-[10px] font-mono uppercase" style="color: var(--t-accent);">{{ $product->category?->name ?? 'Studio' }}</span>
            <h1 class="k71-heading text-3xl">{{ $product->title ?? $product->name }}</h1>
            <p id="k71-pdp-price" class="text-2xl font-bold">{{ $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on Request' }}</p>
            @if(!empty($product->description))<p class="text-sm" style="color: var(--t-muted);">{{ strip_tags((string) $product->description) }}</p>@endif
            @include('storefront.themes.pdp._purchase_form', ['ctaLabel' => 'Add to Bag'])
        </div>
    </div>
</section>