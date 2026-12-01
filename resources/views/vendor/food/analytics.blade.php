<x-layouts.vendor title="Food OS Analytics">
<div class="max-w-7xl mx-auto space-y-6 pb-16">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[10px] font-extrabold uppercase mb-1">Database-Backed Ledger Metrics</span>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900">Restaurant Performance &amp; Financials</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ $start->format('d M Y') }} – {{ $end->format('d M Y') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @foreach(['today' => 'Today', '7d' => '7 Days', '30d' => '30 Days'] as $rKey => $rLabel)
                <a href="{{ route('vendor.food.analytics', ['range' => $rKey]) }}"
                   class="px-3 py-2 rounded-xl text-xs font-bold {{ $range === $rKey ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $rLabel }}</a>
            @endforeach
            <a href="{{ route('vendor.food.analytics.export', ['range' => $range]) }}"
               class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">Export CSV ↓</a>
        </div>
    </div>

    @if($metrics['total_orders'] === 0)
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-2">
            <div class="text-3xl">📊</div>
            <h2 class="text-base font-extrabold text-slate-900">No Food Orders Recorded in This Period</h2>
            <p class="text-xs text-slate-500">Real sales, kitchen prep duration, and split settlement figures will populate automatically once orders are placed.</p>
        </div>
    @else
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-bold uppercase text-slate-500">Collected Payments</div>
                <div class="text-2xl font-black text-emerald-700 mt-1">₹{{ number_format($metrics['collected_payments_paise'] / 100, 2) }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-bold uppercase text-slate-500">Outstanding Unpaid</div>
                <div class="text-2xl font-black text-amber-700 mt-1">₹{{ number_format($metrics['outstanding_balance_paise'] / 100, 2) }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-bold uppercase text-slate-500">Net After Refund &amp; Fee</div>
                <div class="text-2xl font-black text-slate-900 mt-1">₹{{ number_format($metrics['net_settlement_paise'] / 100, 2) }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-bold uppercase text-slate-500">Avg Order Value</div>
                <div class="text-2xl font-black text-slate-900 mt-1">₹{{ number_format($metrics['avg_order_value_paise'] / 100, 2) }}</div>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-bold uppercase text-slate-500">Total Orders</div>
                <div class="text-xl font-black text-slate-900 mt-1">{{ $metrics['total_orders'] }} ({{ $metrics['cancellation_rate'] }}% cancelled)</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-bold uppercase text-slate-500">Avg Kitchen Prep</div>
                <div class="text-xl font-black text-slate-900 mt-1">{{ $metrics['avg_prep_minutes'] !== null ? ($metrics['avg_prep_minutes'] . ' mins') : '—' }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-bold uppercase text-slate-500">Avg Table Session</div>
                <div class="text-xl font-black text-slate-900 mt-1">{{ $metrics['avg_session_minutes'] !== null ? ($metrics['avg_session_minutes'] . ' mins') : '—' }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[11px] font-bold uppercase text-slate-500">Waiter Call Response</div>
                <div class="text-xl font-black text-slate-900 mt-1">{{ $metrics['avg_service_response_seconds'] !== null ? ($metrics['avg_service_response_seconds'] . ' sec') : '—' }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-2">
                <h2 class="text-sm font-black text-slate-900">Top Selling Dishes</h2>
                @forelse($metrics['popular_dishes'] as $pd)
                    <div class="flex justify-between text-xs bg-slate-50 rounded-xl px-3 py-2">
                        <span class="font-bold text-slate-900">{{ $pd['title'] }}</span>
                        <span class="text-slate-600">{{ $pd['qty'] }} sold · ₹{{ number_format($pd['revenue_paise'] / 100, 2) }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">No dish sales data yet.</p>
                @endforelse
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-2">
                <h2 class="text-sm font-black text-slate-900">Financial Deductions &amp; Tips</h2>
                <div class="space-y-1.5 text-xs">
                    <div class="flex justify-between"><span>Gross Subtotal</span><strong>₹{{ number_format($metrics['gross_order_value_paise'] / 100, 2) }}</strong></div>
                    <div class="flex justify-between"><span>Discounts</span><strong>₹{{ number_format($metrics['discounts_paise'] / 100, 2) }}</strong></div>
                    <div class="flex justify-between"><span>Taxes Collected</span><strong>₹{{ number_format($metrics['taxes_paise'] / 100, 2) }}</strong></div>
                    <div class="flex justify-between"><span>Server Tips</span><strong>₹{{ number_format($metrics['tips_paise'] / 100, 2) }}</strong></div>
                    <div class="flex justify-between text-rose-700"><span>Refunds Issued</span><strong>₹{{ number_format($metrics['refunds_paise'] / 100, 2) }}</strong></div>
                    <div class="flex justify-between text-amber-700"><span>Platform Commission</span><strong>₹{{ number_format($metrics['commission_paise'] / 100, 2) }}</strong></div>
                </div>
            </div>
        </div>
    @endif
</div>
</x-layouts.vendor>
