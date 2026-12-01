<x-layouts.vendor title="POS & Unified Orders">
<div class="max-w-7xl mx-auto space-y-6 pb-16" x-data="{ posOpen: false, serviceMode: 'dine_in', posItems: [{ product_id: '', quantity: 1 }] }">

    {{-- Header --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-orange-100 text-orange-800 text-[10px] font-extrabold uppercase tracking-wider mb-1">
                K71 Restaurant POS & Queue
            </span>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900">Unified Orders &amp; Quick POS</h1>
            <p class="text-xs text-slate-500 mt-0.5">All Dine-In, Takeaway, Pickup, Delivery, and Scheduled orders routed to the kitchen.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="posOpen = !posOpen"
                    class="min-h-[42px] px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-extrabold">
                + New POS Order
            </button>
            <a href="{{ route('vendor.food.kds') }}" class="min-h-[42px] inline-flex items-center px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">
                Open KDS ↗
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold">✓ {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-bold">! {{ session('error') }}</div>
    @endif

    {{-- POS Quick Order Drawer --}}
    <form method="POST" action="{{ route('vendor.food.pos.orders.store') }}" x-show="posOpen" x-cloak
          class="bg-white rounded-2xl border-2 border-orange-300 p-5 space-y-4">
        @csrf
        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
            <h2 class="text-sm font-black text-slate-900 uppercase">Create Staff POS / Walk-In Order</h2>
            <button type="button" @click="posOpen = false" class="text-xs font-bold text-slate-500">Close ✕</button>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Service Mode</label>
                <select name="service_mode" x-model="serviceMode" class="w-full min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs bg-white">
                    <option value="dine_in">Dine-In (Table)</option>
                    <option value="takeaway">Takeaway / Counter</option>
                    <option value="pickup">Self-Pickup</option>
                    <option value="delivery">Direct Delivery</option>
                </select>
            </div>
            <div x-show="serviceMode === 'dine_in'">
                <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Table</label>
                <select name="table_id" class="w-full min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs bg-white">
                    <option value="">Walk-in Counter</option>
                    @foreach($tables as $tbl)
                        <option value="{{ $tbl->id }}">{{ $tbl->label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Guest Name</label>
                <input type="text" name="customer_name" placeholder="Optional" class="w-full min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Allergy Warning</label>
                <input type="text" name="allergy_notes" placeholder="e.g. No Peanuts" class="w-full min-h-[40px] rounded-xl border border-rose-200 px-3 text-xs">
            </div>
        </div>

        <div class="space-y-2">
            <label class="block text-[11px] font-bold uppercase text-slate-600">Dishes</label>
            <template x-for="(row, idx) in posItems" :key="idx">
                <div class="flex items-center gap-2">
                    <select :name="'items[' + idx + '][product_id]'" x-model="row.product_id" required class="flex-1 min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs bg-white">
                        <option value="">Choose dish...</option>
                        @foreach($dishes as $dish)
                            <option value="{{ $dish->id }}">{{ $dish->title }} (₹{{ number_format($dish->base_price / 100, 2) }})</option>
                        @endforeach
                    </select>
                    <input type="number" :name="'items[' + idx + '][quantity]'" x-model.number="row.quantity" min="1" max="100" required class="w-20 min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
                    <button type="button" x-show="posItems.length > 1" @click="posItems.splice(idx, 1)" class="px-2.5 py-2 rounded-lg bg-slate-100 text-xs font-bold">✕</button>
                </div>
            </template>
            <button type="button" @click="posItems.push({ product_id: '', quantity: 1 })" class="px-3 py-1.5 rounded-lg bg-slate-100 text-xs font-bold text-slate-700">+ Add Another Dish</button>
        </div>

        <input type="text" name="kitchen_notes" placeholder="Kitchen notes..." class="w-full min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
        <button type="submit" class="min-h-[42px] px-5 py-2.5 rounded-xl bg-orange-600 text-white text-xs font-extrabold">Submit POS Order &amp; Fire to KDS</button>
    </form>

    {{-- Filters --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach(['all' => 'All Modes', 'dine_in' => 'Dine-In', 'takeaway' => 'Takeaway', 'pickup' => 'Pickup', 'delivery' => 'Delivery'] as $mKey => $mLabel)
                <a href="{{ route('vendor.food.orders', array_filter(['mode' => $mKey, 'status' => $status, 'search' => $search])) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-bold {{ $mode === $mKey ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $mLabel }}</a>
            @endforeach
        </div>
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach(['active' => 'Active', 'new' => 'New', 'ready' => 'Ready', 'scheduled' => 'Scheduled', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $sKey => $sLabel)
                <a href="{{ route('vendor.food.orders', array_filter(['mode' => $mode, 'status' => $sKey, 'search' => $search])) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-bold {{ $status === $sKey ? 'bg-orange-600 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $sLabel }}</a>
            @endforeach
        </div>
    </div>

    {{-- Orders List --}}
    <div class="space-y-3">
        @forelse($orders as $order)
            <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-black text-slate-900">#{{ $order->order_number }}</span>
                            <span class="px-2 py-0.5 rounded-md bg-orange-100 text-orange-800 text-[10px] font-extrabold uppercase">
                                {{ $order->service_mode ? strtoupper($order->service_mode) : strtoupper(str_replace('food_', '', (string) $order->order_type)) }}
                            </span>
                            @if($order->table)
                                <span class="px-2 py-0.5 rounded-md bg-indigo-100 text-indigo-800 text-[10px] font-extrabold">🪑 {{ $order->table->label }}</span>
                            @endif
                            @if($order->is_scheduled && $order->scheduled_for)
                                <span class="px-2 py-0.5 rounded-md bg-purple-100 text-purple-800 text-[10px] font-bold">📅 {{ $order->scheduled_for->format('d M h:i A') }}</span>
                            @endif
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            Placed {{ optional($order->created_at)->format('d M, h:i A') }} · Stage: <strong class="text-slate-800">{{ $order->food_fulfillment_stage ?? $order->status }}</strong>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-base font-black text-slate-900">₹{{ number_format($order->total_amount / 100, 2) }}</span>
                        <a href="{{ route('vendor.food.orders.kot', $order->id) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-800 text-xs font-bold">Print KOT</a>
                        @if($order->bills->first())
                            <a href="{{ route('vendor.food.billing.show', $order->bills->first()->id) }}" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-bold">Open Bill</a>
                        @endif
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach($order->items as $it)
                        <span class="px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-800">
                            <strong>{{ $it->quantity }}×</strong> {{ $it->snapshot['title'] ?? 'Dish' }}
                            <em class="text-[10px] text-slate-500">({{ $it->kds_status }})</em>
                        </span>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">No orders found matching these filters.</div>
        @endforelse
    </div>

    {{ $orders->links() }}
</div>
</x-layouts.vendor>
