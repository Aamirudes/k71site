@php
    $tjService = app(\App\Services\Storefront\Themes\TheJealousThemeService::class);
    $tjPayload = $tjService->buildPayload($vendor ?? null, $config ?? [], collect([$product]), false);
    $tjSettings = $tjPayload['settings'];
    $defaultDark = ($tjSettings['default_mode'] ?? 'dark') !== 'light';

    $imgs = $product->images?->map(fn ($i) => str_starts_with($i->path, 'http') || str_starts_with($i->path, '/') ? $i->path : asset('storage/' . $i->path))->values()->all() ?? [];
    if (empty($imgs)) {
        $imgs = ['/themes/odaline/demo/products/blazer.webp'];
    }

    $variants = $product->variants ?? collect();
    $firstVariant = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
    $effectivePaise = ($firstVariant && $firstVariant->price_override > 0) ? $firstVariant->price_override : $product->base_price;
    $cmpPaise = (int) ($product->compare_at_price ?? 0);
    $hasSale = $cmpPaise > $effectivePaise;

    $bagCount = auth()->check()
        ? \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : collect(session('guest_cart', []))->sum('quantity');

    $coordinated = ($vendorProducts ?? $relatedProducts ?? collect())->where('id', '!=', $product->id)->take(4);
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/thejealous/css/thejealous.css') }}?v=2">

