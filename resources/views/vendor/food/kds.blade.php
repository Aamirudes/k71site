<x-layouts.vendor title="Kitchen Display System (KDS)">
<div class="max-w-7xl mx-auto space-y-5 pb-16 overflow-x-hidden" x-data="k71KdsBoard()" x-init="init()">

    {{-- Top KDS Control Header (Reference Dark Operational Identity) --}}
    <div class="rounded-[24px] bg-[#0B0B0E] text-white p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 border border-white/10 shadow-xl">
        <div>
            <div class="flex flex-wrap items-center gap-2.5 mb-1">
                <span class="text-[11px] font-mono font-bold uppercase tracking-[0.22em] text-white/65">KITCHEN DISPLAY</span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase"
                      :class="syncHealthy ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'bg-rose-500/20 text-rose-300 border border-rose-500/40'">
                    <span class="w-1.5 h-1.5 rounded-full animate-pulse" :class="syncHealthy ? 'bg-emerald-400' : 'bg-rose-400'"></span>
                    <span x-text="syncHealthy ? ('LIVE ' + clockStr) : 'RECONNECTING'"></span>
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black tracking-tight">{{ $vendor->shop_name }}</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="soundEnabled = !soundEnabled"
                    :class="soundEnabled ? 'bg-orange-600 text-white' : 'bg-white/10 text-white/75'"
                    class="min-h-[40px] px-3.5 py-2 rounded-xl text-xs font-bold transition">
                <span x-text="soundEnabled ? '🔔 Sound Chime ON' : '🔕 Sound Chime OFF'"></span>
            </button>

            <form method="POST" action="{{ route('vendor.food.kds.stations.store') }}" class="flex items-center gap-1.5">
                @csrf
                <input type="text" name="name" required placeholder="Add Station (Tandoor/Bar)" class="min-h-[40px] rounded-xl bg-black/60 border border-white/15 px-3 text-xs text-white placeholder:text-white/40">
                <button type="submit" class="min-h-[40px] px-3.5 py-2 rounded-xl bg-white text-black text-xs font-extrabold">+ Station</button>
            </form>
        </div>
    </div>

    {{-- Station Tabs --}}
    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
        <button type="button" @click="selectStation(null)"
                :class="stationId === null ? 'bg-orange-600 text-white' : 'bg-[#121216] text-white/70 border border-white/10 hover:text-white'"
                class="shrink-0 min-h-[40px] px-4 py-2 rounded-xl text-xs font-extrabold transition">
            All Stations (Board)
        </button>
        @foreach($stations as $st)
            <button type="button" @click="selectStation({{ $st->id }})"
                    :class="stationId === {{ $st->id }} ? 'bg-orange-600 text-white' : 'bg-[#121216] text-white/70 border border-white/10 hover:text-white'"
                    class="shrink-0 min-h-[40px] px-4 py-2 rounded-xl text-xs font-extrabold uppercase tracking-wider transition">
                {{ $st->name }}
            </button>
        @endforeach
    </div>

    @if(session('success'))
        <div class="p-3.5 rounded-xl bg-emerald-950/90 border border-emerald-500/40 text-emerald-200 text-xs font-bold">✓ {{ session('success') }}</div>
    @endif

    <template x-if="tickets.length === 0">
        <div class="rounded-[24px] bg-[#0B0B0E] text-white border border-white/10 p-12 text-center">
            <p class="text-sm font-bold text-white/75">No active kitchen tickets in queue right now.</p>
            <p class="text-xs text-white/45 mt-1">New QR dine-in, POS, pickup, and delivery orders will appear automatically by kitchen station.</p>
        </div>
    </template>

    {{-- Columnar Station KDS View (Reference Video: TANDOOR | CURRY | DRINKS) --}}
    <div x-show="tickets.length > 0 && stationId === null" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <template x-for="st in stations" :key="'col-' + st.id">
            <div class="rounded-[22px] bg-[#0B0B0E] border border-white/10 p-3.5 space-y-3">
                <div class="border-b border-white/10 pb-2 text-center">
                    <span class="text-[11px] font-mono font-black uppercase tracking-[0.22em] text-white/75" x-text="st.name"></span>
                </div>

                <template x-if="ticketsForStation(st.id).length === 0">
                    <div class="py-8 text-center text-xs text-white/35">All caught up</div>
                </template>

                <div class="space-y-3">
                    <template x-for="entry in ticketsForStation(st.id)" :key="'st-' + st.id + '-ord-' + entry.ticket.id">
                        <div class="rounded-2xl bg-[#15151A] border p-3.5 space-y-2.5 text-white"
                             :class="entry.ticket.priority === 'rush' ? 'border-rose-500 ring-1 ring-rose-500/40' : 'border-white/10'">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-base font-black" x-text="entry.ticket.table ? entry.ticket.table.label : ('#' + entry.ticket.order_number)"></span>
                                <span class="font-mono text-xs font-extrabold tabular-nums"
                                      :class="timerColorClass(entry.ticket.created_at)"
                                      x-text="elapsedMmSs(entry.ticket.created_at)"></span>
                            </div>

                            <template x-if="entry.ticket.allergy_notes">
                                <div class="rounded-lg bg-rose-950/90 border border-rose-500/60 px-2.5 py-2 text-[11px] space-y-1.5">
                                    <div class="font-bold text-rose-200">⚠️ ALLERGY: <span x-text="entry.ticket.allergy_notes"></span></div>
                                    <button x-show="!entry.ticket.allergy_acknowledged_at" type="button" @click="ackAllergy(entry.ticket.id)"
                                            class="w-full py-1 rounded bg-rose-600 text-white text-[10px] font-extrabold uppercase">
                                        Acknowledge Allergy
                                    </button>
                                </div>
                            </template>

                            <div class="space-y-2">
                                <template x-for="item in entry.items" :key="item.id">
                                    <div class="rounded-xl bg-black/40 border border-white/5 p-2.5 space-y-2">
                                        <div class="flex items-start justify-between gap-2">
                                            <div>
                                                <div class="text-xs font-bold text-white" x-text="((item.snapshot && item.snapshot.title) || 'Dish') + ' ×' + item.quantity"></div>
                                                <div class="text-[10px] text-amber-300 mt-0.5" x-show="item.special_instructions" x-text="item.special_instructions"></div>
                                            </div>
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase"
                                                  :class="itemBadgeClass(item.kds_status)"
                                                  x-text="item.kds_status"></span>
                                        </div>
                                        <div class="grid grid-cols-4 gap-1" x-show="item.kds_status !== 'cancelled' && item.kds_status !== 'served'">
                                            <button type="button" @click="bumpItem(item.id, 'preparing')" class="min-h-[34px] rounded-lg bg-amber-600 hover:bg-amber-500 text-[10px] font-extrabold">Cook</button>
                                            <button type="button" @click="bumpItem(item.id, 'ready')" class="min-h-[34px] rounded-lg bg-emerald-600 hover:bg-emerald-500 text-[10px] font-extrabold">Ready</button>
                                            <button type="button" @click="bumpItem(item.id, 'served')" class="min-h-[34px] rounded-lg bg-sky-600 hover:bg-sky-500 text-[10px] font-extrabold">Serve</button>
                                            <button type="button" @click="cancelItem(item.id)" class="min-h-[34px] rounded-lg bg-white/10 hover:bg-rose-700 text-[10px] font-bold">✕</button>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <div class="flex items-center justify-between pt-1 text-[10px] text-white/45">
                                <button type="button" @click="togglePriority(entry.ticket.id)" class="hover:text-orange-400 font-bold" x-text="entry.ticket.priority === 'rush' ? '🔥 RUSH ON' : 'Mark Rush'"></button>
                                <a :href="'/vendor/food/orders/' + entry.ticket.id + '/kot'" target="_blank" class="hover:text-white font-bold">Print KOT ↗</a>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>

    {{-- Focused Single-Station View --}}
    <div x-show="tickets.length > 0 && stationId !== null" x-cloak class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        <template x-for="ticket in tickets" :key="'single-' + ticket.id">
            <div class="rounded-2xl border bg-[#0B0B0E] text-white p-4 space-y-3"
                 :class="ticket.priority === 'rush' ? 'border-rose-500' : 'border-white/10'">
                <div class="flex items-center justify-between border-b border-white/10 pb-2.5">
                    <div>
                        <span class="text-base font-black" x-text="'#' + ticket.order_number"></span>
                        <span class="ml-2 px-2 py-0.5 rounded bg-orange-600/20 text-orange-300 text-[10px] font-extrabold uppercase"
                              x-text="ticket.table ? ticket.table.label : (ticket.service_mode || ticket.order_type || 'ORDER')"></span>
                    </div>
                    <span class="font-mono text-xs font-extrabold" :class="timerColorClass(ticket.created_at)" x-text="elapsedMmSs(ticket.created_at)"></span>
                </div>
                <div class="space-y-2">
                    <template x-for="item in (ticket.items || [])" :key="item.id">
                        <div class="rounded-xl bg-[#15151A] p-3 space-y-2">
                            <div class="flex justify-between">
                                <span class="text-sm font-bold" x-text="item.quantity + '× ' + ((item.snapshot && item.snapshot.title) || 'Dish')"></span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase" :class="itemBadgeClass(item.kds_status)" x-text="item.kds_status"></span>
                            </div>
                            <div class="grid grid-cols-4 gap-1" x-show="item.kds_status !== 'cancelled' && item.kds_status !== 'served'">
                                <button type="button" @click="bumpItem(item.id, 'preparing')" class="min-h-[36px] rounded-lg bg-amber-600 text-[10px] font-extrabold">Cook</button>
                                <button type="button" @click="bumpItem(item.id, 'ready')" class="min-h-[36px] rounded-lg bg-emerald-600 text-[10px] font-extrabold">Ready</button>
                                <button type="button" @click="bumpItem(item.id, 'served')" class="min-h-[36px] rounded-lg bg-sky-600 text-[10px] font-extrabold">Serve</button>
                                <button type="button" @click="cancelItem(item.id)" class="min-h-[36px] rounded-lg bg-white/10 text-[10px] font-bold">Cancel</button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>
