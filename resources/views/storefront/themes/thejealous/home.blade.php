@php
    $tjService = app(\App\Services\Storefront\Themes\TheJealousThemeService::class);
    $tjPayload = $tjService->buildPayload($vendor ?? null, $config ?? [], $products ?? null, $forceDemo ?? false);
    $tjSettings = $tjPayload['settings'];
    $tjCatalog = $tjPayload['catalog'];
    $tjDefaultCombo = $tjPayload['default_combo'];
    $defaultDark = ($tjSettings['default_mode'] ?? 'dark') !== 'light';

    $bagCount = 0;
    if (auth()->check()) {
        $bagCount = \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity');
    } elseif (session()->has('guest_cart')) {
        $bagCount = collect(session('guest_cart', []))->sum('quantity');
    }
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/thejealous/css/thejealous.css') }}?v=2">

<script src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>

<div class="thejealous-root min-h-screen antialiased relative transition-colors duration-500"
     :class="darkMode ? 'is-dark bg-[#09090b] text-white' : 'is-light bg-[#f8f8fa] text-[#0e0e11]'"
     x-data="{
        darkMode: @js($defaultDark),
        isScrolled: false,
        catalog: @js($tjCatalog),
        selectedCategory: 'all',
        appliedSlots: @js($tjDefaultCombo),
        detailModalOpen: false,
        activeDetailProduct: null,
        detailSelectedSize: 'M',
        isDetailAdding: false,
        isBuyingCombo: false,
        toast: { show: false, message: '' },

        init() {
            const saved = localStorage.getItem('k71_thejealous_mode');
            if (saved === 'dark' || saved === 'light') {
                this.darkMode = (saved === 'dark');
            }
            window.getThejealousAppliedSlots = () => this.appliedSlots;
            window.openHangerProductPopup = (slot) => this.openDetailBySlot(slot);
            window.addEventListener('scroll', () => { this.isScrolled = window.scrollY > 36; }, { passive: true });
            setTimeout(() => {
                if (window.updateMannequinSlots) window.updateMannequinSlots(this.appliedSlots);
                if (window.set3DTheme) window.set3DTheme(this.darkMode);
            }, 120);
        },

        toggleTheme() {
            this.darkMode = !this.darkMode;
            localStorage.setItem('k71_thejealous_mode', this.darkMode ? 'dark' : 'light');
            if (window.set3DTheme) window.set3DTheme(this.darkMode);
        },

        showToast(msg) {
            this.toast.message = msg;
            this.toast.show = true;
            setTimeout(() => { this.toast.show = false; }, 3000);
        },

        get filteredCatalog() {
            if (this.selectedCategory === 'all') return this.catalog;
            return this.catalog.filter(p => p.slot === this.selectedCategory);
        },

        get assembledPieces() {
            const list = [];
            ['outerwear', 'top', 'bottom', 'footwear'].forEach(k => {
                if (this.appliedSlots[k]) list.push(this.appliedSlots[k]);
            });
            return list;
        },

        get assembledTotal() {
            return this.assembledPieces.reduce((sum, p) => sum + Number(p.price || 0), 0);
        },

        applySingleProduct(prod, scrollTop = true) {
            const slotKey = prod.slot || 'top';
            this.appliedSlots[slotKey] = { ...prod, selectedSize: prod.defaultSize || 'M' };
            if (slotKey === 'outerwear') this.appliedSlots.top = null;
            if (slotKey === 'top') this.appliedSlots.outerwear = null;
            if (window.updateMannequinSlots) window.updateMannequinSlots(this.appliedSlots);
            this.showToast('Hung ' + prod.title + ' on 3D Valet Rack');
            if (scrollTop) window.scrollTo({ top: 0, behavior: 'smooth' });
        },

        openDetail(prod) {
            if (!prod) return;
            this.activeDetailProduct = prod;
            this.detailSelectedSize = prod.selectedSize || prod.defaultSize || 'M';
            this.detailModalOpen = true;
        },

        openDetailBySlot(slot) {
            let piece = null;
            if (slot === 'top' || slot === 'outerwear') {
                piece = this.appliedSlots.outerwear || this.appliedSlots.top;
            } else {
                piece = this.appliedSlots[slot];
            }
            if (!piece && this.catalog.length > 0) piece = this.catalog[0];
            if (piece) this.openDetail(piece);
        },

        async executeDetailPurchase(buyNow = false) {
            const prod = this.activeDetailProduct;
            if (!prod || this.isDetailAdding) return;
            if (!prod.numeric_id) {
                this.showToast('Demo piece (' + this.detailSelectedSize + ') queued in Atelier showcase');
                this.detailModalOpen = false;
                return;
            }
            this.isDetailAdding = true;
            try {
                const variantId = (prod.variantsMap && prod.variantsMap[this.detailSelectedSize])
                    ? prod.variantsMap[this.detailSelectedSize]
                    : (prod.firstVariantId || null);
                const res = await fetch('{{ route('cart.add') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({ product_id: prod.numeric_id, variant_id: variantId, quantity: 1 })
                });
                const d = await res.json();
                if (d && d.success) {
                    this.detailModalOpen = false;
                    if (buyNow) window.location.href = '{{ route('checkout.index') }}';
                    else if (typeof window.openK71Cart === 'function') window.openK71Cart();
                    else window.location.href = '{{ route('cart.index') }}';
                }
            } finally { this.isDetailAdding = false; }
        },

        async buyAssembledCombo() {
            const items = this.assembledPieces;
            if (!items.length || this.isBuyingCombo) return;
            const realItems = items.filter(p => !!p.numeric_id);
            if (!realItems.length) {
                this.showToast('Demo Capsule Total: ₹' + Number(this.assembledTotal).toLocaleString('en-IN'));
                return;
            }
            this.isBuyingCombo = true;
            try {
                for (const piece of realItems) {
                    const sz = piece.selectedSize || piece.defaultSize || 'M';
                    const vId = (piece.variantsMap && piece.variantsMap[sz]) ? piece.variantsMap[sz] : (piece.firstVariantId || null);
                    await fetch('{{ route('cart.add') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' },
                        body: JSON.stringify({ product_id: piece.numeric_id, variant_id: vId, quantity: 1 })
                    });
                }
                if (typeof window.openK71Cart === 'function') window.openK71Cart();
                else window.location.href = '{{ route('cart.index') }}';
            } finally { this.isBuyingCombo = false; }
        }
     }">

    {{-- Fixed Frosted Atelier Navbar --}}
    <header class="tj-header tj-hardware">
        <div class="max-w-[1500px] mx-auto px-5 sm:px-10 flex items-center justify-between">
            <a href="#model-hero" class="group flex items-center gap-2 no-underline">
                <span class="text-xs sm:text-sm font-bold tracking-[0.3em] uppercase transition-all duration-300"
                      :class="darkMode ? 'text-white' : 'text-neutral-900'">
                    {{ $tjPayload['brand_name'] }}
                </span>
                <span class="hidden sm:inline text-[9px] tracking-[0.2em] font-mono"
                      :class="darkMode ? 'text-neutral-400' : 'text-neutral-600'">&bull; {{ $tjSettings['subtitle_tag'] }}</span>
            </a>

            <nav class="hidden md:flex items-center gap-8 text-[11px] font-semibold tracking-[0.2em] uppercase">
                <a href="#model-hero" class="no-underline transition-opacity hover:opacity-70" :class="darkMode ? 'text-white' : 'text-neutral-900'">3D Studio</a>
                <a href="#products" class="no-underline transition-opacity hover:opacity-70" :class="darkMode ? 'text-white' : 'text-neutral-900'">Products</a>
                <a href="#tj-manifesto" class="no-underline transition-opacity hover:opacity-70" :class="darkMode ? 'text-white' : 'text-neutral-900'">Atelier</a>
            </nav>

            <div class="flex items-center gap-2.5 sm:gap-3.5">
                <button type="button" @click="toggleTheme()"
                        class="w-9 h-9 rounded-full border flex items-center justify-center cursor-pointer transition-all"
                        :class="darkMode ? 'border-white/15 bg-white/5 text-white hover:bg-white/15' : 'border-black/15 bg-black/5 text-black hover:bg-black/10'"
                        aria-label="Toggle Light/Dark Studio">
                    <span x-show="darkMode" class="text-xs">☾</span>
                    <span x-show="!darkMode" x-cloak class="text-xs">☀</span>
                </button>

                <button type="button"
                        onclick="if(window.openK71Cart) window.openK71Cart(); else location.href='{{ route('cart.index') }}';"
                        class="text-[11px] font-bold tracking-[0.18em] uppercase cursor-pointer bg-transparent border-0 px-2 py-1 whitespace-nowrap"
                        :class="darkMode ? 'text-white' : 'text-neutral-900'">
                    BAG ({{ $bagCount }})
                </button>

                <button type="button"
                        @click="buyAssembledCombo()"
                        class="px-4 sm:px-5 py-2 rounded-full text-[10px] sm:text-[11px] font-extrabold tracking-[0.18em] uppercase cursor-pointer transition-all"
                        :class="darkMode ? 'bg-white text-black hover:bg-neutral-200' : 'bg-black text-white hover:bg-neutral-800'">
                    Checkout
                </button>
            </div>
        </div>
    </header>

    {{-- Full-Viewport 3D Atelier Valet Hero --}}
    <section id="model-hero"
             class="tj-hero"
             :class="darkMode ? 'bg-[#09090b]' : 'bg-[#f4f4f7]'">

        <div class="absolute inset-0 pointer-events-none transition-opacity duration-500"
             :class="darkMode ? 'ambient-model-glow-dark' : 'ambient-model-glow-light'"></div>

        <div id="three-hero-viewport" class="cursor-grab active:cursor-grabbing"></div>

        {{-- Rotation Arrows --}}
        <button type="button" onclick="if(window.rotateHeroStand) window.rotateHeroStand(-0.35);"
                class="absolute left-4 top-1/2 -translate-y-1/2 z-20 w-9 h-9 sm:w-10 sm:h-10 rounded-full border shadow-xl flex items-center justify-center transition-all hover:scale-110 active:scale-95 cursor-pointer backdrop-blur-md"
                :class="darkMode ? 'bg-black/60 text-white border-white/20 hover:bg-black/80' : 'bg-white/80 text-black border-black/20 hover:bg-white'"
                aria-label="Rotate Stand Left">&larr;</button>

        <button type="button" onclick="if(window.rotateHeroStand) window.rotateHeroStand(0.35);"
                class="absolute right-4 top-1/2 -translate-y-1/2 z-20 w-9 h-9 sm:w-10 sm:h-10 rounded-full border shadow-xl flex items-center justify-center transition-all hover:scale-110 active:scale-95 cursor-pointer backdrop-blur-md"
                :class="darkMode ? 'bg-black/60 text-white border-white/20 hover:bg-black/80' : 'bg-white/80 text-black border-black/20 hover:bg-white'"
                aria-label="Rotate Stand Right">&rarr;</button>

        {{-- Left Architectural Hotspots --}}
        <div class="absolute top-20 sm:top-24 left-4 sm:left-8 z-20 flex flex-col items-start gap-1.5 pointer-events-auto">
            <button type="button" onclick="if(window.focusAtelierHotspot) window.focusAtelierHotspot('collar');"
                    class="w-fit px-3 py-1.5 rounded-full text-[9px] font-mono uppercase tracking-[0.22em] border backdrop-blur-xl flex items-center gap-2 transition-all hover:scale-[1.03] cursor-pointer"
                    :class="darkMode ? 'bg-black/50 text-neutral-300 border-white/10 hover:border-white/35 hover:text-white' : 'bg-white/75 text-neutral-700 border-black/10 hover:border-black/30 hover:text-black'">
                <span class="w-1.5 h-1.5 rounded-full" :class="darkMode ? 'bg-neutral-300' : 'bg-neutral-800'"></span>
                <span class="opacity-45 text-[8px]">01</span>
                <span>Collar</span>
            </button>

            <button type="button" onclick="if(window.focusAtelierHotspot) window.focusAtelierHotspot('waist');"
                    class="w-fit px-3 py-1.5 rounded-full text-[9px] font-mono uppercase tracking-[0.22em] border backdrop-blur-xl flex items-center gap-2 transition-all hover:scale-[1.03] cursor-pointer"
                    :class="darkMode ? 'bg-black/50 text-neutral-300 border-white/10 hover:border-white/35 hover:text-white' : 'bg-white/75 text-neutral-700 border-black/10 hover:border-black/30 hover:text-black'">
                <span class="w-1.5 h-1.5 rounded-full" :class="darkMode ? 'bg-neutral-300' : 'bg-neutral-800'"></span>
                <span class="opacity-45 text-[8px]">02</span>
                <span>Trousers</span>
            </button>

            <button type="button" onclick="if(window.focusAtelierHotspot) window.focusAtelierHotspot('footwear');"
                    class="w-fit px-3 py-1.5 rounded-full text-[9px] font-mono uppercase tracking-[0.22em] border backdrop-blur-xl flex items-center gap-2 transition-all hover:scale-[1.03] cursor-pointer"
                    :class="darkMode ? 'bg-black/50 text-neutral-300 border-white/10 hover:border-white/35 hover:text-white' : 'bg-white/75 text-neutral-700 border-black/10 hover:border-black/30 hover:text-black'">
                <span class="w-1.5 h-1.5 rounded-full" :class="darkMode ? 'bg-neutral-300' : 'bg-neutral-800'"></span>
                <span class="opacity-45 text-[8px]">03</span>
                <span>Shoes</span>
            </button>

            <button type="button" id="hotspot-reset-btn" onclick="if(window.reset3DCamera) window.reset3DCamera();"
                    class="w-fit px-3 py-1.5 rounded-full text-[9px] font-mono uppercase tracking-[0.22em] border backdrop-blur-xl flex items-center gap-1.5 transition-all cursor-pointer opacity-75 hover:opacity-100"
                    :class="darkMode ? 'bg-black/50 text-neutral-300 border-white/10 hover:border-white/35' : 'bg-white/75 text-neutral-700 border-black/10 hover:border-black/30'">
                <span>↺</span>
                <span>Reset 360°</span>
            </button>
        </div>

        {{-- Bottom Center Floating Capsule Action Pill --}}
        <div class="relative z-20 flex flex-col items-center gap-2 px-4 pointer-events-auto">
            <button type="button"
                    @click="assembledPieces.length ? buyAssembledCombo() : document.getElementById('products').scrollIntoView({ behavior: 'smooth' })"
                    class="tj-hero-cta">
                <span x-show="assembledPieces.length > 0" x-text="(isBuyingCombo ? 'Adding Capsule...' : 'Buy Look • ₹' + Number(assembledTotal).toLocaleString('en-IN'))"></span>
                <span x-show="assembledPieces.length === 0">Select Pieces Below</span>
            </button>
            <div class="text-[9px] font-mono uppercase tracking-[0.24em] opacity-65 text-center">
                Drag Rack 360° &bull; Click Garment to Inspect &bull; Scroll For Pieces
            </div>
        </div>
    </section>

    {{-- AVAILABLE PIECES ARCHIVE GRID --}}
    <section id="products"
             class="py-20 px-5 sm:px-12 border-t transition-colors duration-500"
             :class="darkMode ? 'bg-[#09090b] border-white/[0.08] text-white' : 'bg-[#f8f8fa] border-black/[0.08] text-neutral-900'">
        <div class="max-w-[1500px] mx-auto space-y-10">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 border-b pb-6"
                 :class="darkMode ? 'border-white/[0.08]' : 'border-black/[0.08]'">
                <div>
                    <span class="text-[10px] font-bold tracking-[0.25em] uppercase block mb-1.5 opacity-60">
                        {{ $tjSettings['archive_kicker'] }}
                    </span>
                    <h2 class="text-3xl sm:text-5xl font-extrabold uppercase tracking-tight brand-title">
                        {{ $tjSettings['archive_heading'] }}
                    </h2>
                </div>

                {{-- Category Filter Pills --}}
                <div class="flex flex-wrap items-center gap-2">
                    @foreach(['all' => 'ALL', 'outerwear' => 'OUTERWEAR', 'top' => 'TOPS & SHIRTS', 'bottom' => 'TROUSERS', 'footwear' => 'FOOTWEAR'] as $catKey => $catLbl)
                        <button type="button"
                                @click="selectedCategory = '{{ $catKey }}'"
                                class="px-4 py-2 rounded-full text-[10px] font-mono font-bold tracking-[0.18em] uppercase border transition-all cursor-pointer"
                                :class="selectedCategory === '{{ $catKey }}'
                                    ? (darkMode ? 'bg-white text-black border-white' : 'bg-black text-white border-black')
                                    : (darkMode ? 'border-white/15 text-neutral-300 hover:border-white/40' : 'border-black/15 text-neutral-700 hover:border-black/40')">
                            {{ $catLbl }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="tj-card-grid">
                <template x-for="prod in filteredCatalog" :key="prod.id">
                    <div class="rounded-3xl border overflow-hidden flex flex-col justify-between transition-all duration-300 hover:-translate-y-1"
                         :class="darkMode ? 'bg-[#0e0e12] border-white/[0.08] hover:border-white/25' : 'bg-white border-black/[0.08] hover:border-black/25 shadow-sm'">

                        <a :href="prod.url" class="tj-card-media">
                            <img :src="prod.image" :alt="prod.title">
                            <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[8.5px] font-mono font-bold uppercase tracking-widest backdrop-blur-md"
                                  :class="darkMode ? 'bg-black/65 text-white border border-white/10' : 'bg-white/85 text-black border border-black/10'"
                                  x-text="prod.slotLabel"></span>
                        </a>

                        <div class="p-3.5 sm:p-5 space-y-3 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="text-[9px] font-mono uppercase opacity-50 mb-0.5" x-text="prod.sku"></div>
                                <a :href="prod.url" class="block text-xs sm:text-sm font-bold uppercase tracking-wide no-underline truncate"
                                   :class="darkMode ? 'text-white' : 'text-neutral-900'"
                                   x-text="prod.title"></a>
                                <div class="flex items-baseline gap-2 mt-1">
                                    <span class="text-xs sm:text-sm font-mono font-bold" x-text="'₹' + Number(prod.price).toLocaleString('en-IN')"></span>
                                    <span x-show="prod.comparePrice" class="text-[10px] font-mono line-through opacity-50"
                                          x-text="'₹' + Number(prod.comparePrice || 0).toLocaleString('en-IN')"></span>
                                </div>
                            </div>

                            <div class="space-y-1.5 pt-2 border-t" :class="darkMode ? 'border-white/[0.06]' : 'border-black/[0.06]'">
                                <button type="button" @click="applySingleProduct(prod)"
                                        class="w-full py-2 rounded-full text-[9px] sm:text-[10px] font-bold tracking-widest uppercase transition-all cursor-pointer"
                                        :class="darkMode ? 'bg-white text-black hover:bg-neutral-200' : 'bg-black text-white hover:bg-neutral-800'">
                                    + Hang Rack &uarr;
                                </button>

                                <div class="grid grid-cols-2 gap-1.5">
                                    <button type="button" @click="openDetail(prod)"
                                            class="py-1.5 rounded-full text-[8.5px] sm:text-[9px] font-bold tracking-wider uppercase border cursor-pointer"
                                            :class="darkMode ? 'bg-white/10 hover:bg-white/20 text-white border-white/15' : 'bg-black/5 hover:bg-black/10 text-black border-black/15'">
                                        ⚡ Buy
                                    </button>
                                    <a :href="prod.url"
                                       class="py-1.5 rounded-full text-center text-[8.5px] sm:text-[9px] font-bold tracking-wider uppercase border no-underline flex items-center justify-center"
                                       :class="darkMode ? 'border-white/20 text-neutral-300 hover:text-white' : 'border-black/20 text-neutral-700 hover:text-black'">
                                        View &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <div class="text-center pt-4">
                <a href="#model-hero"
                   class="inline-flex items-center gap-3 px-8 py-3.5 rounded-full border text-xs font-bold tracking-[0.2em] uppercase no-underline transition-all"
                   :class="darkMode ? 'border-white/20 hover:border-white text-white' : 'border-black/20 hover:border-black text-black'">
                    <span>Back to Atelier 3D Rack</span>
                    <span>&uarr;</span>
                </a>
            </div>
        </div>
    </section>

    {{-- ARCHITECTURE OF SILHOUETTE MANIFESTO --}}
    <section id="tj-manifesto"
             class="py-24 px-6 sm:px-12 border-t transition-colors duration-500"
             :class="darkMode ? 'bg-[#060608] border-white/[0.06] text-white' : 'bg-[#f0f0f4] border-black/[0.06] text-neutral-900'">
        <div class="max-w-[1500px] mx-auto space-y-14">
            <div class="max-w-2xl space-y-3">
                <span class="text-[10px] font-bold tracking-[0.3em] uppercase block opacity-70">{{ $tjSettings['manifesto_kicker'] }}</span>
                <h2 class="text-3xl sm:text-5xl font-extrabold uppercase tracking-tight leading-tight">
                    {{ $tjSettings['manifesto_heading_1'] }}<br>{{ $tjSettings['manifesto_heading_2'] }}
                </h2>
                <p class="text-xs sm:text-sm leading-relaxed font-mono opacity-80">{{ $tjSettings['manifesto_body'] }}</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach([
                    ['01 / ARCHITECTURE', 'Sculptural Cut', 'Every shoulder seam, lapel slope, and trouser drape is balanced to maintain commanding posture without clinging.'],
                    ['02 / FIBRE INTEGRITY', 'European Linen', 'Pure flax blended with long-staple combed cotton. Enzyme-washed in micro batches for breathable structure.'],
                    ['03 / VALET CURATION', '3D Valet Engine', 'Preview coordinated capsules in live 3D before checkout. Assemble outerwear, tops, and trousers effortlessly.'],
                    ['04 / CONCIERGE FIT', '7-Day Guarantee', 'Try your bespoke capsule pack at home with straightforward size support and transparent tracking.'],
                ] as $pillar)
                    <div class="p-8 space-y-3 rounded-3xl border"
                         :class="darkMode ? 'bg-[#0e0e12] border-white/[0.08]' : 'bg-white border-black/[0.08] shadow-sm'">
                        <div class="text-xs font-mono font-bold opacity-55">{{ $pillar[0] }}</div>
                        <h3 class="text-lg font-extrabold uppercase tracking-wide">{{ $pillar[1] }}</h3>
                        <p class="text-xs leading-relaxed opacity-75">{{ $pillar[2] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- CLIENT EXPERIENCES 4.96 REVIEWS --}}
    <section class="py-24 px-6 sm:px-12 border-t transition-colors duration-500"
             :class="darkMode ? 'bg-[#09090b] border-white/[0.06] text-white' : 'bg-[#f8f8fa] border-black/[0.06] text-neutral-900'">
        <div class="max-w-[1500px] mx-auto space-y-12">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6 border-b pb-8"
                 :class="darkMode ? 'border-white/[0.08]' : 'border-black/[0.08]'">
                <div class="space-y-1">
                    <span class="text-[10px] font-bold tracking-[0.25em] uppercase block opacity-65">CLIENT EXPERIENCES &bull; VERIFIED ATELIER REVIEWS</span>
                    <div class="flex items-center gap-3">
                        <span class="text-3xl sm:text-4xl font-extrabold font-mono">4.96</span>
                        <div class="text-amber-400 text-base tracking-widest">★★★★★</div>
                        <span class="text-xs font-mono uppercase opacity-60">Based on Verified Buyers</span>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-5 text-xs font-mono uppercase opacity-80">
                    <span><strong>99%</strong> Fit Satisfaction</span>
                    <span>&bull;</span>
                    <span><strong>24h</strong> Atelier Dispatch</span>
                    <span>&bull;</span>
                    <span><strong>100%</strong> Natural Fibers</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach([
                    ['The drape of the structured shirt paired with the tailored trousers is world class. Best outfit configurator I have used.', 'Vikram S.', 'Mumbai • True to Size'],
                    ['Bespoke feel straight out of the box. Heavyweight fabric with zero shrinkage after first wear. Deep obsidian tone.', 'Arjun M.', 'Bengaluru • Impeccable'],
                    ['The valet stand preview matched the delivered capsule 100%. Instant permanent staple in my evening rotation.', 'Rohan K.', 'Delhi • Tailored Fit'],
                ] as $rev)
                    <div class="p-6 space-y-4 rounded-3xl border"
                         :class="darkMode ? 'bg-[#0e0e12] border-white/[0.08]' : 'bg-white border-black/[0.08] shadow-sm'">
                        <div class="flex items-center justify-between text-xs">
                            <div class="text-amber-400 text-sm">★★★★★</div>
                            <span class="text-[9px] font-mono uppercase opacity-55">Verified Purchase</span>
                        </div>
                        <p class="text-xs leading-relaxed italic opacity-90">&ldquo;{{ $rev[0] }}&rdquo;</p>
                        <div class="pt-2 border-t flex items-center justify-between text-[10px] font-mono uppercase opacity-75"
                             :class="darkMode ? 'border-white/[0.06]' : 'border-black/[0.06]'">
                            <span class="font-semibold">{{ $rev[1] }}</span>
                            <span>{{ $rev[2] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- MONUMENTAL FOOTER --}}
    <footer class="relative pt-24 pb-12 px-6 sm:px-12 border-t overflow-hidden transition-colors duration-500"
            :class="darkMode ? 'bg-[#060608] text-white border-white/[0.08]' : 'bg-[#eeeeef] text-neutral-900 border-black/[0.08]'">
        <div class="max-w-[1500px] mx-auto flex flex-col justify-between gap-14">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-8 text-xs font-semibold tracking-[0.18em] uppercase pb-10">
                <div class="space-y-3">
                    <div class="font-bold text-[10px] tracking-[0.25em] opacity-55">STUDIO</div>
                    <div><a href="#model-hero" class="no-underline block py-0.5 opacity-85 hover:opacity-100">3D Mannequin</a></div>
                    <div><a href="#products" class="no-underline block py-0.5 opacity-85 hover:opacity-100">Available Pieces</a></div>
                </div>
                <div class="space-y-3">
                    <div class="font-bold text-[10px] tracking-[0.25em] opacity-55">ACCOUNT</div>
                    <div><a href="{{ route('cart.index') }}" class="no-underline block py-0.5 opacity-85 hover:opacity-100">View Bag</a></div>
                    <div><a href="{{ route('checkout.index') }}" class="no-underline block py-0.5 opacity-85 hover:opacity-100">Direct Checkout</a></div>
                    <div><a href="{{ auth()->check() ? route('orders.index') : route('login') }}" class="no-underline block py-0.5 opacity-85 hover:opacity-100">Orders</a></div>
                </div>
                <div class="space-y-3">
                    <div class="font-bold text-[10px] tracking-[0.25em] opacity-55">EXPERIENCE</div>
                    <div><a href="#tj-manifesto" class="no-underline block py-0.5 opacity-85 hover:opacity-100">Architecture</a></div>
                    <div><button type="button" @click="toggleTheme()" class="bg-transparent border-0 p-0 uppercase tracking-[0.18em] font-semibold cursor-pointer opacity-85 hover:opacity-100">Switch Studio Light</button></div>
                </div>
                <div class="space-y-3">
                    <div class="font-bold text-[10px] tracking-[0.25em] opacity-55">ATELIER</div>
                    <div class="opacity-75">{{ $vendor?->city ?? 'India' }} Studio</div>
                    <div class="text-[10px] opacity-55">&copy; {{ date('Y') }} {{ $tjPayload['brand_name'] }}</div>
                </div>
            </div>

            <div class="pt-10 border-t" :class="darkMode ? 'border-white/[0.06]' : 'border-black/[0.06]'">
                <h2 class="giant-footer-title w-full text-center select-none transition-colors duration-500"
                    :class="darkMode ? 'text-white/[0.08] hover:text-white/[0.14]' : 'text-black/[0.08] hover:text-black/[0.14]'">
                    {{ $tjPayload['brand_name'] }}
                </h2>
                <div class="flex flex-col sm:flex-row items-center justify-between text-[11px] tracking-[0.25em] uppercase font-mono pt-6 opacity-65">
                    <span>{{ $tjPayload['brand_name'] }} &bull; ATELIER</span>
                    <span>3D VALET ENGINE &bull; K71</span>
                </div>
            </div>
        </div>
    </footer>

    {{-- Quick Inspect 70vh Drawer Modal --}}
    <div x-show="detailModalOpen" x-cloak
         @keydown.escape.window="detailModalOpen = false"
         class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/75 backdrop-blur-md">
        <div @click.away="detailModalOpen = false"
             class="rounded-t-3xl sm:rounded-3xl max-w-lg w-full p-6 shadow-2xl border relative space-y-5"
             :class="darkMode ? 'bg-[#121215] text-white border-white/10' : 'bg-white text-neutral-900 border-black/10'">
            <button type="button" @click="detailModalOpen = false" class="absolute top-5 right-5 opacity-60 hover:opacity-100 text-xl cursor-pointer bg-transparent border-0">&times;</button>

            <template x-if="activeDetailProduct">
                <div class="space-y-4">
                    <div class="flex items-center gap-4">
                        <img :src="activeDetailProduct.image" :alt="activeDetailProduct.title" class="w-20 h-24 rounded-xl object-cover bg-neutral-900">
                        <div>
                            <div class="text-[9px] font-mono uppercase opacity-60" x-text="activeDetailProduct.slotLabel"></div>
                            <h3 class="text-lg font-extrabold uppercase tracking-wide" x-text="activeDetailProduct.title"></h3>
                            <div class="text-base font-mono font-bold mt-1" x-text="'₹' + Number(activeDetailProduct.price).toLocaleString('en-IN')"></div>
                        </div>
                    </div>

                    <div>
                        <div class="text-[10px] font-mono uppercase opacity-60 mb-2">Tailored Fit</div>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="sz in (activeDetailProduct.sizeOptions || ['S', 'M', 'L', 'XL'])" :key="sz">
                                <button type="button" @click="detailSelectedSize = sz"
                                        class="px-4 py-2 rounded-full text-xs font-mono font-bold border cursor-pointer"
                                        :class="detailSelectedSize === sz
                                            ? (darkMode ? 'bg-white text-black border-white' : 'bg-black text-white border-black')
                                            : (darkMode ? 'border-white/20 text-neutral-300' : 'border-black/20 text-neutral-700')"
                                        x-text="sz"></button>
                            </template>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-2 pt-2">
                        <button type="button" @click="executeDetailPurchase(true)" :disabled="isDetailAdding"
                                class="w-full py-3.5 rounded-full text-xs font-bold tracking-[0.2em] uppercase cursor-pointer"
                                :class="darkMode ? 'bg-white text-black' : 'bg-black text-white'">
                            ⚡ BUY NOW &bull; DIRECT CHECKOUT
                        </button>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="executeDetailPurchase(false)" :disabled="isDetailAdding"
                                    class="py-2.5 rounded-full text-[10px] font-bold tracking-wider uppercase border cursor-pointer"
                                    :class="darkMode ? 'border-white/20 text-white' : 'border-black/20 text-black'">
                                + Add Bag
                            </button>
                            <a :href="activeDetailProduct.url"
                               class="py-2.5 rounded-full text-[10px] font-bold tracking-wider uppercase border no-underline flex items-center justify-center"
                               :class="darkMode ? 'border-white/20 text-neutral-300' : 'border-black/20 text-neutral-700'">
                                Full Details &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Toast Notification --}}
    <div x-show="toast.show" x-cloak
         class="fixed bottom-6 right-6 z-50 bg-black text-white border border-white/15 px-6 py-3 rounded-full shadow-2xl flex items-center gap-3 text-xs font-semibold tracking-wider uppercase">
        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
        <span x-text="toast.message"></span>
    </div>
