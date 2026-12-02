<x-layouts.food :title="$table->label . ' — ' . $restaurant->shop_name">
@php
    $menuPayload = $groupedMenu->flatten()->map(function ($dish) {
        $spice = strtolower((string) ($dish->custom_fields['spice_level'] ?? ''));
        $imgPath = $dish->images->first()?->path ?? null;
        return [
            'id' => $dish->id,
            'title' => $dish->title,
            'description' => strip_tags((string) $dish->description),
            'base_price' => (int) $dish->base_price,
            'image_url' => $imgPath ? format_image_url($imgPath) : null,
            'dietary_label' => $dish->dietary_label_resolved ?? $dish->dietary_label ?? 'veg',
            'spice_level' => $spice,
            'prep_time_mins' => (int) ($dish->prep_time_mins ?? 15),
            'is_available' => (bool) $dish->is_dish_available && $dish->status === 'active',
            'allergens' => $dish->allergens_list,
            'allergen_notes' => $dish->allergen_notes,
            'cross_contact_warning' => $dish->cross_contact_warning,
            'station_name' => $dish->kitchenStation?->name,
            'variants' => $dish->variants->map(fn ($v) => [
                'id' => $v->id,
                'label' => $v->sku ?: ($v->size ?: ($v->name ?? 'Regular')),
                'price' => (int) ($v->price_override ?? $dish->base_price),
            ])->values(),
            'modifiers' => $dish->modifiers->where('is_available', true)->map(fn ($m) => [
                'id' => $m->id,
                'name' => $m->modifier_name ?: ($m->title ?: 'Add-on'),
                'price_delta' => (int) round(((float) ($m->price_delta ?? 0)) * 100),
                'group_name' => $m->optionGroup?->name ?? ($m->group_name ?: 'Add-ons'),
            ])->values(),
        ];
    })->keyBy('id');

    $sectionNames = $groupedMenu->keys()->values();
@endphp

