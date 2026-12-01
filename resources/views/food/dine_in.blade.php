<x-layouts.food :title="$table->label . ' — ' . $restaurant->shop_name">
@php
    $currency = '₹';
    $menuPayload = $groupedMenu->flatten()->map(function ($dish) {
        return [
            'id' => $dish->id,
            'title' => $dish->title,
            'description' => strip_tags((string) $dish->description),
            'base_price' => (int) $dish->base_price,
            'dietary_label' => $dish->dietary_label_resolved ?? $dish->dietary_label ?? 'veg',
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
                'name' => $m->name,
                'price_delta' => (int) $m->price_delta,
                'group_name' => $m->optionGroup?->name ?? 'Add-ons',
            ])->values(),
        ];
    })->keyBy('id');
@endphp

<div x-data="k71DineInApp()"
     x-init="init()"
     class="min-h-screen bg-slate-50 pb-28 overflow-x-hidden">

    {{-- Top Table Session Header --}}
    <div class="bg-slate-950 text-white border-b border-slate-800">
        <div class="max-w-5xl mx-auto px-4 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-orange-500/20 border border-orange-400/40 text-orange-200 text-xs font-bold">
                        🪑 {{ $table->label }}
                    </span>
                    @if($table->area)
                        <span class="text-xs text-slate-300 font-medium">{{ $table->area->name }}</span>
                    @endif
                    <span class="text-[11px] font-mono text-slate-400">Session #{{ $session->session_code }}</span>
                </div>
                <h1 class="text-lg sm:text-2xl font-extrabold tracking-tight truncate">{{ $restaurant->shop_name }}</h1>
                <p class="text-xs text-slate-300 mt-0.5">
                    QR Dine-In Ordering · Avg prep ~{{ (int) ($settings?->avg_prep_time_mins ?? 25) }} mins
                    @if($settings?->is_pure_veg) · <span class="text-emerald-300 font-semibold">100% Pure Veg</span>@endif
                </p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <button type="button" @click="quickServiceCall('waiter')"
                        class="min-h-[42px] px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold border border-white/15 transition">
                    🔔 Call Waiter
                </button>
                <button type="button" @click="activeTab = 'bill'"
                        class="min-h-[42px] px-3.5 py-2 rounded-xl bg-orange-600 hover:bg-orange-500 text-white text-xs font-bold shadow-sm transition">
                    🧾 Bill · ₹<span x-text="formatMoney(billTotalPaise)">{{ number_format(($bill?->total_paise ?? 0) / 100, 2) }}</span>
                </button>
            </div>
        </div>

        {{-- Navigation Tabs --}}
        <div class="max-w-5xl mx-auto px-4 flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-2">
            <button type="button" @click="activeTab = 'menu'"
                    :class="activeTab === 'menu' ? 'bg-white text-slate-900' : 'text-slate-300 hover:text-white hover:bg-white/10'"
                    class="shrink-0 min-h-[40px] px-3.5 py-2 rounded-xl text-xs font-bold transition">
                🍽️ Menu
            </button>
            <button type="button" @click="activeTab = 'orders'"
                    :class="activeTab === 'orders' ? 'bg-white text-slate-900' : 'text-slate-300 hover:text-white hover:bg-white/10'"
                    class="shrink-0 min-h-[40px] px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5">
                <span>🍳 Kitchen & Orders</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-orange-500 text-white" x-text="liveOrders.length">{{ $sessionOrders->count() }}</span>
            </button>
            <button type="button" @click="activeTab = 'service'"
                    :class="activeTab === 'service' ? 'bg-white text-slate-900' : 'text-slate-300 hover:text-white hover:bg-white/10'"
                    class="shrink-0 min-h-[40px] px-3.5 py-2 rounded-xl text-xs font-bold transition">
                🙋 Service Desk
            </button>
            <button type="button" @click="activeTab = 'bill'"
                    :class="activeTab === 'bill' ? 'bg-white text-slate-900' : 'text-slate-300 hover:text-white hover:bg-white/10'"
                    class="shrink-0 min-h-[40px] px-3.5 py-2 rounded-xl text-xs font-bold transition">
                💳 Bill & Split
            </button>
            @if($settings?->table_games_enabled)
                <button type="button" @click="activeTab = 'game'"
                        :class="activeTab === 'game' ? 'bg-white text-slate-900' : 'text-slate-300 hover:text-white hover:bg-white/10'"
                        class="shrink-0 min-h-[40px] px-3.5 py-2 rounded-xl text-xs font-bold transition">
                    🎮 Table Trivia
                </button>
            @endif
        </div>
    </div>

    {{-- Feedback Banner --}}
    <div class="max-w-5xl mx-auto px-4 mt-4 space-y-2" x-cloak x-show="toastMessage">
        <div :class="toastType === 'error' ? 'bg-red-50 border-red-200 text-red-800' : 'bg-emerald-50 border-emerald-200 text-emerald-900'"
             class="rounded-2xl border px-4 py-3 text-sm font-semibold flex items-center justify-between gap-2">
            <span x-text="toastMessage"></span>
            <button type="button" @click="toastMessage = ''" class="text-xs opacity-70 hover:opacity-100">✕</button>
        </div>
    </div>

    @if(session('success'))
        <div class="max-w-5xl mx-auto px-4 mt-4">
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 text-emerald-900 px-4 py-3 text-sm font-semibold">
                {{ session('success') }}
            </div>
        </div>
    @endif

    <div class="max-w-5xl mx-auto px-4 py-5">

        {{-- TAB 1: MENU --}}
        <div x-show="activeTab === 'menu'" class="space-y-5">
            @if(!empty($settings?->allergen_cross_contact_disclaimer))
                <div class="rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-900 flex items-start gap-2.5">
                    <span class="text-base leading-none">⚠️</span>
                    <div>
                        <span class="font-bold block mb-0.5">Allergen & Cross-Contact Notice</span>
                        <span>{{ $settings->allergen_cross_contact_disclaimer }}</span>
                    </div>
                </div>
            @endif

            {{-- Search & Dietary / Allergen Exclusion Bar --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-3.5 space-y-3 shadow-xs">
                <div class="flex flex-col sm:flex-row gap-2.5">
                    <input type="text" x-model="searchQuery" placeholder="Search dishes, ingredients..."
                           class="flex-1 min-h-[42px] rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-orange-500 outline-none">
                    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                        <button type="button" @click="dietaryFilter = 'all'"
                                :class="dietaryFilter === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700'"
                                class="shrink-0 min-h-[38px] px-3 rounded-xl text-xs font-bold">All</button>
                        <button type="button" @click="dietaryFilter = 'veg'"
                                :class="dietaryFilter === 'veg' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-800'"
                                class="shrink-0 min-h-[38px] px-3 rounded-xl text-xs font-bold">🟢 Veg</button>
                        <button type="button" @click="dietaryFilter = 'vegan'"
                                :class="dietaryFilter === 'vegan' ? 'bg-teal-600 text-white' : 'bg-teal-50 text-teal-800'"
                                class="shrink-0 min-h-[38px] px-3 rounded-xl text-xs font-bold">🌱 Vegan</button>
                        <button type="button" @click="dietaryFilter = 'jain'"
                                :class="dietaryFilter === 'jain' ? 'bg-lime-700 text-white' : 'bg-lime-50 text-lime-800'"
                                class="shrink-0 min-h-[38px] px-3 rounded-xl text-xs font-bold">Jain</button>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pt-1 border-t border-slate-100">
                    <span class="text-[11px] font-bold uppercase text-slate-500 shrink-0 mr-1">Exclude Allergens:</span>
                    @foreach($allergenCatalog as $algKey => $algLabel)
                        <button type="button" @click="toggleAllergenExclude('{{ $algKey }}')"
                                :class="excludedAllergens.includes('{{ $algKey }}') ? 'bg-red-600 text-white border-red-600' : 'bg-slate-50 text-slate-600 border-slate-200'"
                                class="shrink-0 px-2.5 py-1 rounded-lg border text-[11px] font-semibold transition">
                            No {{ $algLabel }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Menu Sections --}}
            @forelse($groupedMenu as $sectionName => $dishes)
                <div class="space-y-3">
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-900 flex items-center justify-between border-b border-slate-200 pb-1.5">
                        <span>{{ $sectionName }}</span>
                        <span class="text-xs font-semibold text-slate-500">{{ $dishes->count() }} items</span>
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        @foreach($dishes as $dish)
                            @php
                                $diet = $dish->dietary_label_resolved ?? $dish->dietary_label ?? 'veg';
                                $dishImg = $dish->images->first()?->path ?? null;
                                $isAvail = $dish->is_dish_available && $dish->status === 'active';
                                $allergens = $dish->allergens_list;
                            @endphp
                            <div x-show="dishMatchesFilter({{ $dish->id }}, @js(strtolower($dish->title . ' ' . strip_tags((string)$dish->description))), '{{ $diet }}', @js($allergens))"
                                 class="bg-white rounded-2xl border border-slate-200 p-3.5 flex gap-3 shadow-xs {{ !$isAvail ? 'opacity-60' : '' }}">
                                <div class="flex-1 min-w-0 flex flex-col justify-between">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase {{ in_array($diet, ['non_veg', 'egg']) ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                                {{ str_replace('_', ' ', $diet) }}
                                            </span>
                                            <span class="text-[11px] text-slate-500 font-medium">⏱ {{ (int) ($dish->prep_time_mins ?? 15) }}m</span>
                                            @if($dish->is_allergen_free_verified)
                                                <span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold">Allergen Checked</span>
                                            @endif
                                        </div>
                                        <h3 class="text-sm sm:text-base font-bold text-slate-900 leading-snug">{{ $dish->title }}</h3>
                                        @if($dish->description)
                                            <p class="text-xs text-slate-600 line-clamp-2 mt-1">{{ strip_tags((string) $dish->description) }}</p>
                                        @endif
                                        @if(!empty($allergens))
                                            <div class="flex flex-wrap gap-1 mt-1.5">
                                                @foreach($allergens as $alg)
                                                    <span class="px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-semibold">
                                                        Contains {{ ucfirst(str_replace('_', ' ', $alg)) }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                        @if($dish->cross_contact_warning)
                                            <p class="text-[10px] text-amber-700 mt-1">{{ $dish->cross_contact_warning }}</p>
                                        @endif
                                    </div>
                                    <div class="flex items-center justify-between gap-2 mt-3 pt-2 border-t border-slate-100">
                                        <span class="text-sm sm:text-base font-extrabold text-slate-900">₹{{ number_format($dish->base_price / 100, 2) }}</span>
                                        @if($isAvail)
                                            <button type="button" @click="openDishCustomizer({{ $dish->id }})"
                                                    class="min-h-[38px] px-4 py-1.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold transition">
                                                + Add
                                            </button>
                                        @else
                                            <span class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-500 text-xs font-bold">Unavailable</span>
                                        @endif
                                    </div>
                                </div>
                                @if($dishImg)
                                    <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-xl overflow-hidden bg-slate-100 shrink-0">
                                        <img src="{{ Str::startsWith($dishImg, ['http://', 'https://']) ? $dishImg : asset('storage/' . ltrim($dishImg, '/')) }}"
                                             alt="{{ $dish->title }}" class="w-full h-full object-cover">
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-600">
                    No active dishes published on this menu yet.
                </div>
            @endforelse
        </div>

        {{-- TAB 2: LIVE ORDERS & KITCHEN STATUS --}}
        <div x-show="activeTab === 'orders'" x-cloak class="space-y-4">
            <div class="flex items-center justify-between gap-2 bg-white rounded-2xl border border-slate-200 px-4 py-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Live Kitchen Progress</h2>
                    <p class="text-xs text-slate-500">Updates automatically every few seconds across all your table orders.</p>
                </div>
                <span :class="syncHealthy ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700'"
                      class="px-2.5 py-1 rounded-full text-[11px] font-bold">
                    <span x-text="syncHealthy ? '● Live Sync Active' : '● Reconnecting...'"></span>
                </span>
            </div>

            <template x-if="liveOrders.length === 0">
                <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-600">
                    No orders sent to the kitchen for this table yet. Add dishes from the Menu tab to start dining!
                </div>
            </template>

            <div class="space-y-3">
                <template x-for="ord in liveOrders" :key="ord.id">
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 shadow-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                            <div>
                                <span class="text-sm font-extrabold text-slate-900" x-text="'Order #' + ord.order_number"></span>
                                <span class="ml-2 px-2 py-0.5 rounded-full text-[11px] font-bold uppercase bg-orange-100 text-orange-800" x-text="(ord.food_fulfillment_stage || ord.status || 'placed').replace('_', ' ')"></span>
                            </div>
                            <span class="text-sm font-extrabold text-slate-900">₹<span x-text="formatMoney(ord.total_amount)"></span></span>
                        </div>
                        <div class="space-y-2">
                            <template x-for="it in (ord.items || [])" :key="it.id">
                                <div class="flex items-center justify-between gap-2 text-xs bg-slate-50 rounded-xl px-3 py-2">
                                    <div class="min-w-0">
                                        <span class="font-bold text-slate-900" x-text="it.quantity + 'x ' + ((it.snapshot && it.snapshot.title) || 'Dish')"></span>
                                        <span x-show="it.kitchen_station" class="ml-1.5 text-[10px] text-slate-500" x-text="'[' + (it.kitchen_station ? it.kitchen_station.name : '') + ']'"></span>
                                    </div>
                                    <span class="shrink-0 px-2 py-0.5 rounded-md font-bold uppercase text-[10px]"
                                          :class="{
                                              'bg-slate-200 text-slate-700': it.kds_status === 'queued',
                                              'bg-amber-100 text-amber-800': it.kds_status === 'preparing',
                                              'bg-emerald-100 text-emerald-800': it.kds_status === 'ready' || it.kds_status === 'served',
                                              'bg-red-100 text-red-700': it.kds_status === 'cancelled'
                                          }"
                                          x-text="it.kds_status"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- TAB 3: WAITER CALL & SERVICE REQUESTS --}}
        <div x-show="activeTab === 'service'" x-cloak class="space-y-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3">
                <h2 class="text-base font-extrabold text-slate-900">Quick Table Assistance</h2>
                <p class="text-xs text-slate-600">Tap any request below to alert your waiter immediately.</p>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                    @foreach($serviceRequestTypes as $reqKey => $reqLabel)
                        <button type="button" @click="quickServiceCall('{{ $reqKey }}')"
                                class="min-h-[54px] p-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-orange-50 hover:border-orange-300 text-left transition">
                            <div class="text-xs font-extrabold text-slate-900">{{ $reqLabel }}</div>
                        </button>
                    @endforeach
                </div>
                <div class="pt-2 flex flex-col sm:flex-row gap-2">
                    <input type="text" x-model="customServiceNote" maxlength="255" placeholder="Optional note (e.g., extra plates, baby chair)"
                           class="flex-1 min-h-[42px] rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <button type="button" @click="quickServiceCall('custom')"
                            class="min-h-[42px] px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">
                        Send Custom Request
                    </button>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-2.5">
                <h3 class="text-sm font-extrabold text-slate-900">Recent Requests for {{ $table->label }}</h3>
                <template x-if="liveServiceRequests.length === 0">
                    <p class="text-xs text-slate-500">No service requests made during this session yet.</p>
                </template>
                <template x-for="sr in liveServiceRequests" :key="sr.id">
                    <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50 px-3 py-2 text-xs">
                        <div>
                            <div class="font-bold text-slate-900" x-text="(sr.request_type || '').replace('_', ' ').toUpperCase()"></div>
                            <div class="text-slate-600" x-show="sr.custom_message" x-text="sr.custom_message"></div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full font-bold uppercase text-[10px] bg-white border border-slate-200 text-slate-700" x-text="sr.status"></span>
                    </div>
                </template>
            </div>
        </div>

        {{-- TAB 4: DIGITAL BILL, SPLIT CALCULATOR & RECEIPTS --}}
        <div x-show="activeTab === 'bill'" x-cloak class="space-y-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900">Digital Table Bill</h2>
                        <p class="text-xs text-slate-500" x-text="bill ? ('Bill #' + bill.bill_number + ' · Status: ' + bill.status.toUpperCase()) : 'Orders added to this table accumulate automatically.'"></p>
                    </div>
                    <span class="text-lg sm:text-xl font-black text-slate-900">₹<span x-text="formatMoney(billTotalPaise)"></span></span>
                </div>

                <div class="space-y-1.5 text-sm">
                    <div class="flex justify-between text-slate-600">
                        <span>Items Subtotal</span>
                        <span>₹<span x-text="formatMoney(bill ? bill.subtotal_paise : 0)"></span></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Service Charge</span>
                        <span>₹<span x-text="formatMoney(bill ? bill.service_charge_paise : 0)"></span></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Taxes</span>
                        <span>₹<span x-text="formatMoney(bill ? bill.tax_paise : 0)"></span></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Tip</span>
                        <span>₹<span x-text="formatMoney(bill ? bill.tip_paise : 0)"></span></span>
                    </div>
                    <div class="flex justify-between text-emerald-700 font-semibold">
                        <span>Verified Paid</span>
                        <span>₹<span x-text="formatMoney(bill ? bill.paid_paise : 0)"></span></span>
                    </div>
                    <div class="flex justify-between text-base font-extrabold text-slate-900 pt-2 border-t border-slate-200">
                        <span>Remaining Balance</span>
                        <span>₹<span x-text="formatMoney(billRemainingPaise)"></span></span>
                    </div>
                </div>

                @if($settings?->tips_enabled ?? true)
                    <div class="pt-3 border-t border-slate-100 space-y-2">
                        <label class="block text-xs font-bold uppercase text-slate-600">Optional Server Tip</label>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="tipPreset in [0, 2000, 5000, 10000]" :key="tipPreset">
                                <button type="button" @click="applyTipAndSplit(tipPreset, splitMode, splitWays)"
                                        class="min-h-[38px] px-3 py-1.5 rounded-xl border text-xs font-bold transition"
                                        :class="(bill && bill.tip_paise === tipPreset) ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-700 border-slate-200'">
                                    <span x-text="tipPreset === 0 ? 'No Tip' : ('+ ₹' + (tipPreset/100))"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                @endif

                <div class="pt-3 border-t border-slate-100 space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Bill Split Mode</label>
                            <select x-model="splitMode" @change="applyTipAndSplit(bill ? bill.tip_paise : 0, splitMode, splitWays)"
                                    class="w-full min-h-[42px] rounded-xl border border-slate-300 px-3 text-sm bg-white">
                                <option value="none">Single Full Bill</option>
                                <option value="equal">Split Equally</option>
                                <option value="custom">Pay Custom Share</option>
                            </select>
                        </div>
                        <div x-show="splitMode === 'equal'">
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Split Ways</label>
                            <input type="number" min="2" max="20" x-model.number="splitWays" @change="applyTipAndSplit(bill ? bill.tip_paise : 0, splitMode, splitWays)"
                                   class="w-full min-h-[42px] rounded-xl border border-slate-300 px-3 text-sm">
                        </div>
                    </div>

                    <div x-show="splitMode === 'equal' && billRemainingPaise > 0" class="rounded-xl bg-orange-50 border border-orange-200 px-3.5 py-2.5 text-xs text-orange-900 font-semibold">
                        Equal share per person (<span x-text="splitWays"></span> ways): ₹<span x-text="formatMoney(Math.ceil(billRemainingPaise / Math.max(2, splitWays)))"></span>
                    </div>

                    <div x-show="billRemainingPaise > 0" class="flex flex-col sm:flex-row gap-2">
                        <button type="button" @click="submitGuestBillIntent('pay_at_table')"
                                class="flex-1 min-h-[44px] px-4 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold">
                            Request Pay at Table
                        </button>
                        <button type="button" @click="submitGuestBillIntent('pay_at_counter')"
                                class="flex-1 min-h-[44px] px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
                            Pay at Counter
                        </button>
                    </div>
                </div>

                {{-- Digital Receipt Options --}}
                <div class="pt-3 border-t border-slate-100 space-y-2">
                    <label class="block text-xs font-bold uppercase text-slate-600">Digital Receipt</label>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input type="email" x-model="receiptEmail" placeholder="Email address for digital receipt"
                               class="flex-1 min-h-[42px] rounded-xl border border-slate-300 px-3 text-sm">
                        <button type="button" @click="requestDigitalReceipt('email')"
                                class="min-h-[42px] px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold">
                            Email Receipt
                        </button>
                        <button type="button" @click="requestDigitalReceipt('download')"
                                class="min-h-[42px] px-4 py-2 rounded-xl bg-slate-100 text-slate-900 border border-slate-300 text-xs font-bold">
                            Generate Copy
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 5: OPTIONAL TABLE TRIVIA --}}
        @if($settings?->table_games_enabled)
            <div x-show="activeTab === 'game'" x-cloak class="space-y-4">
                <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                    <div>
                        <span class="px-2.5 py-1 rounded-full bg-indigo-100 text-indigo-800 text-[11px] font-bold">Optional Fun Activity</span>
                        <h2 class="text-lg font-extrabold text-slate-900 mt-2">Table Food Trivia</h2>
                        <p class="text-xs text-slate-600">Play while your dishes are being prepared. Completely separate from your orders and bill.</p>
                    </div>
                    <div class="flex gap-2">
                        <input type="text" x-model="guestName" placeholder="Your nickname" class="flex-1 min-h-[42px] rounded-xl border border-slate-300 px-3 text-sm">
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                        <p class="text-sm font-bold text-slate-900" x-text="triviaQuestions[triviaIdx].q"></p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <template x-for="(opt, idx) in triviaQuestions[triviaIdx].opts" :key="idx">
                                <button type="button" @click="answerTrivia(idx)"
                                        class="min-h-[44px] px-3 py-2 rounded-xl border border-slate-300 bg-white hover:bg-indigo-50 text-left text-xs font-bold text-slate-800"
                                        x-text="opt"></button>
                            </template>
                        </div>
                    </div>
                    <div x-show="scoreboard.length > 0" class="space-y-1.5">
                        <h3 class="text-xs font-bold uppercase text-slate-600">Table Leaderboard</h3>
                        <template x-for="row in scoreboard" :key="row.id">
                            <div class="flex justify-between text-xs bg-slate-50 px-3 py-2 rounded-lg">
                                <span class="font-bold text-slate-900" x-text="row.guest_name"></span>
                                <span class="font-extrabold text-indigo-700" x-text="row.score + ' pts'"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Floating Sticky Cart Bar --}}
    <div x-show="cart.length > 0" x-cloak
         class="fixed bottom-0 inset-x-0 z-40 bg-white border-t border-slate-200 shadow-lg px-4 py-3">
        <div class="max-w-5xl mx-auto flex items-center justify-between gap-3">
            <div>
                <div class="text-xs font-bold text-slate-500"><span x-text="cartTotalQty"></span> dish(es) selected</div>
                <div class="text-base font-black text-slate-900">₹<span x-text="formatMoney(cartSubtotalPaise)"></span></div>
            </div>
            <button type="button" @click="cartOpen = true"
                    class="min-h-[46px] px-5 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-sm font-extrabold shadow-sm">
                Review & Send Order →
            </button>
        </div>
    </div>

    {{-- Dish Customizer Modal --}}
    <div x-show="customizingDish" x-cloak class="fixed inset-0 z-50 bg-slate-950/60 flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div class="bg-white w-full sm:max-w-lg rounded-t-3xl sm:rounded-3xl max-h-[90vh] overflow-y-auto p-5 space-y-4">
            <div class="flex items-start justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900" x-text="customizingDish?.title"></h3>
                    <p class="text-xs text-slate-500 mt-0.5" x-text="customizingDish?.description"></p>
                </div>
                <button type="button" @click="customizingDish = null" class="p-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-bold">✕</button>
            </div>

            <template x-if="customizingDish && customizingDish.variants.length > 0">
                <div class="space-y-2">
                    <label class="block text-xs font-bold uppercase text-slate-600">Portion / Size</label>
                    <div class="space-y-1.5">
                        <template x-for="v in customizingDish.variants" :key="v.id">
                            <label class="flex items-center justify-between p-2.5 rounded-xl border border-slate-200 cursor-pointer">
                                <span class="flex items-center gap-2 text-xs font-bold text-slate-900">
                                    <input type="radio" :value="v.id" x-model.number="selectedVariantId" class="accent-orange-600">
                                    <span x-text="v.label"></span>
                                </span>
                                <span class="text-xs font-extrabold text-slate-900">₹<span x-text="formatMoney(v.price)"></span></span>
                            </label>
                        </template>
                    </div>
                </div>
            </template>

            <template x-if="customizingDish && customizingDish.modifiers.length > 0">
                <div class="space-y-2">
                    <label class="block text-xs font-bold uppercase text-slate-600">Customizations & Add-ons</label>
                    <div class="space-y-1.5">
                        <template x-for="m in customizingDish.modifiers" :key="m.id">
                            <label class="flex items-center justify-between p-2.5 rounded-xl border border-slate-200 cursor-pointer">
                                <span class="flex items-center gap-2 text-xs font-bold text-slate-900">
                                    <input type="checkbox" :value="m.id" x-model="selectedModifierIds" class="accent-orange-600">
                                    <span x-text="m.name"></span>
                                </span>
                                <span class="text-xs font-bold text-slate-700">+ ₹<span x-text="formatMoney(m.price_delta)"></span></span>
                            </label>
                        </template>
                    </div>
                </div>
            </template>

            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Special Cooking Instructions</label>
                <input type="text" x-model="itemInstructions" maxlength="255" placeholder="e.g., Less spicy, no onion"
                       class="w-full min-h-[42px] rounded-xl border border-slate-300 px-3 text-sm">
            </div>

            <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                <div class="flex items-center gap-2">
                    <button type="button" @click="itemQty = Math.max(1, itemQty - 1)" class="w-9 h-9 rounded-xl bg-slate-100 font-bold">-</button>
                    <span class="w-6 text-center text-sm font-extrabold" x-text="itemQty"></span>
                    <button type="button" @click="itemQty++" class="w-9 h-9 rounded-xl bg-slate-100 font-bold">+</button>
                </div>
                <button type="button" @click="confirmAddToCart()"
                        class="min-h-[44px] px-5 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-sm font-extrabold">
                    Add to Table Order
                </button>
            </div>
        </div>
    </div>

    {{-- Cart Review Modal --}}
    <div x-show="cartOpen" x-cloak class="fixed inset-0 z-50 bg-slate-950/60 flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div class="bg-white w-full sm:max-w-lg rounded-t-3xl sm:rounded-3xl max-h-[92vh] overflow-y-auto p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-extrabold text-slate-900">Your Table Order ({{ $table->label }})</h3>
                <button type="button" @click="cartOpen = false" class="p-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-bold">✕</button>
            </div>

            <div class="space-y-2">
                <template x-for="(ci, idx) in cart" :key="idx">
                    <div class="flex items-center justify-between gap-2 bg-slate-50 rounded-xl p-3">
                        <div class="min-w-0">
                            <div class="text-xs font-extrabold text-slate-900" x-text="ci.title"></div>
                            <div class="text-[11px] text-slate-500" x-show="ci.instructions" x-text="ci.instructions"></div>
                            <div class="text-xs font-bold text-orange-700">₹<span x-text="formatMoney(ci.unitPrice * ci.quantity)"></span></div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="updateCartQty(idx, -1)" class="w-7 h-7 rounded-lg bg-white border text-xs font-bold">-</button>
                            <span class="w-5 text-center text-xs font-bold" x-text="ci.quantity"></span>
                            <button type="button" @click="updateCartQty(idx, 1)" class="w-7 h-7 rounded-lg bg-white border text-xs font-bold">+</button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="space-y-3 pt-2 border-t border-slate-100">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" x-model="guestName" placeholder="Your Name" class="min-h-[42px] rounded-xl border border-slate-300 px-3 text-xs">
                    <input type="number" min="1" max="30" x-model.number="guestCount" placeholder="Guests" class="min-h-[42px] rounded-xl border border-slate-300 px-3 text-xs">
                </div>
                <textarea x-model="orderAllergyNotes" rows="2" placeholder="Severe food allergies? (Kitchen will acknowledge before preparing)"
                          class="w-full rounded-xl border border-red-200 bg-red-50/40 px-3 py-2 text-xs"></textarea>
                <input type="text" x-model="orderKitchenNotes" placeholder="General notes for the kitchen..."
                       class="w-full min-h-[42px] rounded-xl border border-slate-300 px-3 text-xs">
            </div>

            <button type="button" :disabled="submittingOrder" @click="submitTableOrder()"
                    class="w-full min-h-[48px] rounded-xl bg-orange-600 hover:bg-orange-700 disabled:opacity-50 text-white text-sm font-extrabold">
                <span x-text="submittingOrder ? 'Sending to Kitchen...' : ('Send Order to Kitchen · ₹' + formatMoney(cartSubtotalPaise))"></span>
            </button>
        </div>
    </div>
