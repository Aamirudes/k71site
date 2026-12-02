<x-layouts.vendor title="Live Floor Plan & QR Tables">
@php
    $stats = $overviewStats ?? [
        'total_tables' => $allTables->count(),
        'occupied_tables' => $allTables->filter(fn ($t) => !in_array($t->status, ['available', 'disabled'], true))->count(),
        'today_orders' => 0,
        'today_sales_paise' => 0,
        'pending_requests' => $serviceRequests->count(),
        'open_bills' => 0,
    ];
    $tablesPayload = $allTables->load([
        'area:id,name',
        'activeSession.orders.items',
        'activeSession.activeBill',
        'serviceRequests' => fn ($sq) => $sq->whereIn('status', ['pending', 'acknowledged', 'in_progress']),
    ])->values();
@endphp

<div class="max-w-7xl mx-auto space-y-5 pb-16 overflow-x-hidden"
     x-data="k71FloorApp()"
     x-init="init()">

    {{-- 10 OVERVIEW HEADER BAR (Reference Dark Telemetry Strip) --}}
    <div class="rounded-[26px] bg-[#0B0B0E] text-white border border-white/10 p-4 sm:p-6 shadow-2xl space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-white/10 pb-4">
            <div>
                <div class="flex flex-wrap items-center gap-2.5 mb-1">
                    <span class="text-[11px] font-mono font-bold tracking-[0.2em] uppercase text-white/60">TONIGHT · LIVE</span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider"
                          :class="overview.pending_requests > 0 ? 'bg-orange-500/20 text-orange-300 border border-orange-500/40' : 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30'">
                        <span class="w-1.5 h-1.5 rounded-full animate-pulse" :class="overview.pending_requests > 0 ? 'bg-orange-400' : 'bg-emerald-400'"></span>
                        <span x-text="overview.pending_requests > 0 ? (overview.pending_requests + ' TABLE ALERT(S)') : 'ALL TABLES OK'"></span>
                    </span>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">{{ $vendor->shop_name }} <span class="text-orange-500 font-normal">Floor Plan</span></h1>
            </div>

            <div class="grid grid-cols-3 sm:flex items-center gap-4 sm:gap-7">
                <div>
                    <div class="text-[10px] font-mono uppercase tracking-[0.18em] text-white/45">TABLES</div>
                    <div class="text-xl sm:text-2xl font-black tabular-nums">
                        <span x-text="overview.occupied_tables">{{ $stats['occupied_tables'] }}</span><span class="text-white/40 text-sm">/<span x-text="overview.total_tables">{{ $stats['total_tables'] }}</span></span>
                    </div>
                </div>
                <div>
                    <div class="text-[10px] font-mono uppercase tracking-[0.18em] text-white/45">ORDERS</div>
                    <div class="text-xl sm:text-2xl font-black tabular-nums" x-text="overview.today_orders">{{ $stats['today_orders'] }}</div>
                </div>
                <div>
                    <div class="text-[10px] font-mono uppercase tracking-[0.18em] text-white/45">SALES</div>
                    <div class="text-xl sm:text-2xl font-black tabular-nums text-orange-400">₹<span x-text="formatCompactRupees(overview.today_sales_paise)">{{ number_format($stats['today_sales_paise'] / 100, 0) }}</span></div>
                </div>
            </div>
        </div>

        {{-- Action Toolbar --}}
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div class="inline-flex rounded-xl bg-white/5 border border-white/10 p-1">
                <button type="button" @click="viewMode = 'floor'"
                        :class="viewMode === 'floor' ? 'bg-orange-600 text-white' : 'text-white/65 hover:text-white'"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition">Interactive Floor Map</button>
                <button type="button" @click="viewMode = 'list'"
                        :class="viewMode === 'list' ? 'bg-orange-600 text-white' : 'text-white/65 hover:text-white'"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition">Mobile List</button>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="showManageForms = !showManageForms"
                        class="min-h-[38px] px-3.5 py-1.5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-xs font-bold text-white transition">
                    + Add Area / Table
                </button>
                <a href="{{ route('vendor.food.tables.qr_sheet') }}" target="_blank"
                   class="min-h-[38px] inline-flex items-center px-3.5 py-1.5 rounded-xl bg-orange-600 hover:bg-orange-500 text-white text-xs font-extrabold transition">
                    🖨️ Print QR Standees
                </a>
                <a href="{{ route('vendor.food.kds') }}"
                   class="min-h-[38px] inline-flex items-center px-3.5 py-1.5 rounded-xl bg-white text-black text-xs font-extrabold transition">
                    Open KDS →
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-950/90 border border-emerald-500/40 text-emerald-200 text-xs font-bold">✓ {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-950/90 border border-rose-500/40 text-rose-200 text-xs font-bold">! {{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-950/90 border border-rose-500/40 text-rose-200 text-xs font-bold">{{ $errors->first() }}</div>
    @endif

    {{-- Collapsible Create Area & Table Forms --}}
    <div x-show="showManageForms" x-cloak class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <form method="POST" action="{{ route('vendor.food.areas.store') }}" class="rounded-2xl bg-[#121216] text-white border border-white/10 p-5 space-y-3">
            @csrf
            <h2 class="text-xs font-mono font-bold uppercase tracking-widest text-white/60">Add Dining Area / Zone</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <input type="text" name="name" required placeholder="e.g. Patio / Main Hall" class="sm:col-span-2 min-h-[42px] rounded-xl bg-black/60 border border-white/15 px-3 text-xs text-white placeholder:text-white/40">
                <input type="text" name="floor_label" placeholder="Floor (1F)" class="min-h-[42px] rounded-xl bg-black/60 border border-white/15 px-3 text-xs text-white placeholder:text-white/40">
            </div>
            <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-white text-black text-xs font-extrabold">+ Create Area</button>
        </form>

        <form method="POST" action="{{ route('vendor.food.tables.store') }}" class="rounded-2xl bg-[#121216] text-white border border-white/10 p-5 space-y-3">
            @csrf
            <h2 class="text-xs font-mono font-bold uppercase tracking-widest text-white/60">Create Table &amp; Revocable QR</h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                <input type="text" name="label" required placeholder="Label (T1, T5)" class="col-span-2 sm:col-span-1 min-h-[42px] rounded-xl bg-black/60 border border-white/15 px-3 text-xs text-white placeholder:text-white/40">
                <select name="area_id" class="min-h-[42px] rounded-xl bg-black/60 border border-white/15 px-2.5 text-xs text-white">
                    <option value="">Main Floor</option>
                    @foreach($areas as $area)
                        <option value="{{ $area->id }}">{{ $area->name }}</option>
                    @endforeach
                </select>
                <input type="number" name="seating_capacity" value="4" min="1" max="50" required placeholder="Seats" class="min-h-[42px] rounded-xl bg-black/60 border border-white/15 px-3 text-xs text-white">
                <input type="text" name="access_code" placeholder="PIN (optional)" class="min-h-[42px] rounded-xl bg-black/60 border border-white/15 px-3 text-xs text-white placeholder:text-white/40">
            </div>
            <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-500 text-white text-xs font-extrabold">+ Create Table &amp; QR</button>
        </form>
    </div>

    {{-- Main Floor Workspace: Interactive Grid (Left) + Live Table Action Drawer (Right) --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">

        {{-- Architectural Dark Floor Map Canvas --}}
        <div class="xl:col-span-8 rounded-[26px] bg-[#0B0B0E] text-white border border-white/10 p-5 sm:p-6 shadow-2xl relative overflow-hidden"
             style="background-image: linear-gradient(to right, rgba(255,255,255,0.03) 1px, transparent 1px), linear-gradient(to bottom, rgba(255,255,255,0.03) 1px, transparent 1px); background-size: 44px 44px;">

            {{-- Kitchen Pass Anchor Header --}}
            <div class="flex items-center justify-between mb-6">
                <span class="text-[10px] font-mono uppercase tracking-[0.22em] text-white/45">FLOOR MAP · LIVE</span>
                <div class="px-5 py-1 rounded-full bg-white/[0.04] border border-white/10 text-[10px] font-mono tracking-[0.3em] uppercase text-white/55">
                    K I T C H E N
                </div>
                <span class="text-[10px] font-mono text-emerald-400" x-text="syncHealthy ? '● SYNCED' : '● RETRYING'">● SYNCED</span>
            </div>

            <template x-if="tables.length === 0">
                <div class="rounded-2xl border border-dashed border-white/15 p-10 text-center space-y-3 bg-black/40">
                    <p class="text-sm font-bold text-white/80">No restaurant tables created yet.</p>
                    <p class="text-xs text-white/50">Click "+ Add Area / Table" above to add T1–T6 with instant QR table standees.</p>
                </div>
            </template>

            {{-- FLOOR MODE: Rounded Circular Tables + 4 Seat Capsules (Reference Video Geometry) --}}
            <div x-show="viewMode === 'floor' && tables.length > 0" class="grid grid-cols-2 sm:grid-cols-3 gap-6 sm:gap-8 py-4">
                <template x-for="tbl in tables" :key="tbl.id">
                    <button type="button"
                            @click="selectTable(tbl.id)"
                            class="group relative flex flex-col items-center justify-center py-6 px-3 rounded-2xl transition cursor-pointer focus:outline-none"
                            :class="selectedTableId === tbl.id ? 'bg-white/[0.06] ring-1 ring-orange-500/60' : 'hover:bg-white/[0.03]'">

                        {{-- Alert Badge (!) matching video top-right --}}
                        <template x-if="tableNeedsHelp(tbl)">
                            <span class="absolute top-2 right-2 px-2 py-0.5 rounded-full bg-red-600 text-white text-[10px] font-black shadow-lg animate-bounce">
                                ! HELP
                            </span>
                        </template>

                        {{-- 4 Chair Markers + Circular Table Node --}}
                        <div class="relative flex items-center justify-center w-28 h-28 sm:w-32 sm:h-32">
                            <span class="absolute top-0 w-9 h-2.5 rounded-full bg-[#1C1C22] border border-white/10"></span>
                            <span class="absolute bottom-0 w-9 h-2.5 rounded-full bg-[#1C1C22] border border-white/10"></span>
                            <span class="absolute left-0 h-9 w-2.5 rounded-full bg-[#1C1C22] border border-white/10"></span>
                            <span class="absolute right-0 h-9 w-2.5 rounded-full bg-[#1C1C22] border border-white/10"></span>

                            <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-full flex flex-col items-center justify-center border-2 transition-all duration-300 shadow-lg"
                                 :class="tableRingClass(tbl)">
                                <span class="text-sm sm:text-base font-black tracking-tight text-white" x-text="tbl.label"></span>
                                <span class="text-[9px] font-mono uppercase tracking-widest mt-0.5"
                                      :class="tableNeedsHelp(tbl) ? 'text-orange-300 font-bold' : 'text-white/55'"
                                      x-text="tableBadgeText(tbl)"></span>
                            </div>
                        </div>

                        <div class="mt-1.5 text-[11px] text-white/45 flex items-center gap-2">
                            <span x-text="tbl.seating_capacity + ' seats'"></span>
                            <template x-if="tbl.active_session && tbl.active_session.active_bill">
                                <span class="text-orange-300 font-bold" x-text="'₹' + (Number(tbl.active_session.active_bill.total_paise || 0) / 100).toFixed(0)"></span>
                            </template>
                        </div>
                    </button>
                </template>
            </div>

            {{-- MOBILE / COMPACT LIST MODE --}}
            <div x-show="viewMode === 'list' && tables.length > 0" x-cloak class="space-y-2.5">
                <template x-for="tbl in tables" :key="'list-' + tbl.id">
                    <div @click="selectTable(tbl.id)"
                         class="rounded-2xl border p-3.5 flex items-center justify-between gap-3 cursor-pointer transition"
                         :class="selectedTableId === tbl.id ? 'border-orange-500 bg-orange-500/10' : 'border-white/10 bg-[#141419] hover:border-white/25'">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-full border-2 flex items-center justify-center text-xs font-black shrink-0"
                                 :class="tableRingClass(tbl)"
                                 x-text="tbl.label"></div>
                            <div class="min-w-0">
                                <div class="text-sm font-extrabold text-white truncate" x-text="tbl.label + (tbl.area ? ' · ' + tbl.area.name : '')"></div>
                                <div class="text-[11px] text-white/55" x-text="tableBadgeText(tbl) + ' · ' + tbl.seating_capacity + ' seats'"></div>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-orange-400 shrink-0">Inspect →</span>
                    </div>
                </template>
            </div>
        </div>

        {{-- Right Panel: Active Table Action Drawer + Service Requests Queue (Matches 07 FLOOR Help Drawer) --}}
        <div class="xl:col-span-4 space-y-4">

            {{-- Urgent / Active Waiter Call Queue --}}
            <div class="rounded-[24px] p-5 border transition-all"
                 :class="serviceRequests.length > 0 ? 'bg-gradient-to-br from-[#F97316] to-[#EA580C] text-white border-orange-400/50 shadow-xl shadow-orange-950/40' : 'bg-[#111115] text-white border-white/10'">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-xs font-mono font-bold uppercase tracking-widest">🔔 Waiter Calls &amp; Alerts</h2>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-black bg-black/25" x-text="serviceRequests.length"></span>
                </div>

                <template x-if="serviceRequests.length === 0">
                    <p class="text-xs text-white/55">No active table assistance requests.</p>
                </template>

                <div class="space-y-2.5">
                    <template x-for="sr in serviceRequests" :key="sr.id">
                        <div class="rounded-xl bg-black/25 backdrop-blur-xs p-3 space-y-2 border border-white/15">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-black" x-text="(sr.table ? sr.table.label : 'Table') + ' Needs Help'"></span>
                                <span class="text-[10px] font-mono uppercase bg-white/15 px-2 py-0.5 rounded" x-text="(sr.request_type || '').replace('_', ' ')"></span>
                            </div>
                            <p x-show="sr.custom_message" class="text-xs text-white/90" x-text="sr.custom_message"></p>
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" @click="updateServiceRequest(sr.id, 'acknowledged')" class="px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-[11px] font-bold">Acknowledge</button>
                                <button type="button" @click="updateServiceRequest(sr.id, 'resolved')" class="px-2.5 py-1 rounded-lg bg-black text-white text-[11px] font-extrabold">Resolve ✓</button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Selected Table Detail Panel --}}
            <template x-if="selectedTable">
                <div class="rounded-[24px] bg-[#111115] text-white border border-white/10 p-5 space-y-4">
                    <div class="flex items-start justify-between gap-2 border-b border-white/10 pb-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-lg font-black" x-text="selectedTable.label"></h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-orange-500/20 text-orange-300 border border-orange-500/30"
                                      x-text="tableBadgeText(selectedTable)"></span>
                            </div>
                            <div class="text-[11px] font-mono text-white/50 mt-0.5"
                                 x-text="(selectedTable.seating_capacity || 4) + ' seats · QR v' + selectedTable.qr_token_version"></div>
                        </div>
                        <a :href="'/food/table/' + selectedTable.qr_token" target="_blank"
                           class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold">Customer QR ↗</a>
                    </div>

                    <template x-if="selectedTable.active_session">
                        <div class="rounded-xl bg-black/50 border border-white/10 p-3.5 space-y-2 text-xs">
                            <div class="flex justify-between">
                                <span class="text-white/60">Session</span>
                                <span class="font-mono font-bold text-white" x-text="'#' + selectedTable.active_session.session_code"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-white/60">Guests</span>
                                <span class="font-bold" x-text="selectedTable.active_session.guest_count"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-white/60">Orders</span>
                                <span class="font-bold" x-text="(selectedTable.active_session.orders || []).length"></span>
                            </div>
                            <template x-if="selectedTable.active_session.active_bill">
                                <div class="flex justify-between pt-1.5 border-t border-white/10">
                                    <span class="text-white/60">Open Bill Balance</span>
                                    <span class="font-black text-orange-400"
                                          x-text="'₹' + ((Math.max(0, Number(selectedTable.active_session.active_bill.total_paise) - Number(selectedTable.active_session.active_bill.paid_paise))) / 100).toFixed(2)"></span>
                                </div>
                            </template>
                        </div>
                    </template>

                    <div class="flex flex-wrap gap-2">
                        <template x-if="selectedTable.active_session && selectedTable.active_session.active_bill">
                            <a :href="'/vendor/food/billing/' + selectedTable.active_session.active_bill.id"
                               class="flex-1 text-center min-h-[40px] flex items-center justify-center px-3 py-2 rounded-xl bg-orange-600 hover:bg-orange-500 text-xs font-extrabold text-white">
                                Open Bill &amp; Split
                            </a>
                        </template>
                        <template x-if="!selectedTable.active_session">
                            <form method="POST" :action="'/vendor/food/tables/' + selectedTable.id + '/open-session'" class="flex-1">
                                @csrf
                                <button type="submit" class="w-full min-h-[40px] rounded-xl bg-orange-600 hover:bg-orange-500 text-xs font-extrabold text-white">
                                    Seat Walk-In Guests
                                </button>
                            </form>
                        </template>
                        <template x-if="selectedTable.active_session">
                            <form method="POST" :action="'/vendor/food/sessions/' + selectedTable.active_session.id + '/close'">
                                @csrf
                                <button type="submit" class="min-h-[40px] px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold">Close Session</button>
                            </form>
                        </template>
                        <form method="POST" :action="'/vendor/food/tables/' + selectedTable.id + '/regenerate-qr'">
                            @csrf
                            <button type="submit" class="min-h-[40px] px-3.5 py-2 rounded-xl bg-white/10 hover:bg-amber-600/30 text-amber-300 text-xs font-bold">Rotate QR</button>
                        </form>
                    </div>

                    <form method="POST" :action="'/vendor/food/tables/' + selectedTable.id" class="flex items-center gap-2 pt-3 border-t border-white/10">
                        @csrf
                        @method('PUT')
                        <select name="status" class="flex-1 min-h-[38px] rounded-xl bg-black/60 border border-white/15 px-3 text-xs text-white">
                            @foreach(\App\Models\RestaurantTable::STATUS_LABELS as $stKey => $stLabel)
                                <option value="{{ $stKey }}" :selected="selectedTable.status === '{{ $stKey }}'">{{ $stLabel }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="min-h-[38px] px-4 rounded-xl bg-white text-black text-xs font-extrabold">Update</button>
                    </form>
                </div>
            </template>
        </div>
    </div>
</div>

<script>
function k71FloorApp() {
    return {
        viewMode: 'floor',
        showManageForms: false,
        syncHealthy: true,
        overview: @json($stats),
        tables: @json($tablesPayload),
        serviceRequests: @json($serviceRequests->values()),
        selectedTableId: @json($allTables->first()?->id),
        csrf() {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        },
        init() {
            setInterval(() => this.pollMap(), 5000);
        },
        get selectedTable() {
            return this.tables.find(t => Number(t.id) === Number(this.selectedTableId)) || this.tables[0] || null;
        },
        selectTable(id) {
            this.selectedTableId = id;
        },
        tableNeedsHelp(tbl) {
            return Array.isArray(tbl.service_requests) && tbl.service_requests.length > 0;
        },
        tableBadgeText(tbl) {
            if (this.tableNeedsHelp(tbl)) return 'HELP';
            const map = {
                available: 'OPEN',
                occupied: 'EATING',
                order_placed: 'ORDERING',
                preparing: 'COOKING',
                ready_to_serve: 'SERVE',
                awaiting_bill: 'BILL',
                payment_pending: 'PAYING',
                cleaning: 'CLEANING',
                reserved: 'RESERVED',
                disabled: 'OFF'
            };
            return map[tbl.status] || String(tbl.status || '').toUpperCase();
        },
        tableRingClass(tbl) {
            if (this.tableNeedsHelp(tbl)) return 'border-orange-500 bg-orange-950/60 shadow-orange-500/30';
            if (['occupied', 'order_placed', 'preparing', 'ready_to_serve'].includes(tbl.status)) {
                return 'border-orange-500/80 bg-[#171412] shadow-orange-500/15';
            }
            if (['awaiting_bill', 'payment_pending'].includes(tbl.status)) {
                return 'border-rose-400 bg-rose-950/30';
            }
            if (tbl.status === 'cleaning') return 'border-sky-400/70 bg-sky-950/30';
            return 'border-white/15 bg-[#151519]';
        },
        formatCompactRupees(paise) {
            const rs = Number(paise || 0) / 100;
            if (rs >= 1000) return (rs / 1000).toFixed(1) + 'k';
            return rs.toFixed(0);
        },
        async updateServiceRequest(id, status) {
            await fetch('/vendor/food/service-requests/' + id, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() },
                body: JSON.stringify({ status })
            });
            await this.pollMap();
        },
        async pollMap() {
            try {
                const res = await fetch(@json(route('vendor.food.tables.live')), { headers: { 'Accept': 'application/json' } });
                if (!res.ok) { this.syncHealthy = false; return; }
                const data = await res.json();
                if (data.success) {
                    this.syncHealthy = true;
                    this.overview = data.overview;
                    this.tables = data.tables || [];
                    this.serviceRequests = data.service_requests || [];
                }
            } catch (e) {
                this.syncHealthy = false;
            }
        }
    };
}
</script>
</x-layouts.vendor>
