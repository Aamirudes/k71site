<x-layouts.vendor title="Kitchen Display System (KDS)">
<div class="max-w-7xl mx-auto space-y-5 pb-16" x-data="k71KdsBoard()" x-init="init()">

    {{-- Top KDS Control Header --}}
    <div class="bg-slate-950 text-white rounded-2xl p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 border border-slate-800">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 text-[10px] font-black uppercase">
                    Live Kitchen Display
                </span>
                <span :class="syncHealthy ? 'text-emerald-300' : 'text-rose-300'" class="text-xs font-bold" x-text="syncHealthy ? '● Auto-Sync 5s' : '● Sync Interrupted — Retrying'"></span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black">{{ $vendor->shop_name }} — KDS</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="soundEnabled = !soundEnabled"
                    :class="soundEnabled ? 'bg-orange-600 text-white' : 'bg-white/10 text-slate-300'"
                    class="min-h-[40px] px-3.5 py-2 rounded-xl text-xs font-bold">
                <span x-text="soundEnabled ? '🔔 Chime ON' : '🔕 Chime OFF'"></span>
            </button>

            <form method="POST" action="{{ route('vendor.food.kds.stations.store') }}" class="flex items-center gap-1.5">
                @csrf
                <input type="text" name="name" required placeholder="New Station (Grill/Bar)" class="min-h-[40px] rounded-xl bg-slate-900 border border-slate-700 px-3 text-xs text-white">
                <button type="submit" class="min-h-[40px] px-3 py-2 rounded-xl bg-white text-slate-900 text-xs font-bold">+ Station</button>
            </form>
        </div>
    </div>

    {{-- Station Filter Tabs --}}
    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
        <button type="button" @click="selectStation(null)"
                :class="stationId === null ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-200'"
                class="shrink-0 min-h-[40px] px-4 py-2 rounded-xl text-xs font-extrabold">
            All Kitchen Stations
        </button>
        @foreach($stations as $st)
            <button type="button" @click="selectStation({{ $st->id }})"
                    :class="stationId === {{ $st->id }} ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-200'"
                    class="shrink-0 min-h-[40px] px-4 py-2 rounded-xl text-xs font-extrabold">
                {{ $st->name }}
            </button>
        @endforeach
    </div>

    @if(session('success'))
        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold">✓ {{ session('success') }}</div>
    @endif

    {{-- Active Tickets Grid --}}
    <template x-if="tickets.length === 0">
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
            No active kitchen tickets in queue right now.
        </div>
    </template>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        <template x-for="ticket in tickets" :key="ticket.id">
            <div class="rounded-2xl border-2 bg-slate-950 text-white p-4 flex flex-col justify-between space-y-3"
                 :class="ticket.priority === 'rush' ? 'border-rose-500 shadow-lg shadow-rose-500/20' : (elapsedMinutes(ticket.created_at) >= {{ (int) ($vendor->settings?->kds_rush_threshold_mins ?? 18) }} ? 'border-amber-400' : 'border-slate-800')">
                <div class="space-y-2.5">
                    {{-- Ticket Header --}}
                    <div class="flex items-start justify-between gap-2 border-b border-slate-800 pb-2.5">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-base font-black" x-text="'#' + ticket.order_number"></span>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-slate-800 text-orange-300"
                                      x-text="ticket.table ? ticket.table.label : (ticket.service_mode || ticket.order_type || 'ORDER').replace('food_', '').toUpperCase()"></span>
                            </div>
                            <div class="text-[11px] text-slate-400 mt-0.5">
                                Elapsed: <strong class="text-white" x-text="elapsedMinutes(ticket.created_at) + 'm'"></strong>
                                · Stage: <span class="uppercase" x-text="(ticket.food_fulfillment_stage || ticket.status).replace('_', ' ')"></span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="togglePriority(ticket.id)"
                                    :class="ticket.priority === 'rush' ? 'bg-rose-600 text-white' : 'bg-slate-800 text-slate-300'"
                                    class="px-2.5 py-1.5 rounded-lg text-[10px] font-black uppercase">
                                <span x-text="ticket.priority === 'rush' ? '🔥 RUSH' : 'Mark Rush'"></span>
                            </button>
                            <a :href="'/vendor/food/orders/' + ticket.id + '/kot'" target="_blank"
                               class="px-2.5 py-1.5 rounded-lg bg-slate-800 text-slate-200 text-[10px] font-bold">KOT</a>
                        </div>
                    </div>

                    {{-- Allergy Warning Banner --}}
                    <template x-if="ticket.allergy_notes">
                        <div class="rounded-xl bg-rose-950/90 border border-rose-500 p-2.5 text-xs space-y-2">
                            <div class="font-bold text-rose-200">⚠️ ALLERGY ALERT: <span x-text="ticket.allergy_notes"></span></div>
                            <template x-if="!ticket.allergy_acknowledged_at">
                                <button type="button" @click="ackAllergy(ticket.id)"
                                        class="w-full py-1.5 rounded-lg bg-rose-600 hover:bg-rose-500 text-white text-[11px] font-extrabold">
                                    ✓ Acknowledge Allergy Before Prep
                                </button>
                            </template>
                            <template x-if="ticket.allergy_acknowledged_at">
                                <div class="text-[10px] font-bold text-emerald-300">✓ Allergy Acknowledged by Kitchen</div>
                            </template>
                        </div>
                    </template>

                    <template x-if="ticket.kitchen_notes">
                        <div class="rounded-lg bg-amber-950/70 border border-amber-500/40 px-2.5 py-1.5 text-[11px] text-amber-200">
                            📝 Note: <span x-text="ticket.kitchen_notes"></span>
                        </div>
                    </template>

                    {{-- Station Items --}}
                    <div class="space-y-2">
                        <template x-for="item in (ticket.items || [])" :key="item.id">
                            <div class="rounded-xl bg-slate-900 border border-slate-800 p-2.5 space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="text-sm font-extrabold text-white" x-text="item.quantity + '× ' + ((item.snapshot && item.snapshot.title) || 'Dish')"></div>
                                        <div class="text-[11px] text-slate-400" x-show="item.kitchen_station" x-text="'Station: ' + (item.kitchen_station ? item.kitchen_station.name : '')"></div>
                                        <div class="text-[11px] text-amber-300" x-show="item.special_instructions" x-text="'Prep: ' + item.special_instructions"></div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase"
                                          :class="{
                                              'bg-slate-800 text-slate-300': item.kds_status === 'queued',
                                              'bg-amber-500/20 text-amber-300': item.kds_status === 'preparing',
                                              'bg-emerald-500/20 text-emerald-300': item.kds_status === 'ready' || item.kds_status === 'served',
                                              'bg-rose-500/20 text-rose-300': item.kds_status === 'cancelled'
                                          }"
                                          x-text="item.kds_status"></span>
                                </div>
                                <div class="grid grid-cols-4 gap-1" x-show="item.kds_status !== 'cancelled' && item.kds_status !== 'served'">
                                    <button type="button" @click="bumpItem(item.id, 'preparing')" class="min-h-[34px] rounded-lg bg-amber-600 hover:bg-amber-500 text-[10px] font-extrabold text-white">Cook</button>
                                    <button type="button" @click="bumpItem(item.id, 'ready')" class="min-h-[34px] rounded-lg bg-emerald-600 hover:bg-emerald-500 text-[10px] font-extrabold text-white">Ready</button>
                                    <button type="button" @click="bumpItem(item.id, 'served')" class="min-h-[34px] rounded-lg bg-sky-600 hover:bg-sky-500 text-[10px] font-extrabold text-white">Served</button>
                                    <button type="button" @click="cancelItem(item.id)" class="min-h-[34px] rounded-lg bg-slate-800 hover:bg-rose-700 text-[10px] font-bold text-slate-300">Cancel</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>