</div>

<script>
function k71KdsBoard() {
    return {
        stationId: @json($activeStationId ? (int) $activeStationId : null),
        stations: @json($stations->values()),
        tickets: @json($tickets->values()),
        soundEnabled: false,
        syncHealthy: true,
        clockStr: '',
        nowTs: Date.now(),
        lastTicketCount: {{ $tickets->count() }},
        csrf() {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        },
        init() {
            this.updateClock();
            setInterval(() => { this.nowTs = Date.now(); this.updateClock(); }, 1000);
            setInterval(() => this.pollFeed(), 5000);
        },
        updateClock() {
            const d = new Date();
            this.clockStr = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
        },
        selectStation(id) {
            this.stationId = id;
            this.pollFeed();
        },
        ticketsForStation(stId) {
            const rows = [];
            for (const t of this.tickets) {
                const matching = (t.items || []).filter(i => Number(i.kitchen_station_id) === Number(stId));
                if (matching.length > 0) rows.push({ ticket: t, items: matching });
            }
            return rows;
        },
        elapsedMmSs(iso) {
            if (!iso) return '00:00';
            const sec = Math.max(0, Math.floor((this.nowTs - new Date(iso).getTime()) / 1000));
            return String(Math.floor(sec / 60)).padStart(2, '0') + ':' + String(sec % 60).padStart(2, '0');
        },
        timerColorClass(iso) {
            if (!iso) return 'text-emerald-400';
            const mins = (this.nowTs - new Date(iso).getTime()) / 60000;
            if (mins >= {{ (int) ($vendor->settings?->kds_rush_threshold_mins ?? 18) }}) return 'text-rose-400';
            if (mins >= 5) return 'text-amber-400';
            return 'text-emerald-400';
        },
        itemBadgeClass(status) {
            if (status === 'queued') return 'bg-white/10 text-white/75';
            if (status === 'preparing') return 'bg-amber-500/20 text-amber-300';
            if (status === 'ready' || status === 'served') return 'bg-emerald-500/20 text-emerald-300';
            return 'bg-rose-500/20 text-rose-300';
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
                    this.stations = data.stations || this.stations;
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
            const reason = prompt('Reason for cancelling item in kitchen:') || 'Kitchen cancelled item';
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