</div>

{{-- Three.js 3D Atelier Valet Stand Engine --}}
<script>
(function () {
    const container = document.getElementById('three-hero-viewport');
    if (!container || typeof THREE === 'undefined') return;

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance' });
    } catch (e) {
        return; // Clean fallback when WebGL is disabled
    }

    const isMobile = window.innerWidth < 768;
    const scene = new THREE.Scene();
    const savedMode = localStorage.getItem('k71_thejealous_mode');
    const isDarkInit = savedMode ? (savedMode === 'dark') : @json($defaultDark);
    scene.background = new THREE.Color(isDarkInit ? 0x09090b : 0xf4f4f7);

    const targetCamY = isMobile ? 0.02 : 0.04;
    const targetCamZ = isMobile ? 2.86 : 2.68;
    const targetLookAtY = isMobile ? -0.10 : -0.10;

    const camera = new THREE.PerspectiveCamera(isMobile ? 42 : 38, Math.max(container.clientWidth, 1) / Math.max(container.clientHeight, 1), 0.1, 100);
    camera.position.set(0, targetCamY, targetCamZ);
    camera.lookAt(0, targetLookAtY, 0);

    renderer.setSize(container.clientWidth, container.clientHeight);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    container.appendChild(renderer.domElement);

    const ambientLight = new THREE.AmbientLight(0xffffff, 1.35);
    scene.add(ambientLight);
    const keyLight = new THREE.DirectionalLight(0xffffff, 1.15);
    keyLight.position.set(2.5, 3.8, 4.2);
    scene.add(keyLight);
    const frontFill = new THREE.DirectionalLight(0xffffff, 0.85);
    frontFill.position.set(-2.2, 1.2, 3.5);
    scene.add(frontFill);
    const rimLight = new THREE.DirectionalLight(0xffffff, 0.65);
    rimLight.position.set(0, 4.0, -3.0);
    scene.add(rimLight);

    const discGeo = new THREE.CylinderGeometry(0.68, 0.74, 0.035, 64);
    const discMat = new THREE.MeshStandardMaterial({ color: isDarkInit ? 0x262833 : 0xd4d5dc, roughness: 0.32, metalness: 0.45 });
    const pedestal = new THREE.Mesh(discGeo, discMat);
    pedestal.position.set(0, -0.96, 0);
    scene.add(pedestal);

    const humanGroup = new THREE.Group();
    humanGroup.position.set(0, 0.24, 0);
    scene.add(humanGroup);

    const valetGroup = new THREE.Group();
    valetGroup.scale.set(1.0, 0.88, 1.0);
    valetGroup.position.set(0, -0.06, 0);
    humanGroup.add(valetGroup);

    const valetMat = new THREE.MeshStandardMaterial({ color: 0x565b68, roughness: 0.28, metalness: 0.55 });
    const accentMat = new THREE.MeshStandardMaterial({ color: 0xcbd0dc, roughness: 0.20, metalness: 0.65 });

    const poleMesh = new THREE.Mesh(new THREE.CylinderGeometry(0.009, 0.009, 1.82, 24), valetMat);
    poleMesh.position.set(0, -0.20, 0);
    valetGroup.add(poleMesh);

    const hangerCurve = new THREE.CatmullRomCurve3([
        new THREE.Vector3(-0.23, 0.58, 0.015),
        new THREE.Vector3(-0.12, 0.66, 0.020),
        new THREE.Vector3(0, 0.70, 0.022),
        new THREE.Vector3(0.12, 0.66, 0.020),
        new THREE.Vector3(0.23, 0.58, 0.015),
    ]);
    valetGroup.add(new THREE.Mesh(new THREE.TubeGeometry(hangerCurve, 28, 0.009, 12, false), valetMat));

    const hookMesh = new THREE.Mesh(new THREE.TorusGeometry(0.034, 0.0055, 10, 24, Math.PI * 1.35), accentMat);
    hookMesh.position.set(0, 0.73, 0.022);
    hookMesh.rotation.z = -Math.PI * 0.15;
    valetGroup.add(hookMesh);

    const trouserBar = new THREE.Mesh(new THREE.CylinderGeometry(0.006, 0.006, 0.36, 16), valetMat);
    trouserBar.rotation.z = Math.PI / 2;
    trouserBar.position.set(0, 0.12, 0.012);
    valetGroup.add(trouserBar);

    const railGeo = new THREE.CylinderGeometry(0.0045, 0.0045, 0.28, 14);
    const backRail = new THREE.Mesh(railGeo, accentMat);
    backRail.rotation.z = Math.PI / 2;
    backRail.position.set(0, -1.02, -0.02);
    valetGroup.add(backRail);

    const frontRail = new THREE.Mesh(railGeo, accentMat);
    frontRail.rotation.z = Math.PI / 2;
    frontRail.position.set(0, -1.02, 0.06);
    valetGroup.add(frontRail);

    const texLoader = new THREE.TextureLoader();
    texLoader.setCrossOrigin('anonymous');

    const torsoMat = new THREE.MeshBasicMaterial({ transparent: true, alphaTest: 0.04, side: THREE.DoubleSide });
    const torsoMesh = new THREE.Mesh(new THREE.PlaneGeometry(0.56, 0.66, 10, 10), torsoMat);
    torsoMesh.position.set(0, 0.37, 0.042);
    torsoMesh.visible = false;
    valetGroup.add(torsoMesh);

    const bottomMat = new THREE.MeshBasicMaterial({ transparent: true, alphaTest: 0.04, side: THREE.DoubleSide });
    const bottomMesh = new THREE.Mesh(new THREE.PlaneGeometry(0.44, 0.88, 10, 10), bottomMat);
    bottomMesh.position.set(0, -0.32, 0.032);
    bottomMesh.visible = false;
    valetGroup.add(bottomMesh);

    const shoeMat = new THREE.MeshBasicMaterial({ transparent: true, alphaTest: 0.04, side: THREE.DoubleSide });
    const shoeMesh = new THREE.Mesh(new THREE.PlaneGeometry(0.32, 0.28), shoeMat);
    shoeMesh.position.set(0, -0.88, 0.024);
    shoeMesh.visible = false;
    valetGroup.add(shoeMesh);

    function applyPlaneTexture(mesh, url) {
        if (!url) { mesh.visible = false; return; }
        texLoader.load(url, function (tex) {
            mesh.material.map = tex;
            mesh.material.needsUpdate = true;
            mesh.visible = true;
        }, undefined, function () { mesh.visible = false; });
    }

    window.updateMannequinSlots = function (slots) {
        if (!slots) return;
        const torsoPiece = slots.outerwear || slots.top || null;
        applyPlaneTexture(torsoMesh, torsoPiece ? torsoPiece.image : null);
        applyPlaneTexture(bottomMesh, slots.bottom ? slots.bottom.image : null);
        applyPlaneTexture(shoeMesh, slots.footwear ? slots.footwear.image : null);
    };

    let targetRotY = 0;
    let currentRotY = 0;
    const targetCamPos = new THREE.Vector3(0, targetCamY, targetCamZ);
    const targetLook = new THREE.Vector3(0, targetLookAtY, 0);
    const currentLook = new THREE.Vector3(0, targetLookAtY, 0);

    window.rotateHeroStand = function (delta) {
        targetRotY = Math.max(-0.68, Math.min(0.68, targetRotY + delta));
    };

    window.focusAtelierHotspot = function (zone) {
        targetRotY = 0;
        if (zone === 'collar') {
            targetCamPos.set(0, 0.52, 1.48);
            targetLook.set(0, 0.42, 0);
        } else if (zone === 'waist') {
            targetCamPos.set(0, 0.02, 1.56);
            targetLook.set(0, -0.05, 0);
        } else {
            targetCamPos.set(0, -0.68, 1.50);
            targetLook.set(0, -0.78, 0);
        }
    };

    window.reset3DCamera = function () {
        targetRotY = 0;
        targetCamPos.set(0, targetCamY, targetCamZ);
        targetLook.set(0, targetLookAtY, 0);
    };

    window.set3DTheme = function (isDark) {
        scene.background.set(isDark ? 0x09090b : 0xf4f4f7);
        discMat.color.set(isDark ? 0x16171d : 0xd4d5dc);
    };

    let isDown = false, startX = 0, moved = false;
    container.addEventListener('mousedown', (e) => { isDown = true; startX = e.clientX; moved = false; });
    window.addEventListener('mousemove', (e) => {
        if (!isDown) return;
        const dx = e.clientX - startX;
        if (Math.abs(dx) > 4) moved = true;
        targetRotY = Math.max(-0.7, Math.min(0.7, targetRotY + dx * 0.008));
        startX = e.clientX;
    });
    window.addEventListener('mouseup', () => { isDown = false; });
    container.addEventListener('click', (e) => {
        if (moved) return;
        const rect = container.getBoundingClientRect();
        const relY = (e.clientY - rect.top) / Math.max(rect.height, 1);
        const slot = relY < 0.48 ? 'top' : (relY < 0.78 ? 'bottom' : 'footwear');
        if (window.openHangerProductPopup) window.openHangerProductPopup(slot);
    });

    if (window.getThejealousAppliedSlots) {
        window.updateMannequinSlots(window.getThejealousAppliedSlots());
    }

    function animate() {
        requestAnimationFrame(animate);
        currentRotY += (targetRotY - currentRotY) * 0.1;
        humanGroup.rotation.y = currentRotY;
        camera.position.lerp(targetCamPos, 0.08);
        currentLook.lerp(targetLook, 0.08);
        camera.lookAt(currentLook);
        renderer.render(scene, camera);
    }
    animate();

    window.addEventListener('resize', () => {
        camera.aspect = Math.max(container.clientWidth, 1) / Math.max(container.clientHeight, 1);
        camera.updateProjectionMatrix();
        renderer.setSize(container.clientWidth, container.clientHeight);
    }, { passive: true });
})();
</script>