<script>
function k71KdsBoard() {
    return {
        stationId: @json($activeStationId ? (int) $activeStationId : null),
        tickets: @json($tickets->values()),
        soundEnabled: false,
        syncHealthy: true,
        lastTicketCount: {{ $tickets->count() }},
        csrf() {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        },
        init() {
            setInterval(() => this.pollFeed(), 5000);
        },
        selectStation(id) {
            this.stationId = id;
            this.pollFeed();
        },
        elapsedMinutes(iso) {
            if (!iso) return 0;
            return Math.max(0, Math.floor((Date.now() - new Date(iso).getTime()) / 60000));
        },
        playChime() {
            if (!this.soundEnabled || typeof window.AudioContext === 'undefined') return;
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(880, ctx.currentTime);
                osc.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.14);
            } catch (e) {}
        },
        async pollFeed() {
            try {
                const url = @json(route('vendor.food.kds.feed')) + (this.stationId ? ('?station_id=' + this.stationId) : '');
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) { this.syncHealthy = false; return; }
                const data = await res.json();
                if (data.success) {
                    this.syncHealthy = true;
                    const incoming = data.tickets || [];
                    if (incoming.length > this.lastTicketCount) this.playChime();
                    this.lastTicketCount = incoming.length;
                    this.tickets = incoming;
                }
            } catch (e) {
                this.syncHealthy = false;
            }
        },
        async bumpItem(itemId, status) {
            await fetch('/vendor/food/kds/items/' + itemId + '/status', {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() },
                body: JSON.stringify({ kds_status: status })
            });
            await this.pollFeed();
        },
        async cancelItem(itemId) {
            const reason = prompt('Reason for cancelling item in kitchen (e.g., Guest changed order / Out of ingredient):') || 'Kitchen cancelled item';
            await fetch('/vendor/food/kds/items/' + itemId + '/cancel', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() },
                body: JSON.stringify({ reason })
            });
            await this.pollFeed();
        },
        async togglePriority(orderId) {
            await fetch('/vendor/food/kds/orders/' + orderId + '/priority', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() }
            });
            await this.pollFeed();
        },
        async ackAllergy(orderId) {
            await fetch('/vendor/food/kds/orders/' + orderId + '/acknowledge-allergy', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() }
            });
            await this.pollFeed();
        }
    };
}
</script>
</x-layouts.vendor>
