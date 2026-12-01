<x-layouts.vendor title="Table Reservations">
<div class="max-w-6xl mx-auto space-y-6 pb-16">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <span class="inline-flex px-2.5 py-0.5 rounded-full bg-purple-100 text-purple-800 text-[10px] font-extrabold uppercase mb-1">Booking &amp; Conflict Guard</span>
        <h1 class="text-xl sm:text-2xl font-black text-slate-900">Table Reservations</h1>
        <p class="text-xs text-slate-500 mt-0.5">Prevent table double-bookings and seat guests straight into live table sessions.</p>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold">✓ {{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-bold">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('vendor.food.reservations.store') }}" class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
        @csrf
        <h2 class="text-sm font-black text-slate-900">Create Reservation</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
            <input type="text" name="customer_name" required placeholder="Guest Name" class="min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
            <input type="text" name="customer_phone" required placeholder="Phone" class="min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
            <input type="number" name="party_size" value="2" min="1" max="40" required placeholder="Guests" class="min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
            <input type="datetime-local" name="reserved_for" required class="min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
            <select name="table_id" class="min-h-[40px] rounded-xl border border-slate-300 px-2.5 text-xs bg-white">
                <option value="">Assign Table (Optional)</option>
                @foreach($tables as $t)
                    <option value="{{ $t->id }}">{{ $t->label }} ({{ $t->seating_capacity }}p)</option>
                @endforeach
            </select>
            <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-orange-600 text-white text-xs font-bold">+ Book Table</button>
        </div>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
        <h2 class="text-sm font-black text-slate-900">Upcoming &amp; Recent Reservations</h2>
        @forelse($reservations as $res)
            <div class="rounded-xl border border-slate-200 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-extrabold text-slate-900">{{ $res->customer_name }} ({{ $res->party_size }} guests)</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-100 text-slate-800">{{ $res->status }}</span>
                        @if($res->table)
                            <span class="px-2 py-0.5 rounded-md bg-indigo-100 text-indigo-800 text-[10px] font-bold">🪑 {{ $res->table->label }}</span>
                        @endif
                    </div>
                    <div class="text-xs text-slate-500 mt-0.5">
                        {{ $res->reserved_for->format('d M Y, h:i A') }} · 📞 {{ $res->customer_phone }} · Ref: {{ $res->reservation_code }}
                    </div>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    @foreach(['confirmed' => 'Confirm', 'seated' => 'Seat Party', 'completed' => 'Complete', 'cancelled' => 'Cancel'] as $st => $lbl)
                        <form method="POST" action="{{ route('vendor.food.reservations.status', $res->id) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $st }}">
                            <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-bold bg-white hover:bg-slate-100">{{ $lbl }}</button>
                        </form>
                    @endforeach
                </div>
            </div>
        @empty
            <p class="text-xs text-slate-500">No table reservations booked yet.</p>
        @endforelse
        {{ $reservations->links() }}
    </div>
</div>
</x-layouts.vendor>
