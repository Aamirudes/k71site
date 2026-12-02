<x-layouts.vendor title="Staff Orders & Quick POS">
@php
    $firstOrder = $orders->first();
@endphp
<div class="max-w-7xl mx-auto space-y-5 pb-16 overflow-x-hidden"
     x-data="{
         posOpen: false,
         serviceMode: 'dine_in',
         posItems: [{ product_id: '', quantity: 1 }],
         selectedOrderId: {{ (int) ($firstOrder?->id ?? 0) }}
     }">

    {{-- Top Obsidian Header (Matches Reference 04 KITCHEN Staff Screen) --}}
    <div class="rounded-[24px] bg-[#0B0B0E] text-white border border-white/10 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xl">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-extrabold tracking-tight">{{ $vendor->shop_name }}.</span>
                <span class="text-[11px] font-mono uppercase tracking-[0.2em] text-white/50">STAFF</span>
                <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-400">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> LIVE
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black">Unified Orders &amp; POS Counter</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="posOpen = !posOpen"
                    class="min-h-[42px] px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-500 text-white text-xs font-extrabold transition">
                + New POS Order
            </button>
            <a href="{{ route('vendor.food.kds') }}" class="min-h-[42px] inline-flex items-center px-4 py-2 rounded-xl bg-white text-black text-xs font-extrabold">
                Open KDS →
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-950/90 border border-emerald-500/40 text-emerald-200 text-xs font-bold">✓ {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-950/90 border border-rose-500/40 text-rose-200 text-xs font-bold">! {{ session('error') }}</div>
    @endif

    {{-- POS Quick Order Drawer --}}
    <form method="POST" action="{{ route('vendor.food.pos.orders.store') }}" x-show="posOpen" x-cloak
          class="rounded-2xl bg-[#121216] text-white border-2 border-orange-500/70 p-5 space-y-4">
        @csrf
        <div class="flex items-center justify-between border-b border-white/10 pb-2">
            <h2 class="text-xs font-mono font-bold uppercase tracking-widest text-orange-400">Create Staff POS / Walk-In Order</h2>
            <button type="button" @click="posOpen = false" class="text-xs font-bold text-white/60 hover:text-white">Close ✕</button>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div>
                <label class="block text-[10px] font-mono uppercase text-white/55 mb-1">Service Mode</label>
                <select name="service_mode" x-model="serviceMode" class="w-full min-h-[40px] rounded-xl bg-black/60 border border-white/15 px-3 text-xs text-white">
                    <option value="dine_in">Dine-In (Table)</option>
                    <option value="takeaway">Takeaway / Counter</option>
                    <option value="pickup">Self-Pickup</option>
                    <option value="delivery">Direct Delivery</option>
                </select>
            </div>
            <div x-show="serviceMode === 'dine_in'">
                <label class="block text-[10px] font-mono uppercase text-white/55 mb-1">Table</label>
                <select name="table_id" class="w-full min-h-[40px] rounded-xl bg-black/60 border border-white/15 px-3 text-xs text-white">
                    <option value="">Walk-in Counter</option>
                    @foreach($tables as $tbl)
                        <option value="{{ $tbl->id }}">{{ $tbl->label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-mono uppercase text-white/55 mb-1">Guest Name</label>
                <input type="text" name="customer_name" placeholder="Optional" class="w-full min-h-[40px] rounded-xl bg-black/60 border border-white/15 px-3 text-xs text-white">
            </div>
            <div>
                <label class="block text-[10px] font-mono uppercase text-white/55 mb-1">Allergy Warning</label>
                <input type="text" name="allergy_notes" placeholder="e.g. No Peanuts" class="w-full min-h-[40px] rounded-xl bg-black/60 border border-rose-500/40 px-3 text-xs text-white">
            </div>
        </div>

        <div class="space-y-2">
            <label class="block text-[10px] font-mono uppercase text-white/55">Dishes</label>
            <template x-for="(row, idx) in posItems" :key="idx">
                <div class="flex items-center gap-2">
                    <select :name="'items[' + idx + '][product_id]'" x-model="row.product_id" required class="flex-1 min-h-[40px] rounded-xl bg-black/60 border border-white/15 px-3 text-xs text-white">
                        <option value="">Choose dish...</option>
                        @foreach($dishes as $dish)
                            <option value="{{ $dish->id }}">{{ $dish->title }} (₹{{ number_format($dish->base_price / 100, 2) }})</option>
                        @endforeach
                    </select>
                    <input type="number" :name="'items[' + idx + '][quantity]'" x-model.number="row.quantity" min="1" max="100" required class="w-20 min-h-[40px] rounded-xl bg-black/60 border border-white/15 px-3 text-xs text-white">
                    <button type="button" x-show="posItems.length > 1" @click="posItems.splice(idx, 1)" class="px-2.5 py-2 rounded-lg bg-white/10 text-xs font-bold">✕</button>
                </div>
            </template>
            <button type="button" @click="posItems.push({ product_id: '', quantity: 1 })" class="px-3 py-1.5 rounded-lg bg-white/10 text-xs font-bold text-white">+ Add Another Dish</button>
        </div>

        <input type="text" name="kitchen_notes" placeholder="Kitchen notes..." class="w-full min-h-[40px] rounded-xl bg-black/60 border border-white/15 px-3 text-xs text-white">
        <button type="submit" class="min-h-[42px] px-5 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-500 text-white text-xs font-extrabold">Submit POS Order &amp; Fire to KDS</button>
    </form>

    {{-- Filters --}}
    <div class="rounded-2xl bg-[#111115] border border-white/10 p-3.5 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach(['all' => 'All Modes', 'dine_in' => 'Dine-In', 'takeaway' => 'Takeaway', 'pickup' => 'Pickup', 'delivery' => 'Delivery'] as $mKey => $mLabel)
                <a href="{{ route('vendor.food.orders', array_filter(['mode' => $mKey, 'status' => $status, 'search' => $search])) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-bold {{ $mode === $mKey ? 'bg-white text-black' : 'bg-white/5 text-white/70 hover:text-white' }}">{{ $mLabel }}</a>
            @endforeach
        </div>
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach(['active' => 'Active', 'new' => 'New', 'ready' => 'Ready', 'scheduled' => 'Scheduled', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $sKey => $sLabel)
                <a href="{{ route('vendor.food.orders', array_filter(['mode' => $mode, 'status' => $sKey, 'search' => $search])) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-bold {{ $status === $sKey ? 'bg-orange-600 text-white' : 'bg-white/5 text-white/70 hover:text-white' }}">{{ $sLabel }}</a>
            @endforeach
        </div>
    </div>

    {{-- Split Operational Orders Grid (Left Queue + Right Kitchen Send Card) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-5 space-y-2.5">
            <div class="text-[10px] font-mono uppercase tracking-[0.2em] text-slate-500 px-1">NEW &amp; ACTIVE TICKETS</div>
            @forelse($orders as $order)
                <button type="button" @click="selectedOrderId = {{ $order->id }}"
                        :class="selectedOrderId === {{ $order->id }} ? 'ring-2 ring-orange-500' : ''"
                        class="w-full text-left rounded-2xl p-4 transition {{ $order->status === 'pending' ? 'bg-white text-slate-950 shadow-lg border border-slate-200' : 'bg-[#121216] text-white border border-white/10' }}">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <span class="text-sm font-black">
                            {{ $order->table ? $order->table->label : ('#' . $order->order_number) }}
                        </span>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase {{ $order->status === 'pending' ? 'bg-orange-100 text-orange-700' : 'bg-white/10 text-white/75' }}">
                            {{ $order->status === 'pending' ? 'NEW' : strtoupper($order->food_fulfillment_stage ?? $order->status) }}
                        </span>
                    </div>
                    <div class="text-xs {{ $order->status === 'pending' ? 'text-slate-600' : 'text-white/60' }} truncate">
                        {{ $order->items->map(fn ($i) => ($i->snapshot['title'] ?? 'Dish') . ($i->quantity > 1 ? ' ×' . $i->quantity : ''))->implode(', ') }}
                    </div>
                    <div class="flex items-center justify-between text-[11px] mt-2 pt-2 border-t {{ $order->status === 'pending' ? 'border-slate-100 text-slate-500' : 'border-white/10 text-white/50' }}">
                        <span>#{{ $order->order_number }}</span>
                        <span class="font-extrabold {{ $order->status === 'pending' ? 'text-slate-950' : 'text-white' }}">₹{{ number_format($order->total_amount / 100, 2) }}</span>
                    </div>
                </button>
            @empty
                <div class="rounded-2xl bg-[#121216] text-white/60 border border-white/10 p-8 text-center text-xs">
                    No food orders match these filters.
                </div>
            @endforelse
        </div>

        <div class="lg:col-span-7 space-y-4">
            @foreach($orders as $order)
                <div x-show="selectedOrderId === {{ $order->id }}" x-cloak
                     class="rounded-[24px] bg-[#0B0B0E] text-white border border-white/10 p-5 sm:p-6 space-y-4 shadow-2xl">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-white/10 pb-4">
                        <div>
                            <span class="text-[11px] font-mono uppercase tracking-[0.2em] text-white/55">
                                {{ $order->table ? $order->table->label : strtoupper($order->service_mode ?? $order->order_type) }} · {{ optional($order->created_at)->format('h:i A') }}
                            </span>
                            <div class="text-2xl sm:text-3xl font-black mt-1">
                                {{ $order->item_count }} items · ₹{{ number_format($order->total_amount / 100, 2) }}
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('vendor.food.orders.kot', $order->id) }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold">Print KOT</a>
                            @if($order->bills->first())
                                <a href="{{ route('vendor.food.billing.show', $order->bills->first()->id) }}" class="px-3 py-1.5 rounded-xl bg-white text-black text-xs font-extrabold">Open Bill</a>
                            @endif
                        </div>
                    </div>

                    @if($order->allergy_notes)
                        <div class="rounded-xl bg-rose-950/90 border border-rose-500/60 px-4 py-3 text-xs text-rose-200 font-bold">
                            ⚠️ ALLERGY ALERT: {{ $order->allergy_notes }}
                        </div>
                    @endif
                    @if($order->kitchen_notes)
                        <div class="rounded-xl bg-amber-950/70 border border-amber-500/40 px-4 py-3 text-xs text-amber-200">
                            📝 Kitchen Notes: {{ $order->kitchen_notes }}
                        </div>
                    @endif

                    <div class="space-y-2">
                        @foreach($order->items as $it)
                            <div class="flex items-center justify-between gap-2 rounded-xl bg-[#15151A] border border-white/5 px-3.5 py-2.5 text-xs">
                                <div>
                                    <span class="font-bold text-white">{{ $it->quantity }}× {{ $it->snapshot['title'] ?? 'Dish' }}</span>
                                    @if($it->kitchenStation)<span class="ml-1.5 text-[10px] font-mono text-white/45">[{{ $it->kitchenStation->name }}]</span>@endif
                                    @if($it->special_instructions)<div class="text-[11px] text-amber-300 mt-0.5">{{ $it->special_instructions }}</div>@endif
                                </div>
                                <span class="px-2 py-0.5 rounded bg-white/10 text-[10px] font-bold uppercase">{{ $it->kds_status }}</span>
                            </div>
                        @endforeach
                    </div>

                    <form method="POST" action="{{ route('vendor.food.orders.fire_kitchen', $order->id) }}">
                        @csrf
                        <button type="submit"
                                class="w-full min-h-[50px] rounded-2xl bg-orange-600 hover:bg-orange-500 text-white text-sm font-black shadow-lg shadow-orange-950/50 transition">
                            {{ $order->status === 'pending' ? 'Send to kitchen →' : '🔥 Cooking / Open in Kitchen' }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>

    {{ $orders->links() }}
</div>
</x-layouts.vendor>
