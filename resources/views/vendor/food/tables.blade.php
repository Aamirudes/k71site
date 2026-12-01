<x-layouts.vendor title="Tables, Floor Plan & QR Calls">
<div class="max-w-7xl mx-auto space-y-6 pb-16" x-data="{ viewMode: 'floor', selectedTable: null }">

    {{-- Top Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-orange-100 text-orange-800 text-[10px] font-extrabold uppercase tracking-wider mb-1">
                K71 Floor & QR Control
            </span>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900">Tables, Floor Plan &amp; Waiter Calls</h1>
            <p class="text-xs text-slate-500 mt-0.5">Manage live dining sessions, revocable table QR tokens, and service requests.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-xl border border-slate-200 bg-slate-100 p-1">
                <button type="button" @click="viewMode = 'floor'" :class="viewMode === 'floor' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600'" class="px-3 py-1.5 rounded-lg text-xs font-bold">Floor Grid</button>
                <button type="button" @click="viewMode = 'list'" :class="viewMode === 'list' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600'" class="px-3 py-1.5 rounded-lg text-xs font-bold">Mobile List</button>
            </div>
            <a href="{{ route('vendor.food.tables.qr_sheet') }}" target="_blank"
               class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-black">
                🖨️ Print QR Standees
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold">✓ {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-bold">! {{ session('error') }}</div>
    @endif

    {{-- Live Service Request Queue --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wide flex items-center gap-2">
                <span>🔔 Active Waiter &amp; Table Requests</span>
                <span class="px-2 py-0.5 rounded-full text-xs bg-rose-100 text-rose-800">{{ $serviceRequests->count() }}</span>
            </h2>
        </div>
        @if($serviceRequests->isEmpty())
            <p class="text-xs text-slate-500">All clear — no pending table calls or assistance requests right now.</p>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($serviceRequests as $req)
                    <div class="rounded-xl border p-3.5 space-y-2.5 {{ $req->urgency === 'urgent' ? 'border-rose-300 bg-rose-50/70' : 'border-amber-200 bg-amber-50/50' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-black text-slate-900">
                                🪑 {{ $req->table?->label ?? 'Table' }} · {{ $req->type_label }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $req->urgency === 'urgent' ? 'bg-rose-600 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">
                                {{ $req->urgency === 'urgent' ? 'URGENT' : $req->status }}
                            </span>
                        </div>
                        @if($req->custom_message)
                            <p class="text-xs text-slate-700 bg-white/80 rounded-lg px-2.5 py-1.5">{{ $req->custom_message }}</p>
                        @endif
                        <div class="flex items-center gap-1.5 flex-wrap">
                            @foreach(['acknowledged' => 'Acknowledge', 'in_progress' => 'On It', 'resolved' => 'Resolve'] as $nextState => $btnLabel)
                                <form method="POST" action="{{ route('vendor.food.service_requests.update', $req->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $nextState }}">
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold {{ $nextState === 'resolved' ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-300 text-slate-800' }}">
                                        {{ $btnLabel }}
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Create Area & Add Table Forms --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <form method="POST" action="{{ route('vendor.food.areas.store') }}" class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            @csrf
            <h2 class="text-sm font-extrabold text-slate-900">Add Dining Area / Zone</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <input type="text" name="name" required placeholder="e.g. Rooftop Terrace" class="sm:col-span-2 min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
                <input type="text" name="floor_label" placeholder="Floor (e.g. 2F)" class="min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
            </div>
            <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">+ Create Area</button>
        </form>

        <form method="POST" action="{{ route('vendor.food.tables.store') }}" class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            @csrf
            <h2 class="text-sm font-extrabold text-slate-900">Add Restaurant Table</h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                <input type="text" name="label" required placeholder="Label (T1, Booth 4)" class="col-span-2 sm:col-span-1 min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
                <select name="area_id" class="min-h-[40px] rounded-xl border border-slate-300 px-2.5 text-xs bg-white">
                    <option value="">Main Floor</option>
                    @foreach($areas as $area)
                        <option value="{{ $area->id }}">{{ $area->name }}</option>
                    @endforeach
                </select>
                <input type="number" name="seating_capacity" value="4" min="1" max="50" placeholder="Seats" class="min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
                <input type="text" name="access_code" placeholder="Optional PIN" class="min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
            </div>
            <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-orange-600 text-white text-xs font-bold">+ Create Table &amp; QR</button>
        </form>
    </div>

    {{-- Areas + Tables Grid/List --}}
    @php
        $sections = collect();
        foreach ($areas as $a) {
            $sections->push(['title' => $a->name . ($a->floor_label ? ' (' . $a->floor_label . ')' : ''), 'tables' => $a->tables]);
        }
        if ($unassignedTables->isNotEmpty()) {
            $sections->push(['title' => 'General Dining Floor', 'tables' => $unassignedTables]);
        }
    @endphp

    @forelse($sections as $sec)
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
            <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-2">{{ $sec['title'] }}</h2>
            <div :class="viewMode === 'floor' ? 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4' : 'space-y-3'">
                @foreach($sec['tables'] as $tbl)
                    @php
                        $sess = $tbl->activeSession;
                        $bill = $sess?->activeBill;
                        $badgeColor = match ($tbl->status) {
                            'available' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                            'occupied', 'ordered', 'preparing' => 'bg-orange-100 text-orange-800 border-orange-200',
                            'payment_pending', 'bill_requested' => 'bg-rose-100 text-rose-800 border-rose-200',
                            'cleaning' => 'bg-sky-100 text-sky-800 border-sky-200',
                            default => 'bg-slate-100 text-slate-700 border-slate-200',
                        };
                    @endphp
                    <div class="rounded-2xl border border-slate-200 p-4 space-y-3 bg-slate-50/50">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-black text-slate-900">{{ $tbl->label }}</h3>
                                    <span class="text-[11px] font-semibold text-slate-500">{{ $tbl->seating_capacity }} seats</span>
                                </div>
                                <div class="text-[11px] font-mono text-slate-500 mt-0.5">
                                    Code: {{ $tbl->table_code }} · QR v{{ $tbl->qr_token_version }}
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase border {{ $badgeColor }}">
                                {{ \App\Models\RestaurantTable::STATUS_LABELS[$tbl->status] ?? $tbl->status }}
                            </span>
                        </div>

                        @if($sess)
                            <div class="rounded-xl bg-white border border-slate-200 p-2.5 text-xs space-y-1">
                                <div class="flex justify-between">
                                    <span class="font-bold text-slate-700">Session #{{ $sess->session_code }}</span>
                                    <span class="text-slate-500">{{ $sess->guest_count }} guests</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Orders: {{ $sess->orders->count() }}</span>
                                    <span class="font-extrabold text-slate-900">Bill: ₹{{ number_format(($bill?->total_paise ?? 0) / 100, 2) }}</span>
                                </div>
                            </div>
                        @endif

                        {{-- Quick Actions --}}
                        <div class="flex flex-wrap items-center gap-1.5 pt-1">
                            <a href="{{ route('food.table.scan', $tbl->qr_token) }}" target="_blank"
                               class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 text-[11px] font-bold text-slate-800 hover:bg-slate-100">
                                Open QR Menu ↗
                            </a>
                            <form method="POST" action="{{ route('vendor.food.tables.regenerate_qr', $tbl->id) }}">
                                @csrf
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 text-[11px] font-bold text-amber-700 hover:bg-amber-50">
                                    Rotate QR
                                </button>
                            </form>
                            @if($sess)
                                <form method="POST" action="{{ route('vendor.food.sessions.close', $sess->id) }}">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-[11px] font-bold">
                                        Close Session
                                    </button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('vendor.food.tables.open_session', $tbl->id) }}">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-orange-600 text-white text-[11px] font-bold">
                                        Seat Walk-In
                                    </button>
                                </form>
                            @endif
                        </div>

                        {{-- Status & PIN Update Form --}}
                        <form method="POST" action="{{ route('vendor.food.tables.update', $tbl->id) }}" class="flex items-center gap-1.5 pt-2 border-t border-slate-200">
                            @csrf
                            @method('PUT')
                            <select name="status" class="flex-1 min-h-[34px] rounded-lg border border-slate-300 px-2 text-[11px] bg-white">
                                @foreach(\App\Models\RestaurantTable::STATUS_LABELS as $stKey => $stLabel)
                                    <option value="{{ $stKey }}" {{ $tbl->status === $stKey ? 'selected' : '' }}>{{ $stLabel }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="min-h-[34px] px-2.5 rounded-lg bg-slate-200 text-slate-900 text-[11px] font-bold">Save</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            No tables created yet. Add a dining zone or table above to generate revocable QR ordering standees.
        </div>
    @endforelse
</div>
</x-layouts.vendor>
