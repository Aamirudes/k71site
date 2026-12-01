<x-layouts.vendor title="Bill #{{ $bill->bill_number }}">
<div class="max-w-4xl mx-auto space-y-6 pb-16">
    <div class="flex items-center justify-between gap-2">
        <a href="{{ route('vendor.food.billing') }}" class="text-xs font-bold text-slate-600 hover:text-slate-900">← All Bills</a>
        <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase {{ $bill->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
            {{ str_replace('_', ' ', $bill->status) }}
        </span>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold">✓ {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-bold">! {{ session('error') }}</div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
        <div class="flex justify-between items-center border-b border-slate-100 pb-3">
            <div>
                <h1 class="text-xl font-black text-slate-900">Bill #{{ $bill->bill_number }}</h1>
                <p class="text-xs text-slate-500">{{ $bill->tableSession?->table ? ('Table ' . $bill->tableSession->table->label) : 'Counter / Order Bill' }}</p>
            </div>
            <div class="text-right">
                <div class="text-xs text-slate-500">Remaining Balance</div>
                <div class="text-2xl font-black text-slate-900">₹{{ number_format($bill->remaining_paise / 100, 2) }}</div>
            </div>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs bg-slate-50 rounded-xl p-3">
            <div><span class="text-slate-500 block">Subtotal</span><strong>₹{{ number_format($bill->subtotal_paise / 100, 2) }}</strong></div>
            <div><span class="text-slate-500 block">Service Charge</span><strong>₹{{ number_format($bill->service_charge_paise / 100, 2) }}</strong></div>
            <div><span class="text-slate-500 block">Taxes</span><strong>₹{{ number_format($bill->tax_paise / 100, 2) }}</strong></div>
            <div><span class="text-slate-500 block">Tip</span><strong>₹{{ number_format($bill->tip_paise / 100, 2) }}</strong></div>
            <div><span class="text-slate-500 block">Paid</span><strong class="text-emerald-700">₹{{ number_format($bill->paid_paise / 100, 2) }}</strong></div>
        </div>
    </div>

    {{-- Record Payment (Full or Split Share) --}}
    @if($bill->remaining_paise > 0)
        <form method="POST" action="{{ route('vendor.food.billing.pay', $bill->id) }}" class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            @csrf
            <h2 class="text-sm font-black text-slate-900">Record Payment / Split Allocation</h2>
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Amount (INR)</label>
                    <input type="number" step="0.01" min="0.01" name="amount_rupees" value="{{ number_format($bill->remaining_paise / 100, 2, '.', '') }}" required class="w-full min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Method</label>
                    <select name="payment_method" class="w-full min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs bg-white">
                        <option value="cash">Cash</option>
                        <option value="upi">UPI</option>
                        <option value="card">Card</option>
                        <option value="bank_transfer">Bank Transfer</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Payer / Guest Name</label>
                    <input type="text" name="guest_name" placeholder="Optional" class="w-full min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Reference</label>
                    <input type="text" name="provider_reference" placeholder="UTR / Auth code" class="w-full min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
                </div>
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" name="close_session_on_settle" value="1" checked class="accent-orange-600">
                <span>Automatically free table &amp; close session when balance reaches ₹0</span>
            </label>
            <div>
                <button type="submit" class="min-h-[42px] px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold">
                    Confirm Payment
                </button>
            </div>
        </form>
    @endif

    {{-- Payment Ledger & Receipts --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            <h2 class="text-sm font-black text-slate-900">Payments &amp; Refunds</h2>
            @forelse($bill->payments as $pay)
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs flex justify-between items-center">
                    <div>
                        <strong class="uppercase">{{ $pay->payment_method }}</strong> · ₹{{ number_format($pay->amount_paise / 100, 2) }}
                        <span class="block text-slate-500">{{ $pay->guest_name ?: 'Guest' }} · {{ $pay->status }}</span>
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-500">No payments recorded yet.</p>
            @endforelse

            @if($bill->paid_paise > 0)
                <form method="POST" action="{{ route('vendor.food.billing.refund', $bill->id) }}" class="pt-3 border-t border-slate-200 space-y-2">
                    @csrf
                    <div class="text-xs font-bold text-rose-700">Issue Refund (Owner / Authorized Manager)</div>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" name="amount_paise" min="1" max="{{ $bill->paid_paise }}" placeholder="Amount in paise" required class="min-h-[38px] rounded-lg border border-slate-300 px-2.5 text-xs">
                        <input type="text" name="reason" placeholder="Refund reason" required class="min-h-[38px] rounded-lg border border-slate-300 px-2.5 text-xs">
                    </div>
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-600 text-white text-xs font-bold">Issue Refund</button>
                </form>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            <h2 class="text-sm font-black text-slate-900">Digital Receipts</h2>
            <form method="POST" action="{{ route('vendor.food.billing.receipt', $bill->id) }}" class="space-y-2">
                @csrf
                <div class="flex gap-2">
                    <select name="channel" class="min-h-[38px] rounded-xl border border-slate-300 px-3 text-xs bg-white">
                        <option value="download">Digital Copy</option>
                        <option value="print">Print Copy</option>
                        <option value="email">Send Email</option>
                    </select>
                    <input type="email" name="email" placeholder="Customer email (for Email)" class="flex-1 min-h-[38px] rounded-xl border border-slate-300 px-3 text-xs">
                </div>
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">Generate Receipt</button>
            </form>
            @foreach($bill->receipts as $rec)
                <div class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs flex justify-between">
                    <span>#{{ $rec->receipt_number }} ({{ $rec->channel }})</span>
                    <span class="font-bold">{{ $rec->delivery_status }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>
</x-layouts.vendor>