</div>

<script>
function k71DineInApp() {
    return {
        activeTab: 'menu',
        menuMap: @json($menuPayload),
        searchQuery: '',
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
        receiptEmail: '',
        customServiceNote: '',
        syncHealthy: true,
        toastMessage: '',
        toastType: 'success',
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
            setInterval(() => this.refreshLive(), 6000);
        },
        notify(msg, type = 'success') {
            this.toastMessage = msg;
            this.toastType = type;
        },
        formatMoney(paise) {
            return (Number(paise || 0) / 100).toFixed(2);
        },
        get billTotalPaise() {
            return this.bill ? Number(this.bill.total_paise || 0) : 0;
        },
        get billRemainingPaise() {
            if (!this.bill) return 0;
            return Math.max(0, Number(this.bill.total_paise || 0) - Number(this.bill.paid_paise || 0));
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
            if (this.searchQuery.trim() !== '' && !searchText.includes(this.searchQuery.trim().toLowerCase())) {
                return false;
            }
            if (this.dietaryFilter !== 'all') {
                if (this.dietaryFilter === 'veg' && !['veg', 'pure_veg', 'vegan', 'jain'].includes(diet)) return false;
                if (this.dietaryFilter === 'vegan' && diet !== 'vegan') return false;
                if (this.dietaryFilter === 'jain' && diet !== 'jain') return false;
            }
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
        confirmAddToCart() {
            const d = this.customizingDish;
            if (!d) return;
            let unit = d.base_price;
            if (this.selectedVariantId) {
                const v = d.variants.find(x => Number(x.id) === Number(this.selectedVariantId));
                if (v) unit = v.price;
            }
            for (const mid of this.selectedModifierIds) {
                const m = d.modifiers.find(x => Number(x.id) === Number(mid));
                if (m) unit += Number(m.price_delta || 0);
            }
            this.cart.push({
                product_id: d.id,
                title: d.title,
                variant_id: this.selectedVariantId,
                selected_modifiers: [...this.selectedModifierIds],
                quantity: this.itemQty,
                unitPrice: unit,
                instructions: this.itemInstructions
            });
            this.customizingDish = null;
            this.notify(d.title + ' added to your table order.');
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
                    this.activeTab = 'orders';
                    this.notify(data.message || 'Order sent to kitchen!');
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
                    this.notify(data.message || 'Staff alerted!');
                    await this.refreshLive();
                }
            } catch (e) {
                this.notify('Connection failed sending staff request.', 'error');
            }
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
            const remaining = this.billRemainingPaise;
            if (remaining <= 0) return;
            const amount = this.splitMode === 'equal' ? Math.ceil(remaining / Math.max(2, this.splitWays)) : remaining;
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
                    this.notify('Payment request sent to server/cashier for verification.');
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
                    this.notify(optIdx === q.ans ? 'Correct! +20 points' : 'Good try! +5 points');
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
