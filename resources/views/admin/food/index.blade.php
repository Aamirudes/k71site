<x-layouts.admin title="K71 Food OS Control Center">
<div class="max-w-7xl mx-auto space-y-6 pb-16">
    <div class="bg-white rounded-2xl border border-zinc-200 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-orange-100 text-orange-800 text-[10px] font-extrabold uppercase tracking-wider mb-1">
                food.k71.in Platform Control
            </span>
            <h1 class="text-2xl font-black text-zinc-950">K71 Food Operating System Control Center</h1>
            <p class="text-xs text-zinc-500 mt-0.5">Manage restaurants, FSSAI approvals, Food subscription plans, commission snapshots, and global Food OS policies.</p>
        </div>
        <div class="text-right">
            <div class="text-[11px] font-bold uppercase text-zinc-500">Total Food Commissions Logged</div>
            <div class="text-2xl font-black text-emerald-700">₹{{ number_format($totalFoodCommissionPaise / 100, 2) }}</div>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold">✓ {{ session('success') }}</div>
    @endif

    {{-- Platform-wide Food OS Feature Controls --}}
    <form method="POST" action="{{ route('admin.food.settings') }}" class="bg-white rounded-2xl border border-zinc-200 p-6 space-y-4">
        @csrf
        <h2 class="text-sm font-black text-zinc-900 uppercase tracking-wide">Global Food OS Settings &amp; Guardrails</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs font-semibold text-zinc-800">
            <label class="inline-flex items-center gap-2"><input type="checkbox" name="enable_qr_dine_in" value="1" {{ ($foodOsSettings['enable_qr_dine_in'] ?? '1') === '1' ? 'checked' : '' }}> Enable QR Table Dine-In Platform-Wide</label>
            <label class="inline-flex items-center gap-2"><input type="checkbox" name="enable_table_games" value="1" {{ ($foodOsSettings['enable_table_games'] ?? '1') === '1' ? 'checked' : '' }}> Allow Table Trivia Activities</label>
            <label class="inline-flex items-center gap-2"><input type="checkbox" name="enable_scheduled_orders" value="1" {{ ($foodOsSettings['enable_scheduled_orders'] ?? '1') === '1' ? 'checked' : '' }}> Allow Scheduled Pre-Orders</label>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-zinc-700 mb-1">Max Restaurant Service Charge (%)</label>
                <input type="number" step="0.1" min="0" max="25" name="max_service_charge_percent" value="{{ $foodOsSettings['max_service_charge_percent'] ?? '15' }}" class="w-full rounded-xl border border-zinc-300 px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-xs font-bold text-zinc-700 mb-1">Default Food Tax (%)</label>
                <input type="number" step="0.1" min="0" max="28" name="default_food_tax_percent" value="{{ $foodOsSettings['default_food_tax_percent'] ?? '5' }}" class="w-full rounded-xl border border-zinc-300 px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-xs font-bold text-zinc-700 mb-1">Default Commission (%)</label>
                <input type="number" step="0.1" min="0" max="40" name="default_commission_percent" value="{{ $foodOsSettings['default_commission_percent'] ?? '5' }}" class="w-full rounded-xl border border-zinc-300 px-3 py-2 text-xs">
            </div>
        </div>
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-xs font-bold">Save Platform Food OS Settings</button>
    </form>

    {{-- Registered Restaurants --}}
    <div class="bg-white rounded-2xl border border-zinc-200 p-6 space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-black text-zinc-900 uppercase">Registered Restaurants &amp; Cloud Kitchens ({{ $restaurants->total() }})</h2>
            <a href="{{ route('admin.vendor_management.plans') }}" class="text-xs font-bold text-indigo-600 hover:underline">Manage Food Plans →</a>
        </div>
        <div class="space-y-2.5">
            @forelse($restaurants as $rest)
                <div class="rounded-xl border border-zinc-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-extrabold text-zinc-950">{{ $rest->shop_name }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ in_array($rest->status, ['approved', 'active']) ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $rest->status }}</span>
                            @if($rest->isFssaiVerified())
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 border border-emerald-200 text-emerald-800">FSSAI Verified</span>
                            @elseif($rest->settings?->fssai_license_number)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 border border-amber-200 text-amber-800">FSSAI Pending</span>
                            @endif
                        </div>
                        <div class="text-xs text-zinc-500 mt-1">
                            Owner: {{ $rest->user?->email }} · Tables: {{ $rest->restaurant_tables_count }} · Active Staff: {{ $rest->restaurant_staff_count }}
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($rest->slug)
                            <a href="{{ route('food.restaurant', $rest->slug) }}" target="_blank" class="px-3 py-1.5 rounded-lg border border-zinc-300 text-xs font-bold">Storefront ↗</a>
                        @endif
                        <a href="{{ route('admin.vendor_management.show', $rest->id) }}" class="px-3 py-1.5 rounded-lg bg-zinc-950 text-white text-xs font-bold">Manage / Verify</a>
                    </div>
                </div>
            @empty
                <p class="text-xs text-zinc-500">No restaurants onboarded yet.</p>
            @endforelse
        </div>
        {{ $restaurants->links() }}
    </div>

    {{-- Recent Food Orders & Food Commission Rules --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl border border-zinc-200 p-5 space-y-2.5">
            <h2 class="text-sm font-black text-zinc-900 uppercase">Recent Food &amp; Dine-In Orders</h2>
            @forelse($recentFoodOrders as $fo)
                <div class="flex justify-between text-xs bg-zinc-50 rounded-xl px-3 py-2 border border-zinc-100">
                    <span><strong>#{{ $fo->order_number }}</strong> · {{ $fo->vendor?->shop_name }} ({{ $fo->service_mode ?? $fo->order_type }})</span>
                    <span class="font-bold">₹{{ number_format($fo->total_amount / 100, 2) }}</span>
                </div>
            @empty
                <p class="text-xs text-zinc-500">No food orders recorded yet.</p>
            @endforelse
        </div>

        <div class="bg-white rounded-2xl border border-zinc-200 p-5 space-y-2.5">
            <div class="flex justify-between items-center">
                <h2 class="text-sm font-black text-zinc-900 uppercase">Food Sector Commission Rules</h2>
                <a href="{{ route('admin.vendor_management.commissions') }}" class="text-xs font-bold text-indigo-600 hover:underline">Edit Rules →</a>
            </div>
            @forelse($foodCommissionRules as $rule)
                <div class="flex justify-between text-xs bg-zinc-50 rounded-xl px-3 py-2 border border-zinc-100">
                    <span>{{ $rule->name ?? 'Rule #' . $rule->id }}</span>
                    <span class="font-bold">{{ $rule->rate_percent }}% ({{ $rule->is_active ? 'Active' : 'Inactive' }})</span>
                </div>
            @empty
                <p class="text-xs text-zinc-500">Default platform food commission rate applies.</p>
            @endforelse
        </div>
    </div>
</div>
</x-layouts.admin>
