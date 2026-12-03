<section data-pdp-layout="{{ $pdpArch }}" data-bespoke-pdp="prism-quad-pdp" class="max-w-7xl mx-auto px-4 sm:px-6 py-10">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-7 grid grid-cols-2 gap-3">
            <button type="button" id="k71-pdp-main-trigger" data-k71-lightbox-src="{{ $images->first() }}" class="col-span-2 aspect-[4/3] rounded-3xl overflow-hidden border block cursor-zoom-in" style="border-color: var(--t-border);"><img id="k71-pdp-main-img" src="{{ $images->first() }}" alt="{{ $product->title ?? $product->name }}" class="w-full h-full object-cover"></button>
            @foreach($images->skip(1)->take(2) as $ex)<div class="aspect-square rounded-2xl overflow-hidden border" style="border-color: var(--t-border);"><img src="{{ $ex }}" alt="{{ $product->title ?? $product->name }}" class="w-full h-full object-cover"></div>@endforeach
        </div>
        <div class="lg:col-span-5 rounded-3xl border p-6 space-y-5 backdrop-blur-xl" style="background-color: color-mix(in srgb, var(--t-surface) 88%, transparent); border-color: var(--t-border);">
            <h1 class="k71-heading text-3xl sm:text-4xl">{{ $product->title ?? $product->name }}</h1>
            <p id="k71-pdp-price" class="text-2xl font-semibold">{{ $pricePaise > 0 ? '₹' . number_format($pricePaise / 100, 0) : 'Price on Request' }}</p>
            @if(!empty($product->description))<p class="text-sm" style="color: var(--t-muted);">{{ strip_tags((string) $product->description) }}</p>@endif
            @include('storefront.themes.pdp._purchase_form', ['ctaLabel' => 'Acquire Edition'])
        </div>
    </div>
</section>