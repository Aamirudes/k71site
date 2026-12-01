<x-layouts.vendor title="Billing & Split Checks">
<div class="max-w-7xl mx-auto space-y-6 pb-16">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold uppercase mb-1">Transactional Cashier Ledger</span>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900">Bills, Split Payments &amp; Receipts</h1>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold">✓ {{ session('success') }}</div>
    @endif

    <div class="space-y-3">
        @forelse($bills as $bill)
            <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-black text-slate-900">{{ $bill->bill_number }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $bill->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($bill->status === 'partially_paid' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-800') }}">
                            {{ str_replace('_', ' ', $bill->status) }}
                        </span>
                        @if($bill->tableSession?->table)
                            <span class="px-2 py-0.5 rounded-md bg-indigo-100 text-indigo-800 text-[10px] font-bold">🪑 {{ $bill->tableSession->table->label }}</span>
                        @endif
                    </div>
                    <div class="text-xs text-slate-500 mt-1">
                        Total: ₹{{ number_format($bill->total_paise / 100, 2) }} · Paid: ₹{{ number_format($bill->paid_paise / 100, 2) }} · Remaining: <strong class="text-slate-900">₹{{ number_format($bill->remaining_paise / 100, 2) }}</strong>
                    </div>
                </div>
                <a href="{{ route('vendor.food.billing.show', $bill->id) }}"
                   class="min-h-[40px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">
                    Manage Bill &amp; Split →
                </a>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                No restaurant bills generated yet. Dine-in QR orders and POS bills appear here automatically.
            </div>
        @endforelse
    </div>

    {{ $bills->links() }}
</div>
</x-layouts.vendor>
