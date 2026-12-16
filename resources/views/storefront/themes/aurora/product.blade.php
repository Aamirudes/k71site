@php
    $auService = app(\App\Services\Storefront\Themes\AuroraThemeService::class);
    $auPayload = $auService->buildPayload($vendor ?? null, $config ?? [], collect([$product]), false);
    $auSettings = $auPayload['settings'];
    $auAccent = $auSettings['accent_color'] ?? '#5E4B3C';

    $imgs = $product->images?->map(fn($i) => str_starts_with($i->path, 'http') || str_starts_with($i->path, '/') ? $i->path : asset('storage/' . $i->path))->values()->all() ?? [];
    if (empty($imgs)) {
        $imgs = ['/themes/odaline/demo/products/coat.webp'];
    }

    $variants = $product->variants ?? collect();
    $firstVariant = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
    $effectivePaise = ($firstVariant && $firstVariant->price_override > 0) ? $firstVariant->price_override : $product->base_price;

    $bagCount = auth()->check()
        ? \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : collect(session('guest_cart', []))->sum('quantity');
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/aurora/css/aurora.css') }}?v=2">

<div class="aurora-cloth-root" style="min-height:100dvh;--au-accent:{{ $auAccent }};">
    <header class="au-header">
        <a href="{{ $vendor->storefront_url }}" class="text-xs font-semibold uppercase tracking-widest text-stone-700 hover:text-black">← Collection</a>
        <div style="text-align:center;"><a href="{{ $vendor->storefront_url }}" class="au-brand-serif">{{ $auPayload['brand_name'] }}</a></div>
        <div class="flex justify-end">
            <button type="button" onclick="if(window.openK71Cart) window.openK71Cart(); else location.href='{{ route('cart.index') }}';"
                    class="px-3.5 py-2 rounded-full bg-[#141414] text-white text-xs font-semibold cursor-pointer">
                Bag ({{ $bagCount }})
            </button>
        </div>
    </header>

    {{-- Aurora Signature 2x2 Garment Grid + Sticky Right Purchase Card --}}
    <main x-data="{
        tab: 'details',
        variantId: '{{ $firstVariant?->id ?? '' }}',
        pricePaise: {{ (int) $effectivePaise }},
        qty: 1,
        adding: false,
        async addBag() {
            if (this.adding) return;
            this.adding = true;
            try {
                const res = await fetch('{{ route('cart.add') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({ product_id: {{ $product->id }}, variant_id: this.variantId || null, quantity: this.qty })
                });
                const d = await res.json();
                if (d && d.success) {
                    if (window.openK71Cart) window.openK71Cart();
                    else location.href = '{{ route('cart.index') }}';
                }
            } finally { this.adding = false; }
        }
    }" style="max-width:1360px;margin:0 auto;padding:36px 20px 72px;display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr));gap:44px;align-items:start;">

        {{-- 2x2 Apparel Photo Matrix --}}
        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;">
            @foreach($imgs as $idx => $url)
                <div style="background:var(--au-soft);border-radius:8px;aspect-ratio:3/4;overflow:hidden;border:1px solid var(--au-border);display:flex;align-items:center;justify-content:center;{{ count($imgs) === 1 ? 'grid-column:span 2;' : '' }}">
                    <img src="{{ $url }}" alt="{{ $product->title }} {{ $idx + 1 }}" style="width:100%;height:100%;object-fit:cover;">
                </div>
            @endforeach
        </div>

        {{-- Sticky Clean Boutique Buy Card --}}
        <div style="position:sticky;top:84px;background:#fff;border:1px solid var(--au-border);border-radius:12px;padding:30px;">
            <div class="text-[11px] font-semibold uppercase tracking-widest" style="color:var(--au-accent);">
                {{ $product->category?->name ?? 'Apparel' }}
            </div>
            <h1 style="font-family:var(--au-serif);font-size:clamp(1.9rem,3vw,2.7rem);line-height:1.08;margin:6px 0 0;">
                {{ $product->title }}
            </h1>

            <div class="flex items-baseline gap-3 mt-4 pb-5 border-b border-stone-200">
                <span class="text-2xl font-bold" x-text="'₹' + Number(pricePaise / 100).toLocaleString('en-IN')">₹{{ number_format($effectivePaise / 100, 0) }}</span>
                @if($product->compare_at_price && $product->compare_at_price > $effectivePaise)
                    <span class="text-sm text-stone-400 line-through">₹{{ number_format($product->compare_at_price / 100, 0) }}</span>
                @endif
            </div>

            @if($variants->isNotEmpty())
                <div class="mt-5">
                    <div class="text-xs font-bold uppercase tracking-wider text-stone-600 mb-2.5">Select Size</div>
                    <div class="flex flex-wrap gap-2">
                        @foreach($variants as $v)
                            @php
                                $vPrice = $v->price_override > 0 ? $v->price_override : $product->base_price;
                                $vLabel = collect([$v->size, $v->color, $v->title])->map(fn ($x) => trim((string) $x))->filter()->unique()->implode(' / ') ?: ($v->sku ?: 'Standard');
                            @endphp
                            <button type="button"
                                    @click="variantId = '{{ $v->id }}'; pricePaise = {{ (int) $vPrice }};"
                                    :class="variantId == '{{ $v->id }}' ? 'bg-[#141414] text-white border-[#141414]' : 'bg-white text-stone-800 border-stone-300 hover:border-stone-900'"
                                    class="px-4 py-2.5 rounded-full border text-xs font-semibold transition cursor-pointer">
                                {{ $vLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex items-center gap-3 mt-6">
                <div class="flex items-center border border-stone-300 rounded-full h-12 px-2">
                    <button type="button" @click="qty = Math.max(1, qty - 1)" class="w-8 h-8 text-base cursor-pointer">−</button>
                    <span x-text="qty" class="w-7 text-center text-sm font-semibold">1</span>
                    <button type="button" @click="qty = Math.min(10, qty + 1)" class="w-8 h-8 text-base cursor-pointer">+</button>
                </div>
                <button type="button" @click="addBag()"
                        class="flex-1 h-12 rounded-full bg-[#141414] text-white text-xs font-bold uppercase tracking-widest hover:opacity-90 transition cursor-pointer">
                    <span x-show="!adding">Add to Shopping Bag</span>
                    <span x-show="adding">Adding...</span>
                </button>
            </div>

            {{-- Garment Information Tabs --}}
            <div class="mt-7 pt-5 border-t border-stone-200">
                <div class="flex gap-5 text-xs font-bold uppercase tracking-wider border-b border-stone-200 pb-2.5">
                    <button type="button" @click="tab='details'" :class="tab==='details' ? 'text-[#141414] underline underline-offset-8' : 'text-stone-400'" class="cursor-pointer">Fabric &amp; Fit</button>
                    <button type="button" @click="tab='shipping'" :class="tab==='shipping' ? 'text-[#141414] underline underline-offset-8' : 'text-stone-400'" class="cursor-pointer">Shipping &amp; Returns</button>
                </div>
                <div class="pt-4 text-sm text-stone-600 leading-relaxed" x-show="tab==='details'">
                    {{ strip_tags((string) ($product->description ?: $product->short_description ?: 'Relaxed seasonal fit cut for effortless daily layering.')) }}
                </div>
                <div class="pt-4 text-sm text-stone-600 leading-relaxed" x-show="tab==='shipping'" style="display:none;">
                    Dispatched cleanly by {{ $vendor->shop_name }} with full order tracking and direct support.
                </div>
            </div>
        </div>
    </main>

    @if(($vendorProducts ?? collect())->isNotEmpty())
        <section style="max-width:1360px;margin:0 auto;padding:24px 20px 64px;border-top:1px solid var(--au-border);">
            <h2 style="font-family:var(--au-serif);font-size:28px;margin-bottom:20px;">You May Also Like</h2>
            <div class="au-grid-4">
                @foreach($vendorProducts as $vp)
                    @php
                        $vpImg = $vp->images?->first()?->path ? (str_starts_with($vp->images->first()->path, 'http') ? $vp->images->first()->path : asset('storage/' . $vp->images->first()->path)) : '/themes/odaline/demo/products/dress.webp';
                    @endphp
                    <article class="au-card">
                        <a href="{{ route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $vp->slug]) }}" class="au-card-media block">
                            <img src="{{ $vpImg }}" alt="{{ $vp->title }}" loading="lazy">
                        </a>
                        <div class="p-4">
                            <a href="{{ route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $vp->slug]) }}" class="text-sm font-medium text-[#141414] hover:underline">{{ $vp->title }}</a>
                            <div class="text-sm font-bold mt-1">₹{{ number_format($vp->base_price / 100, 0) }}</div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</div>