<div class="thejealous-root min-h-screen antialiased transition-colors duration-500"
     :class="darkMode ? 'is-dark bg-[#09090b] text-white' : 'is-light bg-[#f8f8fa] text-[#0e0e11]'"
     x-data="{
        darkMode: @js($defaultDark),
        activeImg: @js($imgs[0]),
        variantId: '{{ $firstVariant?->id ?? '' }}',
        pricePaise: {{ (int) $effectivePaise }},
        selectedSize: '{{ $firstVariant ? ($firstVariant->size ?: $firstVariant->title) : 'M' }}',
        qty: 1,
        adding: false,
        specOpen: 'craft',
        init() {
            const saved = localStorage.getItem('k71_thejealous_mode');
            if (saved === 'dark' || saved === 'light') this.darkMode = (saved === 'dark');
        },
        toggleTheme() {
            this.darkMode = !this.darkMode;
            localStorage.setItem('k71_thejealous_mode', this.darkMode ? 'dark' : 'light');
        },
        async addBag(buyNow = false) {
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
                    if (buyNow) window.location.href = '{{ route('checkout.index') }}';
                    else if (window.openK71Cart) window.openK71Cart();
                    else window.location.href = '{{ route('cart.index') }}';
                }
            } finally { this.adding = false; }
        }
     }">

    {{-- Top Architectural Header --}}
    <header class="sticky top-0 z-40 border-b backdrop-blur-xl py-3.5 transition-colors"
            :class="darkMode ? 'bg-[#09090b]/90 border-white/[0.10]' : 'bg-white/90 border-black/[0.10]'">
        <div class="max-w-[1500px] mx-auto px-5 sm:px-10 flex items-center justify-between">
            <a href="{{ $vendor->storefront_url }}" class="text-[11px] font-mono uppercase tracking-[0.2em] no-underline hover:opacity-75"
               :class="darkMode ? 'text-neutral-300' : 'text-neutral-700'">← 3D Atelier</a>

            <a href="{{ $vendor->storefront_url }}" class="text-xs sm:text-sm font-bold tracking-[0.3em] uppercase no-underline"
               :class="darkMode ? 'text-white' : 'text-black'">{{ $tjPayload['brand_name'] }}</a>

            <div class="flex items-center gap-3">
                <button type="button" @click="toggleTheme()"
                        class="w-9 h-9 rounded-full border flex items-center justify-center cursor-pointer"
                        :class="darkMode ? 'border-white/15 bg-white/5 text-white' : 'border-black/15 bg-black/5 text-black'"
                        aria-label="Toggle dark or light theme">
                    <span x-show="darkMode" class="text-xs">☾</span>
                    <span x-show="!darkMode" x-cloak class="text-xs">☀</span>
                </button>
                <button type="button" onclick="if(window.openK71Cart) window.openK71Cart(); else location.href='{{ route('cart.index') }}';"
                        class="px-4 py-2 rounded-full text-[10px] font-extrabold tracking-[0.18em] uppercase cursor-pointer"
                        :class="darkMode ? 'bg-white text-black' : 'bg-black text-white'">
                    BAG ({{ $bagCount }})
                </button>
            </div>
        </div>
    </header>

    <main class="max-w-[1440px] mx-auto px-5 sm:px-10 py-10 sm:py-14">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-start">

            {{-- Left Visual Studio Showcase --}}
            <div class="lg:col-span-7 space-y-4">
                <div class="tj-pdp-media">
                    <img :src="activeImg" src="{{ $imgs[0] }}" alt="{{ $product->title }}">
                    <span class="absolute top-4 left-4 px-3 py-1 rounded-full text-[9px] font-mono uppercase tracking-[0.22em] backdrop-blur-md"
                          :class="darkMode ? 'bg-black/65 text-white border border-white/15' : 'bg-white/85 text-black border border-black/15'">
                        {{ $product->sku ?: 'ATELIER ARCHIVE' }}
                    </span>
                </div>

                @if(count($imgs) > 1)
                    <div class="grid grid-cols-4 gap-3">
                        @foreach($imgs as $thumb)
                            <button type="button" @click="activeImg = @js($thumb)"
                                    class="aspect-[3/4] rounded-2xl overflow-hidden border-2 cursor-pointer transition-all"
                                    :class="activeImg === @js($thumb)
                                        ? (darkMode ? 'border-white' : 'border-black')
                                        : (darkMode ? 'border-white/10 opacity-70' : 'border-black/10 opacity-75')">
                                <img src="{{ $thumb }}" alt="" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Right Obsidian Architect Configurator --}}
            <div class="lg:col-span-5 lg:sticky lg:top-24 rounded-3xl border p-6 sm:p-8 space-y-6"
                 :class="darkMode ? 'bg-[#0e0e12] border-white/[0.10]' : 'bg-white border-black/[0.10] shadow-sm'">

                <div class="space-y-2 border-b pb-5" :class="darkMode ? 'border-white/[0.08]' : 'border-black/[0.08]'">
                    <div class="text-[10px] font-mono uppercase tracking-[0.25em] opacity-60">
                        {{ $product->category?->name ?? 'Sculptural Garment' }}
                    </div>
                    <h1 class="text-2xl sm:text-4xl font-extrabold uppercase leading-tight">{{ $product->title }}</h1>

                    <div class="flex items-baseline gap-3 pt-1">
                        <span class="text-2xl font-mono font-bold"
                              x-text="'₹' + Math.round(pricePaise / 100).toLocaleString('en-IN')">
                            ₹{{ number_format($effectivePaise / 100, 0) }}
                        </span>
                        @if($hasSale)
                            <span class="text-sm font-mono line-through opacity-50">₹{{ number_format($cmpPaise / 100, 0) }}</span>
                        @endif
                    </div>
                </div>

                @if($variants->isNotEmpty())
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between text-[10px] font-mono uppercase tracking-[0.2em]">
                            <span class="opacity-60">Tailored Size</span>
                            <span class="font-bold" x-text="selectedSize"></span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @foreach($variants as $v)
                                @php $lbl = trim((string) ($v->size ?: $v->title ?: 'M')); @endphp
                                <button type="button"
                                        @click="variantId = '{{ $v->id }}'; selectedSize = @js($lbl); pricePaise = {{ (int) ($v->price_override > 0 ? $v->price_override : $product->base_price) }};"
                                        class="px-5 py-2.5 rounded-full text-xs font-mono font-bold border transition-all cursor-pointer"
                                        :class="variantId == '{{ $v->id }}'
                                            ? (darkMode ? 'bg-white text-black border-white' : 'bg-black text-white border-black')
                                            : (darkMode ? 'border-white/20 text-neutral-300 hover:border-white/45' : 'border-black/20 text-neutral-700 hover:border-black/45')"
                                        @if((int) $v->stock <= 0) disabled style="opacity:0.35;text-decoration:line-through;" @endif>
                                    {{ $lbl }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="flex items-center gap-3">
                    <div class="inline-flex items-center border rounded-full h-12 px-3 gap-4 font-mono text-sm font-bold"
                         :class="darkMode ? 'border-white/20' : 'border-black/20'">
                        <button type="button" @click="if(qty > 1) qty--" class="bg-transparent border-0 text-inherit cursor-pointer text-lg">−</button>
                        <span x-text="qty">1</span>
                        <button type="button" @click="qty++" class="bg-transparent border-0 text-inherit cursor-pointer text-lg">+</button>
                    </div>

                    <button type="button" @click="addBag(true)" :disabled="adding"
                            class="flex-1 h-12 rounded-full text-xs font-extrabold tracking-[0.2em] uppercase cursor-pointer transition-all"
                            :class="darkMode ? 'bg-white text-black hover:bg-neutral-200' : 'bg-black text-white hover:bg-neutral-800'">
                        ⚡ BUY NOW
                    </button>
                </div>

                <button type="button" @click="addBag(false)" :disabled="adding"
                        class="w-full h-12 rounded-full text-xs font-bold tracking-[0.2em] uppercase border cursor-pointer transition-all"
                        :class="darkMode ? 'border-white/25 text-white hover:bg-white/10' : 'border-black/25 text-black hover:bg-black/5'">
                    <span x-text="adding ? 'Adding to Atelier Bag...' : '+ Add to Bag'">+ Add to Bag</span>
                </button>

                @if(!empty($product->description))
                    <div class="pt-4 border-t text-xs sm:text-sm leading-relaxed opacity-80"
                         :class="darkMode ? 'border-white/[0.08]' : 'border-black/[0.08]'">
                        {!! nl2br(e($product->description)) !!}
                    </div>
                @endif

                <div class="pt-4 border-t space-y-2 text-[10px] font-mono uppercase tracking-wider opacity-70"
                     :class="darkMode ? 'border-white/[0.08]' : 'border-black/[0.08]'">
                    <div>&bull; Architectural Monochrome Construction</div>
                    <div>&bull; Dispatched Directly by {{ $tjPayload['brand_name'] }}</div>
                </div>
            </div>
        </div>

        {{-- Coordinated Pieces --}}
        @if($coordinated->isNotEmpty())
            <section class="mt-20 pt-12 border-t" :class="darkMode ? 'border-white/[0.08]' : 'border-black/[0.08]'">
                <h2 class="text-2xl sm:text-3xl font-extrabold uppercase tracking-tight mb-8">Coordinated Atelier Pieces</h2>
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach($coordinated as $rel)
                        @php
                            $rImg = $rel->images?->first()?->path;
                            $rSrc = $rImg ? (str_starts_with($rImg, 'http') || str_starts_with($rImg, '/') ? $rImg : asset('storage/' . $rImg)) : '/themes/odaline/demo/products/blazer.webp';
                        @endphp
                        <a href="{{ route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $rel->slug]) }}"
                           class="rounded-3xl border overflow-hidden no-underline block transition-transform hover:-translate-y-1"
                           :class="darkMode ? 'bg-[#0e0e12] border-white/[0.08] text-white' : 'bg-white border-black/[0.08] text-black shadow-sm'">
                            <div class="aspect-[3/4] overflow-hidden bg-neutral-900">
                                <img src="{{ $rSrc }}" alt="{{ $rel->title }}" class="w-full h-full object-cover" loading="lazy">
                            </div>
                            <div class="p-4">
                                <div class="text-xs font-bold uppercase truncate">{{ $rel->title }}</div>
                                <div class="text-xs font-mono opacity-75 mt-1">₹{{ number_format($rel->base_price / 100, 0) }}</div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </main>
</div>