<div x-data="k71DineInApp()"
     x-init="init()"
     class="min-h-screen bg-[#FBF8F3] text-[#181411] pb-28 overflow-x-hidden">

    {{-- Top Ivory Restaurant + Table Header (Matches Reference 02 MENU) --}}
    <header class="sticky top-0 z-30 bg-[#FBF8F3]/95 backdrop-blur-md border-b border-[#EAE2D6]">
        <div class="max-w-3xl mx-auto px-4 pt-3.5 pb-2.5 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-black tracking-tight text-[#181411] truncate">
                    {{ $restaurant->shop_name }}<span class="text-[#EA580C]">.</span>
                </h1>
                <p class="text-[10px] font-mono font-bold uppercase tracking-[0.18em] text-[#8B7E72] truncate">
                    {{ strtoupper($restaurant->city ?: 'DINE-IN') }} · DINE-IN · #{{ $session->session_code }}
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" @click="activeTab = 'call'"
                        class="w-9 h-9 rounded-full bg-[#F1EAE0] hover:bg-[#EA580C] hover:text-white text-[#181411] flex items-center justify-center text-sm transition"
                        title="Call Waiter">
                    🔔
                </button>
                <span class="px-3 py-1 rounded-full border border-[#181411] bg-white text-[11px] font-black uppercase tracking-wider text-[#181411]">
                    {{ $table->label }}
                </span>
            </div>
        </div>

        {{-- 4-Tab Ivory Navigation Pills --}}
        <div class="max-w-3xl mx-auto px-4 pb-2.5 flex items-center gap-1.5 overflow-x-auto no-scrollbar">
            <button type="button" @click="activeTab = 'menu'"
                    :class="activeTab === 'menu' ? 'bg-[#EA580C] text-white shadow-xs' : 'bg-[#F0E9DF] text-[#5C5147]'"
                    class="shrink-0 min-h-[36px] px-3.5 rounded-full text-xs font-extrabold transition">
                Menu
            </button>
            <button type="button" @click="activeTab = 'wait'"
                    :class="activeTab === 'wait' ? 'bg-[#EA580C] text-white shadow-xs' : 'bg-[#F0E9DF] text-[#5C5147]'"
                    class="shrink-0 min-h-[36px] px-3.5 rounded-full text-xs font-extrabold transition flex items-center gap-1.5">
                <span>Live Order</span>
                <span x-show="liveOrders.length > 0" class="px-1.5 py-0.2 rounded-full text-[10px] bg-black/20" x-text="liveOrders.length"></span>
            </button>
            <button type="button" @click="activeTab = 'call'"
                    :class="activeTab === 'call' ? 'bg-[#EA580C] text-white shadow-xs' : 'bg-[#F0E9DF] text-[#5C5147]'"
                    class="shrink-0 min-h-[36px] px-3.5 rounded-full text-xs font-extrabold transition">
                Call Waiter
            </button>
            <button type="button" @click="activeTab = 'bill'"
                    :class="activeTab === 'bill' ? 'bg-[#EA580C] text-white shadow-xs' : 'bg-[#F0E9DF] text-[#5C5147]'"
                    class="shrink-0 min-h-[36px] px-3.5 rounded-full text-xs font-extrabold transition">
                Bill · ₹<span x-text="formatMoney(billTotalPaise)"></span>
            </button>
        </div>
    </header>

    {{-- Toast Feedback --}}
    <div class="max-w-3xl mx-auto px-4 mt-3" x-cloak x-show="toastMessage">
        <div :class="toastType === 'error' ? 'bg-rose-50 border-rose-300 text-rose-800' : 'bg-emerald-50 border-emerald-300 text-emerald-900'"
             class="rounded-2xl border px-4 py-3 text-xs font-bold flex items-center justify-between gap-2 shadow-xs">
            <span x-text="toastMessage"></span>
            <button type="button" @click="toastMessage = ''" class="opacity-60 hover:opacity-100">✕</button>
        </div>
    </div>

    @if(session('success'))
        <div class="max-w-3xl mx-auto px-4 mt-3">
            <div class="rounded-2xl border border-emerald-300 bg-emerald-50 text-emerald-900 px-4 py-3 text-xs font-bold">
                {{ session('success') }}
            </div>
        </div>
    @endif

    <main class="max-w-3xl mx-auto px-4 py-4 space-y-5">

        {{-- ===================================================================== --}}
        {{-- SCREEN 02: IVORY MOBILE MENU + ALLERGENS & CUSTOMIZATION                --}}
        {{-- ===================================================================== --}}
        <section x-show="activeTab === 'menu'" class="space-y-4">
            @if(!empty($settings?->allergen_cross_contact_disclaimer))
                <div class="rounded-2xl bg-[#FFF6EA] border border-[#F3D8B6] px-3.5 py-2.5 text-[11px] text-[#6B4720] flex items-start gap-2">
                    <span>⚠️</span>
                    <span><strong>Allergen Notice:</strong> {{ $settings->allergen_cross_contact_disclaimer }}</span>
                </div>
            @endif

            {{-- Search & Category Filter Row --}}
            <div class="space-y-2.5">
                <input type="text" x-model="searchQuery" placeholder="Search dishes..."
                       class="w-full min-h-[42px] rounded-2xl bg-[#F0E9DF] border border-transparent focus:border-[#EA580C] focus:bg-white px-4 text-sm text-[#181411] placeholder:text-[#8E8275] outline-none transition">

                <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                    <button type="button" @click="selectedSection = 'all'"
                            :class="selectedSection === 'all' ? 'bg-[#EA580C] text-white' : 'bg-[#F0E9DF] text-[#5C5147]'"
                            class="shrink-0 min-h-[34px] px-3.5 rounded-full text-xs font-bold transition">All</button>
                    @foreach($sectionNames as $secName)
                        <button type="button" @click="selectedSection = @js($secName)"
                                :class="selectedSection === @js($secName) ? 'bg-[#EA580C] text-white' : 'bg-[#F0E9DF] text-[#5C5147]'"
                                class="shrink-0 min-h-[34px] px-3.5 rounded-full text-xs font-bold transition">{{ $secName }}</button>
                    @endforeach
                    <button type="button" @click="dietaryFilter = (dietaryFilter === 'veg' ? 'all' : 'veg')"
                            :class="dietaryFilter === 'veg' ? 'bg-emerald-700 text-white' : 'bg-[#F0E9DF] text-[#5C5147]'"
                            class="shrink-0 min-h-[34px] px-3.5 rounded-full text-xs font-bold transition">🟢 Pure Veg</button>
                </div>

                {{-- Allergen Exclusion Strip --}}
                <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                    <span class="text-[10px] font-mono uppercase tracking-wider text-[#8B7E72] shrink-0">Avoid:</span>
                    @foreach($allergenCatalog as $algKey => $algLabel)
                        <button type="button" @click="toggleAllergenExclude('{{ $algKey }}')"
                                :class="excludedAllergens.includes('{{ $algKey }}') ? 'bg-[#181411] text-white' : 'bg-white border border-[#EAE2D6] text-[#6B5F55]'"
                                class="shrink-0 px-2.5 py-1 rounded-full text-[10px] font-bold transition">
                            No {{ $algLabel }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Dish List matching Reference Horizontal Dish Cards --}}
            @forelse($groupedMenu as $sectionName => $dishes)
                <div x-show="selectedSection === 'all' || selectedSection === @js($sectionName)" class="space-y-2.5 pt-1">
                    <h2 class="text-xs font-mono font-bold uppercase tracking-[0.18em] text-[#8B7E72] px-1">{{ $sectionName }}</h2>
                    <div class="space-y-2.5">
                        @foreach($dishes as $dish)
                            @php
                                $diet = $dish->dietary_label_resolved ?? $dish->dietary_label ?? 'veg';
                                $dishImg = $dish->images->first()?->path ?? null;
                                $isAvail = $dish->is_dish_available && $dish->status === 'active';
                                $allergens = $dish->allergens_list;
                            @endphp
                            <div x-show="dishMatchesFilter({{ $dish->id }}, @js(strtolower($dish->title . ' ' . strip_tags((string)$dish->description))), '{{ $diet }}', @js($allergens))"
                                 class="rounded-[20px] bg-white border border-[#EAE2D6] p-3 flex items-center gap-3 shadow-[0_2px_10px_rgba(24,20,17,0.03)] {{ !$isAvail ? 'opacity-55' : '' }}">

                                {{-- Circular Dish Photo (Left) --}}
                                <div class="w-16 h-16 rounded-full overflow-hidden bg-[#F2ECE3] shrink-0 border border-[#EAE2D6] flex items-center justify-center">
                                    @if($dishImg)
                                        <img src="{{ format_image_url($dishImg) }}" alt="{{ $dish->title }}" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-xl">🍽️</span>
                                    @endif
                                </div>

                                {{-- Dish Title, Subtitle & Price (Middle) --}}
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full shrink-0 {{ in_array($diet, ['non_veg', 'egg']) ? 'bg-rose-600' : 'bg-emerald-600' }}"></span>
                                        <h3 class="text-sm font-extrabold text-[#181411] truncate">{{ $dish->title }}</h3>
                                    </div>
                                    @if($dish->description)
                                        <p class="text-[11px] text-[#7D7166] truncate mt-0.5">{{ strip_tags((string) $dish->description) }}</p>
                                    @endif
                                    <div class="flex items-center gap-2 mt-1">
                                        <span class="text-xs font-black text-[#181411]">₹{{ number_format($dish->base_price / 100, 0) }}</span>
                                        @if(!empty($allergens))
                                            <span class="text-[10px] font-semibold text-[#B45309] truncate">
                                                · {{ implode(', ', array_map(fn ($a) => ucfirst(str_replace('_', ' ', $a)), $allergens)) }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Circular Orange + Button (Right) --}}
                                @if($isAvail)
                                    <button type="button" @click="openDishCustomizer({{ $dish->id }})"
                                            aria-label="Customize and add {{ $dish->title }}"
                                            class="w-10 h-10 rounded-full bg-[#EA580C] hover:bg-[#C2410C] text-white font-black text-lg flex items-center justify-center shrink-0 shadow-sm transition cursor-pointer">
                                        +
                                    </button>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-[#F0E9DF] text-[#7D7166] text-[10px] font-bold shrink-0">Sold Out</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="rounded-2xl bg-white border border-[#EAE2D6] p-8 text-center text-sm text-[#7D7166]">
                    No active dishes published on this menu yet.
                </div>
            @endforelse
        </section>

        {{-- ===================================================================== --}}
        {{-- SCREEN 05: WHILE YOU WAIT (COUNTDOWN RING + WIFI / REWARDS / GAMES)   --}}
        {{-- ===================================================================== --}}
        <section x-show="activeTab === 'wait'" x-cloak class="space-y-4">
            <div class="rounded-[26px] bg-white border border-[#EAE2D6] p-5 sm:p-6 space-y-5 shadow-xs text-center">
                <div class="flex items-center justify-between text-[11px] font-mono uppercase tracking-[0.18em] text-[#8B7E72]">
                    <span>{{ $table->label }} · <span x-text="latestOrder ? ('#' + latestOrder.order_number) : 'NO ACTIVE ORDER'"></span></span>
                    <span :class="syncHealthy ? 'text-emerald-700' : 'text-rose-600'" x-text="syncHealthy ? '● LIVE' : '● RETRY'"></span>
                </div>

                <div>
                    <h2 class="text-2xl font-black tracking-tight text-[#181411]">
                        <span x-show="!latestOrder">Ready to order?</span>
                        <span x-show="latestOrder && latestOrderStage === 'ready'">Your food is <span class="text-emerald-600">ready!</span></span>
                        <span x-show="latestOrder && latestOrderStage !== 'ready'">Your food is <span class="text-[#EA580C]">cooking</span></span>
                    </h2>
                </div>

                {{-- Circular Countdown Ring matching Video 00:34 --}}
                <div class="relative w-44 h-44 mx-auto flex items-center justify-center">
                    <svg class="w-full h-full -rotate-90" viewBox="0 0 120 120">
                        <circle cx="60" cy="60" r="52" fill="none" stroke="#EFE8DD" stroke-width="7"/>
                        <circle cx="60" cy="60" r="52" fill="none" stroke="#EA580C" stroke-width="7" stroke-linecap="round"
                                stroke-dasharray="326.7"
                                :stroke-dashoffset="waitProgressDashOffset()"/>
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-3xl font-black tracking-tight text-[#181411] tabular-nums" x-text="waitCountdownText()">--:--</span>
                        <span class="text-[10px] font-mono uppercase tracking-[0.2em] text-[#8B7E72] mt-0.5">MIN LEFT</span>
                    </div>
                </div>

                {{-- 3-Step Order Progress Dots --}}
                <div class="flex items-center justify-center gap-6 text-xs font-bold pt-1">
                    <span class="flex items-center gap-1.5" :class="latestOrder ? 'text-emerald-700' : 'text-[#A89E94]'">
                        <span class="w-2 h-2 rounded-full" :class="latestOrder ? 'bg-emerald-600' : 'bg-[#D6CFC5]'"></span> Ordered
                    </span>
                    <span class="flex items-center gap-1.5" :class="latestOrderStage === 'preparing' || latestOrderStage === 'ready' ? 'text-[#EA580C]' : 'text-[#A89E94]'">
                        <span class="w-2 h-2 rounded-full" :class="latestOrderStage === 'preparing' || latestOrderStage === 'ready' ? 'bg-[#EA580C]' : 'bg-[#D6CFC5]'"></span> Cooking
                    </span>
                    <span class="flex items-center gap-1.5" :class="latestOrderStage === 'ready' ? 'text-emerald-700' : 'text-[#A89E94]'">
                        <span class="w-2 h-2 rounded-full" :class="latestOrderStage === 'ready' ? 'bg-emerald-600' : 'bg-[#D6CFC5]'"></span> Ready
                    </span>
                </div>

                {{-- Quick Action Tiles (WiFi / Rewards / Games) --}}
                <div class="grid grid-cols-3 gap-2.5 pt-2">
                    <button type="button" @click="waitModal = 'wifi'"
                            class="min-h-[68px] rounded-2xl bg-[#F6F1E9] hover:bg-[#EFE7DC] border border-[#EAE2D6] p-3 flex flex-col items-center justify-center gap-1 transition cursor-pointer">
                        <span class="text-lg">📶</span>
                        <span class="text-xs font-bold text-[#181411]">WiFi</span>
                    </button>
                    @if($settings?->loyalty_enabled)
                        <button type="button" @click="waitModal = 'rewards'"
                                class="min-h-[68px] rounded-2xl bg-[#F6F1E9] hover:bg-[#EFE7DC] border border-[#EAE2D6] p-3 flex flex-col items-center justify-center gap-1 transition cursor-pointer">
                            <span class="text-lg">🎁</span>
                            <span class="text-xs font-bold text-[#181411]">Rewards</span>
                        </button>
                    @endif
                    @if($settings?->table_games_enabled)
                        <button type="button" @click="waitModal = 'game'"
                                class="min-h-[68px] rounded-2xl bg-[#F6F1E9] hover:bg-[#EFE7DC] border border-[#EAE2D6] p-3 flex flex-col items-center justify-center gap-1 transition cursor-pointer">
                            <span class="text-lg">🎮</span>
                            <span class="text-xs font-bold text-[#181411]">Games</span>
                        </button>
                    @endif
                </div>
            </div>

            {{-- Itemized Orders List for This Session --}}
            <div class="space-y-3">
                <template x-for="ord in liveOrders" :key="ord.id">
                    <div class="rounded-2xl bg-white border border-[#EAE2D6] p-4 space-y-2.5">
                        <div class="flex items-center justify-between text-xs border-b border-[#F2ECE3] pb-2">
                            <span class="font-black text-[#181411]" x-text="'Order #' + ord.order_number"></span>
                            <span class="px-2.5 py-0.5 rounded-full font-extrabold uppercase text-[10px] bg-[#FFF2E8] text-[#EA580C]"
                                  x-text="(ord.food_fulfillment_stage || ord.status || 'placed').replace('_', ' ')"></span>
                        </div>
                        <template x-for="it in (ord.items || [])" :key="it.id">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-[#181411]" x-text="it.quantity + '× ' + ((it.snapshot && it.snapshot.title) || 'Dish')"></span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                      :class="{
                                          'bg-[#F0E9DF] text-[#6B5F55]': it.kds_status === 'queued',
                                          'bg-amber-100 text-amber-800': it.kds_status === 'preparing',
                                          'bg-emerald-100 text-emerald-800': it.kds_status === 'ready' || it.kds_status === 'served',
                                          'bg-rose-100 text-rose-700': it.kds_status === 'cancelled'
                                      }"
                                      x-text="it.kds_status"></span>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </section>

        {{-- ===================================================================== --}}
        {{-- SCREEN 06: WAITER CALLING ("Need something?")                          --}}
        {{-- ===================================================================== --}}
        <section x-show="activeTab === 'call'" x-cloak class="space-y-4">
            <div class="rounded-[26px] bg-white border border-[#EAE2D6] p-6 text-center space-y-6 shadow-xs">
                <div>
                    <div class="text-[11px] font-mono uppercase tracking-[0.2em] text-[#8B7E72]">{{ $table->label }}</div>
                    <h2 class="text-3xl font-black tracking-tight text-[#181411] mt-1">
                        Need <span class="text-[#EA580C]">something?</span>
                    </h2>
                </div>

                {{-- Giant Circular Orange Call Waiter Button (Matches Video 00:45) --}}
                <button type="button" @click="quickServiceCall('waiter')"
                        class="w-44 h-44 mx-auto rounded-full bg-gradient-to-br from-[#F97316] to-[#EA580C] text-white shadow-[0_18px_45px_rgba(234,88,12,0.35)] hover:scale-[1.03] active:scale-[0.98] transition flex flex-col items-center justify-center gap-2 cursor-pointer ring-8 ring-[#EA580C]/15">
                    <span class="text-4xl">🔔</span>
                    <span class="text-sm font-black tracking-tight">Call waiter</span>
                </button>

                {{-- Quick Rounded Pills (Water / Napkins / Bill / Cutlery / Extra Plates) --}}
                <div class="flex flex-wrap items-center justify-center gap-2">
                    @foreach($serviceRequestTypes as $reqKey => $reqLabel)
                        @continue(in_array($reqKey, ['waiter', 'custom'], true))
                        <button type="button" @click="quickServiceCall('{{ $reqKey }}')"
                                class="min-h-[38px] px-4 py-1.5 rounded-full bg-[#F6F1E9] hover:bg-[#EA580C] hover:text-white border border-[#EAE2D6] text-xs font-bold text-[#181411] transition cursor-pointer">
                            {{ str_replace('Request ', '', $reqLabel) }}
                        </button>
                    @endforeach
                </div>

                <div class="flex flex-col sm:flex-row gap-2 pt-2 border-t border-[#F0E9DF]">
                    <input type="text" x-model="customServiceNote" maxlength="255" placeholder="Custom request (e.g., high chair, extra bowl)"
                           class="flex-1 min-h-[42px] rounded-xl bg-[#F6F1E9] px-3.5 text-xs outline-none">
                    <button type="button" @click="quickServiceCall('custom')"
                            class="min-h-[42px] px-4 rounded-xl bg-[#181411] text-white text-xs font-extrabold">
                        Send Request
                    </button>
                </div>
            </div>

            <div class="rounded-2xl bg-white border border-[#EAE2D6] p-4 space-y-2">
                <h3 class="text-xs font-mono uppercase tracking-wider text-[#8B7E72]">Active Service Status</h3>
                <template x-if="liveServiceRequests.length === 0">
                    <p class="text-xs text-[#7D7166]">No active service calls yet.</p>
                </template>
                <template x-for="sr in liveServiceRequests" :key="sr.id">
                    <div class="flex items-center justify-between gap-2 rounded-xl bg-[#FBF8F3] border border-[#EAE2D6] px-3 py-2 text-xs">
                        <div>
                            <span class="font-extrabold text-[#181411]" x-text="(sr.request_type || '').replace('_', ' ').toUpperCase()"></span>
                            <span class="block text-[11px] text-[#7D7166]" x-show="sr.custom_message" x-text="sr.custom_message"></span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full font-bold uppercase text-[10px] bg-white border border-[#EAE2D6]" x-text="sr.status"></span>
                    </div>
                </template>
            </div>
        </section>

        {{-- ===================================================================== --}}
        {{-- SCREEN 08 & 09: BILL, SPLIT, TIP, PAY AT TABLE, RECEIPT & REVIEW      --}}
        {{-- ===================================================================== --}}
        <section x-show="activeTab === 'bill'" x-cloak class="space-y-4">
            <div class="rounded-[26px] bg-white border border-[#EAE2D6] p-5 sm:p-6 space-y-5 shadow-xs">
                <div class="border-b border-[#EAE2D6] pb-3">
                    <div class="text-[11px] font-mono uppercase tracking-[0.2em] text-[#8B7E72]">{{ $table->label }}</div>
                    <h2 class="text-2xl font-black tracking-tight text-[#181411]">Your bill</h2>
                </div>

                {{-- Itemized Lines matching Video 00:57 --}}
                <div class="space-y-2 text-sm border-b border-[#EAE2D6] pb-3.5">
                    <template x-for="ord in liveOrders" :key="'bill-ord-' + ord.id">
                        <div class="space-y-1.5">
                            <template x-for="it in (ord.items || []).filter(i => i.kds_status !== 'cancelled')" :key="'bill-it-' + it.id">
                                <div class="flex justify-between text-xs text-[#3A332D]">
                                    <span x-text="((it.snapshot && it.snapshot.title) || 'Dish') + (it.quantity > 1 ? ' ×' + it.quantity : '')"></span>
                                    <span class="font-bold tabular-nums">₹<span x-text="formatMoney(it.total_price)"></span></span>
                                </div>
                            </template>
                        </div>
                    </template>

                    <div class="flex justify-between text-xs text-[#7D7166] pt-2 border-t border-dashed border-[#EAE2D6]">
                        <span>Service Charge</span>
                        <span>₹<span x-text="formatMoney(bill ? bill.service_charge_paise : 0)"></span></span>
                    </div>
                    <div class="flex justify-between text-xs text-[#7D7166]">
                        <span>Taxes</span>
                        <span>₹<span x-text="formatMoney(bill ? bill.tax_paise : 0)"></span></span>
                    </div>
                    <div class="flex justify-between text-xs text-emerald-700 font-bold" x-show="bill && bill.paid_paise > 0">
                        <span>Paid</span>
                        <span>- ₹<span x-text="formatMoney(bill ? bill.paid_paise : 0)"></span></span>
                    </div>
                    <div class="flex justify-between items-baseline pt-2 border-t border-[#181411]/15">
                        <span class="text-sm font-bold text-[#181411]">Total</span>
                        <span class="text-2xl font-black text-[#181411] tabular-nums">₹<span x-text="formatMoney(billTotalPaise)"></span></span>
                    </div>
                </div>

                {{-- SPLIT CONTROLS (1 / 2 ways / 3 / Custom) matching Video 00:58 --}}
                <div class="space-y-3">
                    <div class="text-[10px] font-mono uppercase tracking-[0.2em] text-[#8B7E72]">SPLIT</div>
                    <div class="grid grid-cols-4 gap-2">
                        <button type="button" @click="setSplitWays(1)"
                                :class="splitMode === 'none' ? 'bg-[#181411] text-white' : 'bg-[#F6F1E9] text-[#181411]'"
                                class="min-h-[38px] rounded-xl text-xs font-extrabold transition">1</button>
                        <button type="button" @click="setSplitWays(2)"
                                :class="splitMode === 'equal' && splitWays === 2 ? 'bg-[#181411] text-white' : 'bg-[#F6F1E9] text-[#181411]'"
                                class="min-h-[38px] rounded-xl text-xs font-extrabold transition">2 ways</button>
                        <button type="button" @click="setSplitWays(3)"
                                :class="splitMode === 'equal' && splitWays === 3 ? 'bg-[#181411] text-white' : 'bg-[#F6F1E9] text-[#181411]'"
                                class="min-h-[38px] rounded-xl text-xs font-extrabold transition">3 ways</button>
                        <button type="button" @click="setSplitWays(4)"
                                :class="splitMode === 'equal' && splitWays === 4 ? 'bg-[#181411] text-white' : 'bg-[#F6F1E9] text-[#181411]'"
                                class="min-h-[38px] rounded-xl text-xs font-extrabold transition">4 ways</button>
                    </div>

                    <div x-show="splitMode === 'equal' && billRemainingPaise > 0" class="grid grid-cols-2 gap-2.5">
                        <template x-for="n in splitWays" :key="n">
                            <div class="rounded-2xl bg-[#F6F1E9] border border-[#EAE2D6] p-3 text-center">
                                <div class="w-7 h-7 mx-auto mb-1 rounded-full text-white text-xs font-black flex items-center justify-center"
                                     :class="n === 1 ? 'bg-[#EA580C]' : 'bg-[#2563EB]'"
                                     x-text="n === 1 ? (guestName ? guestName[0].toUpperCase() : 'A') : ('G' + n)"></div>
                                <div class="text-[10px] font-bold uppercase text-[#7D7166]" x-text="n === 1 ? (guestName || 'Guest 1') : ('Guest ' + n)"></div>
                                <div class="text-sm font-black text-[#181411]">₹<span x-text="formatMoney(Math.ceil(billRemainingPaise / Math.max(2, splitWays)))"></span></div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- ADD TIP % PILLS matching Video 01:00 --}}
                @if($settings?->tips_enabled ?? true)
                    <div class="space-y-2">
                        <div class="text-[10px] font-mono uppercase tracking-[0.2em] text-[#8B7E72]">ADD TIP</div>
                        <div class="grid grid-cols-4 gap-2">
                            <template x-for="pct in [0, 5, 10, 15]" :key="pct">
                                <button type="button" @click="applyTipPercent(pct)"
                                        :class="selectedTipPct === pct ? 'bg-[#EA580C] text-white' : 'bg-[#F6F1E9] text-[#181411]'"
                                        class="min-h-[38px] rounded-xl text-xs font-extrabold transition"
                                        x-text="pct === 0 ? 'No tip' : (pct + '%')"></button>
                            </template>
                        </div>
                    </div>
                @endif

                {{-- Pay at Table Actions matching Video 01:02 --}}
                <div x-show="billRemainingPaise > 0" class="space-y-2 pt-2 border-t border-[#EAE2D6]">
                    <div class="flex items-center justify-between text-xs font-black text-[#181411] mb-1">
                        <span>Pay at table</span>
                        <span class="text-[#EA580C]">₹<span x-text="formatMoney(payableSharePaise)"></span></span>
                    </div>
                    <button type="button" @click="submitGuestBillIntent('cash')"
                            class="w-full min-h-[44px] px-4 rounded-2xl border border-[#EAE2D6] bg-white hover:border-[#EA580C] flex items-center gap-3 text-xs font-extrabold text-[#181411] transition cursor-pointer">
                        <span>💵</span><span>Cash at Table</span>
                    </button>
                    <button type="button" @click="submitGuestBillIntent('upi')"
                            class="w-full min-h-[44px] px-4 rounded-2xl border border-[#EAE2D6] bg-white hover:border-[#EA580C] flex items-center gap-3 text-xs font-extrabold text-[#181411] transition cursor-pointer">
                        <span>📱</span><span>UPI / Bank Transfer</span>
                    </button>
                    <button type="button" @click="submitGuestBillIntent('pay_at_counter')"
                            class="w-full min-h-[44px] px-4 rounded-2xl border border-[#EAE2D6] bg-white hover:border-[#EA580C] flex items-center gap-3 text-xs font-extrabold text-[#181411] transition cursor-pointer">
                        <span>🧾</span><span>Pay at Counter</span>
                    </button>
                </div>

                {{-- Settled Scalloped Receipt + Instant Email Receipt --}}
                <div x-show="bill && bill.status === 'paid'" class="rounded-2xl bg-[#F6F1E9] border border-[#EAE2D6] p-4 text-center space-y-2">
                    <span class="inline-block px-3 py-1 rounded-full bg-emerald-600 text-white text-xs font-black">PAID ✓</span>
                    <div class="text-xs font-mono text-[#6B5F55]" x-text="'Bill #' + (bill ? bill.bill_number : '') + ' · ₹' + formatMoney(billTotalPaise)"></div>
                </div>

                <div class="space-y-2 pt-2 border-t border-[#EAE2D6]">
                    <div class="text-[10px] font-mono uppercase tracking-[0.2em] text-[#8B7E72]">DIGITAL RECEIPT</div>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input type="email" x-model="receiptEmail" placeholder="Email for instant receipt"
                               class="flex-1 min-h-[40px] rounded-xl bg-[#F6F1E9] px-3 text-xs outline-none">
                        <button type="button" @click="requestDigitalReceipt('email')"
                                class="min-h-[40px] px-4 rounded-xl bg-[#181411] text-white text-xs font-extrabold">Email</button>
                        <button type="button" @click="requestDigitalReceipt('download')"
                                class="min-h-[40px] px-4 rounded-xl bg-[#F6F1E9] border border-[#EAE2D6] text-xs font-extrabold">Copy</button>
                    </div>
                </div>
            </div>

            {{-- SCREEN 09 REVIEW: Quick 1-Tap Meal Rating Card --}}
            <div x-show="liveOrders.length > 0" class="rounded-[26px] bg-white border border-[#EAE2D6] p-5 text-center space-y-3 shadow-xs">
                <div class="text-[10px] font-mono uppercase tracking-[0.2em] text-[#8B7E72]">{{ strtoupper($restaurant->shop_name) }}</div>
                <h3 class="text-xl font-black text-[#181411]">How was your <span class="text-[#EA580C]">meal?</span></h3>
                <div class="flex items-center justify-center gap-2">
                    @for($s = 1; $s <= 5; $s++)
                        <button type="button" @click="submitMealReview({{ $s }})"
                                :class="mealRating >= {{ $s }} ? 'text-[#EA580C]' : 'text-[#D6CFC5]'"
                                class="text-3xl transition hover:scale-110 cursor-pointer">★</button>
                    @endfor
                </div>
                <p x-show="reviewSubmitted" class="text-xs font-bold text-emerald-700">Review posted ✓ (<span x-text="mealRating + '.0'"></span> / 5)</p>
            </div>
        </section>
    </main>

    {{-- Floating Dark Sticky Cart Bar matching Video 00:15 ("4 ITEMS · ₹1,200  Place order ->") --}}
    <div x-show="cart.length > 0" x-cloak class="fixed bottom-4 inset-x-0 z-40 px-4">
        <div class="max-w-3xl mx-auto">
            <button type="button" @click="cartOpen = true"
                    class="w-full min-h-[54px] rounded-2xl bg-[#151210] text-white px-5 py-3 flex items-center justify-between shadow-2xl border border-white/10 cursor-pointer">
                <span class="text-xs font-mono font-bold tracking-wider uppercase">
                    <span x-text="cartTotalQty"></span> ITEMS · ₹<span x-text="formatMoney(cartSubtotalPaise)"></span>
                </span>
                <span class="text-sm font-black text-white">Place order →</span>
            </button>
        </div>
    </div>

    {{-- SCREEN 02 BOTTOM SHEET: DISH CUSTOMIZER (Allergens, Spice, Size, Deal/Extras) --}}
    <div x-show="customizingDish" x-cloak class="fixed inset-0 z-50 bg-black/60 flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div class="bg-[#FBF8F3] text-[#181411] w-full sm:max-w-md rounded-t-[28px] sm:rounded-[28px] max-h-[90vh] overflow-y-auto p-5 space-y-4 shadow-2xl">
            <div class="flex justify-end">
                <button type="button" @click="customizingDish = null" class="w-8 h-8 rounded-full bg-[#EFE7DC] text-xs font-black">✕</button>
            </div>

            <div class="text-center space-y-1">
                <template x-if="customizingDish && customizingDish.image_url">
                    <img :src="customizingDish.image_url" :alt="customizingDish.title" class="w-24 h-24 rounded-full object-cover mx-auto border border-[#EAE2D6] mb-2">
                </template>
                <h3 class="text-xl font-black text-[#181411]" x-text="customizingDish?.title"></h3>
                <div class="text-base font-black text-[#EA580C]">₹<span x-text="formatMoney(customizerUnitPricePaise())"></span></div>
                <p class="text-xs text-[#7D7166]" x-text="customizingDish?.description"></p>
            </div>

            {{-- Hairline Rows matching Video 00:16–00:21 --}}
            <div class="divide-y divide-[#EAE2D6] border-y border-[#EAE2D6] text-xs">
                <template x-if="customizingDish && customizingDish.allergens.length > 0">
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-[#8B7E72]">ALLERGENS</span>
                        <span class="font-bold text-[#181411]" x-text="customizingDish.allergens.map(a => a.replace('_', ' ')).join(' · ')"></span>
                    </div>
                </template>
                <template x-if="customizingDish && customizingDish.spice_level">
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-[#8B7E72]">SPICE</span>
                        <span class="font-bold capitalize text-[#EA580C]" x-text="'🌶️ ' + customizingDish.spice_level"></span>
                    </div>
                </template>
                <template x-if="customizingDish && customizingDish.variants.length > 0">
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-[#8B7E72]">SIZE</span>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="v in customizingDish.variants" :key="v.id">
                                <button type="button" @click="selectedVariantId = v.id"
                                        :class="Number(selectedVariantId) === Number(v.id) ? 'bg-[#EA580C] text-white' : 'bg-[#F0E9DF] text-[#181411]'"
                                        class="px-3 py-1 rounded-full text-xs font-extrabold transition" x-text="v.label"></button>
                            </template>
                        </div>
                    </div>
                </template>
                <template x-if="customizingDish && customizingDish.modifiers.length > 0">
                    <div class="py-2.5 space-y-1.5">
                        <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-[#8B7E72] block">DEALS &amp; ADD-ONS</span>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="m in customizingDish.modifiers" :key="m.id">
                                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border cursor-pointer text-xs font-bold"
                                       :class="selectedModifierIds.includes(m.id) ? 'border-[#EA580C] bg-[#FFF2E8] text-[#EA580C]' : 'border-[#EAE2D6] bg-white'">
                                    <input type="checkbox" :value="m.id" x-model="selectedModifierIds" class="hidden">
                                    <span x-text="'+ ' + m.name"></span>
                                    <span x-show="m.price_delta > 0" x-text="'₹' + (m.price_delta/100)"></span>
                                </label>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <input type="text" x-model="itemInstructions" maxlength="255" placeholder="Special kitchen note (e.g., less spicy, no onion)"
                   class="w-full min-h-[40px] rounded-xl bg-white border border-[#EAE2D6] px-3 text-xs outline-none">

            <div class="flex items-center gap-3">
                <div class="flex items-center gap-2 bg-white border border-[#EAE2D6] rounded-xl px-2 py-1">
                    <button type="button" @click="itemQty = Math.max(1, itemQty - 1)" class="w-7 h-7 font-black">-</button>
                    <span class="w-5 text-center text-xs font-black" x-text="itemQty"></span>
                    <button type="button" @click="itemQty++" class="w-7 h-7 font-black">+</button>
                </div>
                <button type="button" @click="confirmAddToCart()"
                        class="flex-1 min-h-[46px] rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-black shadow-md transition">
                    Add to order · ₹<span x-text="formatMoney(customizerUnitPricePaise() * itemQty)"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- Cart Review & Order Submission Modal --}}
    <div x-show="cartOpen" x-cloak class="fixed inset-0 z-50 bg-black/60 flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div class="bg-[#FBF8F3] text-[#181411] w-full sm:max-w-md rounded-t-[28px] sm:rounded-[28px] max-h-[92vh] overflow-y-auto p-5 space-y-4 shadow-2xl">
            <div class="flex items-center justify-between border-b border-[#EAE2D6] pb-3">
                <h3 class="text-base font-black">Confirm Table Order ({{ $table->label }})</h3>
                <button type="button" @click="cartOpen = false" class="w-8 h-8 rounded-full bg-[#EFE7DC] text-xs font-black">✕</button>
            </div>

            <div class="space-y-2">
                <template x-for="(ci, idx) in cart" :key="idx">
                    <div class="flex items-center justify-between gap-2 bg-white border border-[#EAE2D6] rounded-xl p-3">
                        <div class="min-w-0">
                            <div class="text-xs font-extrabold truncate" x-text="ci.title"></div>
                            <div class="text-[11px] text-[#7D7166]" x-show="ci.instructions" x-text="ci.instructions"></div>
                            <div class="text-xs font-black text-[#EA580C]">₹<span x-text="formatMoney(ci.unitPrice * ci.quantity)"></span></div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="updateCartQty(idx, -1)" class="w-7 h-7 rounded-lg bg-[#F0E9DF] text-xs font-black">-</button>
                            <span class="w-5 text-center text-xs font-bold" x-text="ci.quantity"></span>
                            <button type="button" @click="updateCartQty(idx, 1)" class="w-7 h-7 rounded-lg bg-[#F0E9DF] text-xs font-black">+</button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="space-y-2.5 pt-2 border-t border-[#EAE2D6]">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" x-model="guestName" placeholder="Your Name" class="min-h-[40px] rounded-xl bg-white border border-[#EAE2D6] px-3 text-xs">
                    <input type="number" min="1" max="30" x-model.number="guestCount" placeholder="Guests" class="min-h-[40px] rounded-xl bg-white border border-[#EAE2D6] px-3 text-xs">
                </div>
                <textarea x-model="orderAllergyNotes" rows="2" placeholder="Severe food allergies? (Kitchen must acknowledge)"
                          class="w-full rounded-xl border border-rose-300 bg-rose-50/50 px-3 py-2 text-xs"></textarea>
                <input type="text" x-model="orderKitchenNotes" placeholder="Notes for chef..."
                       class="w-full min-h-[40px] rounded-xl bg-white border border-[#EAE2D6] px-3 text-xs">
            </div>

            <button type="button" :disabled="submittingOrder" @click="submitTableOrder()"
                    class="w-full min-h-[48px] rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] disabled:opacity-50 text-white text-sm font-black shadow-lg">
                <span x-text="submittingOrder ? 'Sending to Kitchen...' : ('Place Order · ₹' + formatMoney(cartSubtotalPaise))"></span>
            </button>
        </div>
    </div>

    {{-- WHILE YOU WAIT MODAL: WiFi / Rewards / Spice Quiz --}}
    <div x-show="waitModal" x-cloak class="fixed inset-0 z-50 bg-black/70 flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div class="bg-[#FBF8F3] text-[#181411] w-full sm:max-w-md rounded-t-[28px] sm:rounded-[28px] p-5 space-y-4 shadow-2xl">
            <div class="flex items-center justify-between border-b border-[#EAE2D6] pb-2">
                <span class="text-xs font-mono font-bold uppercase tracking-wider text-[#8B7E72]" x-text="waitModal === 'wifi' ? 'FREE WIFI' : (waitModal === 'rewards' ? 'LOYALTY REWARDS' : 'WHILE YOU WAIT · SPICE QUIZ')"></span>
                <button type="button" @click="waitModal = null" class="w-8 h-8 rounded-full bg-[#EFE7DC] text-xs font-black">✕</button>
            </div>

            {{-- WiFi Sheet (Matches Video 00:37) --}}
            <div x-show="waitModal === 'wifi'" class="space-y-3 text-center">
                @if(!empty($settings?->wifi_ssid))
                    <div class="text-lg font-black">{{ $settings->wifi_ssid }}</div>
                    <div class="rounded-xl bg-[#F0E9DF] px-4 py-3 font-mono text-sm font-bold flex items-center justify-between">
                        <span class="text-[10px] text-[#7D7166]">PASSWORD</span>
                        <span>{{ $settings->wifi_password ?: 'Open Network (No Password)' }}</span>
                    </div>
                    @if(!empty($settings->wifi_password))
                        <button type="button" @click="copyWifi(@js($settings->wifi_password))"
                                class="w-full min-h-[44px] rounded-xl bg-emerald-600 text-white text-xs font-black">
                            <span x-text="wifiCopied ? 'Copied ✓' : 'Copy Wi-Fi Password'"></span>
                        </button>
                    @endif
                @else
                    <p class="text-xs text-[#7D7166] py-3">Wi-Fi credentials are not configured yet. Tap Call Waiter if you need the restaurant password.</p>
                @endif
            </div>

            {{-- Rewards Sheet (Matches Video 00:39) --}}
            <div x-show="waitModal === 'rewards'" class="space-y-3 text-center">
                <h3 class="text-lg font-black">Every meal <span class="text-[#EA580C]">earns points</span></h3>
                <div class="text-4xl font-black text-[#181411]">{{ (int) ($loyaltyPoints ?? 0) }} <span class="text-xs font-mono text-[#7D7166]">PTS</span></div>
                <p class="text-xs text-[#7D7166]">
                    @auth
                        Points are synced automatically with your K71 Food account at {{ $restaurant->shop_name }}.
                    @else
                        Sign in with your K71 account to collect loyalty points on dine-in orders.
                    @endauth
                </p>
            </div>

            {{-- Spice Quiz Sheet (Matches Video 00:41) --}}
            <div x-show="waitModal === 'game'" class="space-y-3 rounded-2xl bg-[#111114] text-white p-4">
                <div class="flex justify-between text-[10px] font-mono uppercase text-white/50">
                    <span>{{ $table->label }}</span>
                    <span>SPICE QUIZ</span>
                </div>
                <p class="text-sm font-extrabold" x-text="triviaQuestions[triviaIdx].q"></p>
                <div class="grid grid-cols-1 gap-2">
                    <template x-for="(opt, idx) in triviaQuestions[triviaIdx].opts" :key="idx">
                        <button type="button" @click="answerTrivia(idx)"
                                class="min-h-[40px] px-3 py-2 rounded-xl bg-white/10 hover:bg-[#EA580C] text-left text-xs font-bold transition"
                                x-text="opt"></button>
                    </template>
                </div>
                <div x-show="scoreboard.length > 0" class="space-y-1 pt-2 border-t border-white/10">
                    <template x-for="row in scoreboard" :key="row.id">
                        <div class="flex justify-between text-xs">
                            <span class="font-bold" x-text="row.guest_name"></span>
                            <span class="font-black text-[#EA580C]" x-text="row.score + ' pts'"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function k71DineInApp() {
    return {
        activeTab: 'menu',
        menuMap: @json($menuPayload),
        searchQuery: '',
        selectedSection: 'all',
        dietaryFilter: 'all',
        excludedAllergens: [],
        cart: [],
        cartOpen: false,
        customizingDish: null,
        selectedVariantId: null,
        selectedModifierIds: [],
        itemInstructions: '',
        itemQty: 1,
        guestName: @json(session("k71_table_guest_{$table->id}", '')),
        guestCount: {{ (int) ($session->guest_count ?? 1) }},
        orderAllergyNotes: '',
        orderKitchenNotes: '',
        submittingOrder: false,
        liveOrders: @json($sessionOrders->values()),
        liveServiceRequests: @json($serviceRequests->values()),
        bill: @json($bill),
        splitMode: @json($bill?->split_mode ?? 'none'),
        splitWays: {{ (int) ($bill?->split_config_json['ways'] ?? 2) }},
        selectedTipPct: 0,
        receiptEmail: '',
        customServiceNote: '',
        syncHealthy: true,
        toastMessage: '',
        toastType: 'success',
        waitModal: null,
        wifiCopied: false,
        mealRating: {{ (int) ($tableReview?->rating ?? 0) }},
        reviewSubmitted: {{ $tableReview ? 'true' : 'false' }},
        nowTs: Date.now(),
        triviaIdx: 0,
        scoreboard: @json($gameSession?->scores ?? []),
        triviaQuestions: [
            { q: 'Which spice gives traditional Hyderabadi biryani its golden aroma?', opts: ['Saffron', 'Paprika', 'Oregano', 'Nutmeg'], ans: 0 },
            { q: 'Paneer is a fresh acid-set dairy cheese commonly paired with which herb?', opts: ['Rosemary', 'Kasuri Methi', 'Dill', 'Sage'], ans: 1 },
            { q: 'What temperature range keeps cold kitchen salads food-safe?', opts: ['20°C to 25°C', 'Below 5°C', '35°C', '15°C'], ans: 1 }
        ],
        csrfToken() {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        },
        init() {
            setInterval(() => { this.nowTs = Date.now(); }, 1000);
            setInterval(() => this.refreshLive(), 6000);
        },
        notify(msg, type = 'success') {
            this.toastMessage = msg;
            this.toastType = type;
        },
        formatMoney(paise) {
            return (Number(paise || 0) / 100).toFixed(0);
        },
        get latestOrder() {
            return this.liveOrders.length > 0 ? this.liveOrders[0] : null;
        },
        get latestOrderStage() {
            const o = this.latestOrder;
            if (!o) return 'none';
            if (o.status === 'ready_for_pickup' || o.food_fulfillment_stage === 'ready') return 'ready';
            if (o.status === 'processing' || o.food_fulfillment_stage === 'preparing') return 'preparing';
            return 'placed';
        },
        waitCountdownSecondsLeft() {
            const o = this.latestOrder;
            if (!o || !o.created_at) return {{ (int) ($settings?->avg_prep_time_mins ?? 20) }} * 60;
            const prepTotalSec = {{ (int) ($settings?->avg_prep_time_mins ?? 20) }} * 60;
            const elapsed = Math.floor((this.nowTs - new Date(o.created_at).getTime()) / 1000);
            return Math.max(0, prepTotalSec - elapsed);
        },
        waitCountdownText() {
            if (!this.latestOrder) return '--:--';
            if (this.latestOrderStage === 'ready') return '00:00';
            const left = this.waitCountdownSecondsLeft();
            return String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
        },
        waitProgressDashOffset() {
            if (!this.latestOrder) return 326.7;
            if (this.latestOrderStage === 'ready') return 0;
            const total = {{ (int) ($settings?->avg_prep_time_mins ?? 20) }} * 60;
            const frac = Math.min(1, Math.max(0.08, 1 - (this.waitCountdownSecondsLeft() / Math.max(60, total))));
            return (326.7 * (1 - frac)).toFixed(1);
        },
        get billTotalPaise() {
            return this.bill ? Number(this.bill.total_paise || 0) : 0;
        },
        get billRemainingPaise() {
            if (!this.bill) return 0;
            return Math.max(0, Number(this.bill.total_paise || 0) - Number(this.bill.paid_paise || 0));
        },
        get payableSharePaise() {
            const rem = this.billRemainingPaise;
            return this.splitMode === 'equal' ? Math.ceil(rem / Math.max(2, this.splitWays)) : rem;
        },
        get cartTotalQty() {
            return this.cart.reduce((sum, i) => sum + Number(i.quantity || 1), 0);
        },
        get cartSubtotalPaise() {
            return this.cart.reduce((sum, i) => sum + (Number(i.unitPrice || 0) * Number(i.quantity || 1)), 0);
        },
        toggleAllergenExclude(key) {
            if (this.excludedAllergens.includes(key)) {
                this.excludedAllergens = this.excludedAllergens.filter(k => k !== key);
            } else {
                this.excludedAllergens.push(key);
            }
        },
        dishMatchesFilter(dishId, searchText, diet, allergens) {
            if (this.searchQuery.trim() !== '' && !searchText.includes(this.searchQuery.trim().toLowerCase())) return false;
            if (this.dietaryFilter === 'veg' && !['veg', 'pure_veg', 'vegan', 'jain'].includes(diet)) return false;
            if (this.excludedAllergens.length > 0 && Array.isArray(allergens)) {
                for (const alg of allergens) {
                    if (this.excludedAllergens.includes(alg)) return false;
                }
            }
            return true;
        },
        openDishCustomizer(dishId) {
            const dish = this.menuMap[dishId];
            if (!dish) return;
            this.customizingDish = dish;
            this.selectedVariantId = dish.variants.length > 0 ? dish.variants[0].id : null;
            this.selectedModifierIds = [];
            this.itemInstructions = '';
            this.itemQty = 1;
        },
        customizerUnitPricePaise() {
            const d = this.customizingDish;
            if (!d) return 0;
            let unit = d.base_price;
            if (this.selectedVariantId) {
                const v = d.variants.find(x => Number(x.id) === Number(this.selectedVariantId));
                if (v) unit = v.price;
            }
            for (const mid of this.selectedModifierIds) {
                const m = d.modifiers.find(x => Number(x.id) === Number(mid));
                if (m) unit += Number(m.price_delta || 0);
            }
            return unit;
        },
        confirmAddToCart() {
            const d = this.customizingDish;
            if (!d) return;
            this.cart.push({
                product_id: d.id,
                title: d.title,
                variant_id: this.selectedVariantId,
                selected_modifiers: [...this.selectedModifierIds],
                quantity: this.itemQty,
                unitPrice: this.customizerUnitPricePaise(),
                instructions: this.itemInstructions
            });
            this.customizingDish = null;
            this.notify(d.title + ' added to order.');
        },
        updateCartQty(idx, delta) {
            const row = this.cart[idx];
            if (!row) return;
            row.quantity += delta;
            if (row.quantity <= 0) this.cart.splice(idx, 1);
        },
        async submitTableOrder() {
            if (this.submittingOrder || this.cart.length === 0) return;
            this.submittingOrder = true;
            try {
                const res = await fetch(@json(route('food.table.order', $table->qr_token)), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body: JSON.stringify({
                        idempotency_key: 'tbl_' + Date.now() + '_' + Math.random().toString(36).slice(2, 8),
                        guest_name: this.guestName || 'Table Guest',
                        guest_count: this.guestCount || 1,
                        allergy_notes: this.orderAllergyNotes || null,
                        kitchen_notes: this.orderKitchenNotes || null,
                        items: this.cart.map(c => ({
                            product_id: c.product_id,
                            variant_id: c.variant_id,
                            selected_modifiers: c.selected_modifiers,
                            quantity: c.quantity,
                            special_instructions: c.instructions || null
                        }))
                    })
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    this.notify(data.message || 'Could not submit order.', 'error');
                } else {
                    this.cart = [];
                    this.cartOpen = false;
                    this.orderAllergyNotes = '';
                    this.orderKitchenNotes = '';
                    this.activeTab = 'wait';
                    this.notify(data.message || 'Order placed!');
                    await this.refreshLive();
                }
            } catch (e) {
                this.notify('Network error while sending order. Please retry.', 'error');
            } finally {
                this.submittingOrder = false;
            }
        },
        async quickServiceCall(type) {
            try {
                const res = await fetch(@json(route('food.table.service_request', $table->qr_token)), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body: JSON.stringify({
                        request_type: type,
                        custom_message: type === 'custom' ? this.customServiceNote : null,
                        urgency: type === 'order_help' ? 'urgent' : 'normal'
                    })
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    this.notify(data.message || 'Unable to send request.', 'error');
                } else {
                    this.customServiceNote = '';
                    this.notify(data.message || 'Waiter notified!');
                    await this.refreshLive();
                }
            } catch (e) {
                this.notify('Connection failed sending staff request.', 'error');
            }
        },
        setSplitWays(ways) {
            if (ways <= 1) {
                this.splitMode = 'none';
                this.splitWays = 2;
            } else {
                this.splitMode = 'equal';
                this.splitWays = ways;
            }
            this.applyTipAndSplit(this.bill ? this.bill.tip_paise : 0, this.splitMode, this.splitWays);
        },
        applyTipPercent(pct) {
            this.selectedTipPct = pct;
            const sub = this.bill ? Number(this.bill.subtotal_paise || 0) : 0;
            const tipPaise = Math.round(sub * (pct / 100));
            this.applyTipAndSplit(tipPaise, this.splitMode, this.splitWays);
        },
        async applyTipAndSplit(tipPaise, mode, ways) {
            try {
                const res = await fetch(@json(route('food.table.settle', $table->qr_token)), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body: JSON.stringify({
                        tip_paise: Number(tipPaise || 0),
                        split_mode: mode || 'none',
                        split_ways: Number(ways || 2)
                    })
                });
                const data = await res.json();
                if (data.success && data.bill) this.bill = data.bill;
            } catch (e) {}
        },
        async submitGuestBillIntent(method) {
            const amount = this.payableSharePaise;
            if (amount <= 0) return;
            try {
                const res = await fetch(@json(route('food.table.settle', $table->qr_token)), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body: JSON.stringify({
                        pay_amount_paise: amount,
                        payment_method: method,
                        guest_name: this.guestName || 'Table Guest',
                        idempotency_key: 'pay_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7)
                    })
                });
                const data = await res.json();
                if (data.success) {
                    this.bill = data.bill;
                    this.notify('Payment request submitted — waiter/cashier will confirm.');
                } else {
                    this.notify(data.message || 'Unable to submit payment request.', 'error');
                }
            } catch (e) {
                this.notify('Network error submitting payment request.', 'error');
            }
        },
        async requestDigitalReceipt(channel) {
            try {
                const res = await fetch(@json(route('food.table.receipt', $table->qr_token)), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body: JSON.stringify({ channel, email: this.receiptEmail || null })
                });
                const data = await res.json();
                this.notify(data.message || (data.success ? 'Receipt generated!' : 'Receipt failed'), data.success ? 'success' : 'error');
            } catch (e) {
                this.notify('Unable to request receipt.', 'error');
            }
        },
        async submitMealReview(stars) {
            this.mealRating = stars;
            try {
                const res = await fetch(@json(route('food.table.review', $table->qr_token)), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body: JSON.stringify({ rating: stars })
                });
                const data = await res.json();
                if (data.success) {
                    this.reviewSubmitted = true;
                    this.notify(data.message);
                } else {
                    this.notify(data.message || 'Could not save review.', 'error');
                }
            } catch (e) {
                this.notify('Network error saving rating.', 'error');
            }
        },
        copyWifi(pw) {
            if (navigator.clipboard) navigator.clipboard.writeText(pw);
            this.wifiCopied = true;
            setTimeout(() => { this.wifiCopied = false; }, 2500);
        },
        async answerTrivia(optIdx) {
            const q = this.triviaQuestions[this.triviaIdx];
            const pts = optIdx === q.ans ? 20 : 5;
            try {
                const res = await fetch(@json(route('food.table.game', $table->qr_token)), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken() },
                    body: JSON.stringify({ guest_name: this.guestName || 'Player', points_earned: pts })
                });
                const data = await res.json();
                if (data.success) {
                    this.scoreboard = data.scoreboard || [];
                    this.notify(optIdx === q.ans ? 'Correct! +20 pts' : '+5 pts');
                    this.triviaIdx = (this.triviaIdx + 1) % this.triviaQuestions.length;
                }
            } catch (e) {}
        },
        async refreshLive() {
            try {
                const res = await fetch(@json(route('food.table.live', $table->qr_token)), { headers: { 'Accept': 'application/json' } });
                if (!res.ok) { this.syncHealthy = false; return; }
                const data = await res.json();
                if (data.success) {
                    this.syncHealthy = true;
                    this.liveOrders = data.orders || [];
                    this.liveServiceRequests = data.service_requests || [];
                    if (data.bill) this.bill = data.bill;
                }
            } catch (e) {
                this.syncHealthy = false;
            }
        }
    };
}
</script>
</x-layouts.food>
