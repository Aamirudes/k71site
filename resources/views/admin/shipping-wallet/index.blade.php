<x-layouts.admin title="Shipping Wallet &amp; UPI Top-Up Verification">
    <div class="space-y-6">
        <!-- Header -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                        Vendor Shipping Wallet Escrow
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Receiving UPI: {{ $platformUpiId }}
                    </span>
                </div>
                <h2 class="text-2xl font-bold text-slate-900 mt-2">Vendor Shipping Wallet Verification</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Verify manual UPI payments submitted by vendors before they click Confirm Pickup, so Shiprocket charges never drain your own balance uncompensated.
                </p>
            </div>

            <!-- Editable Master Admin UPI ID -->
            <form action="{{ route('admin.shipping_wallet.upi') }}" method="POST" class="flex items-center gap-2 bg-slate-50 p-2 rounded-2xl border border-slate-200">
                @csrf
                <input type="text" name="platform_shipping_upi_id" value="{{ $platformUpiId }}" required
                       placeholder="Master Admin UPI ID"
                       class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-mono font-bold text-slate-900 w-48 sm:w-56">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-zinc-950 hover:bg-black text-white text-xs font-bold cursor-pointer">
                    Save UPI
                </button>
            </form>
        </div>

        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-xs sm:text-sm font-semibold text-emerald-900">
                ✓ {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-xs sm:text-sm font-semibold text-rose-900">
                {{ session('error') }}
            </div>
        @endif

        <!-- Stats -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl p-5 border border-amber-200 bg-gradient-to-br from-white to-amber-50/40">
                <p class="text-[11px] font-bold uppercase text-amber-700">Pending Verification</p>
                <p class="text-2xl font-black text-amber-950 mt-1">{{ $stats['pending_count'] }}</p>
                <p class="text-xs text-amber-700 mt-0.5 font-mono">₹{{ number_format($stats['pending_amount_paise'] / 100, 2) }}</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-emerald-200 bg-gradient-to-br from-white to-emerald-50/40">
                <p class="text-[11px] font-bold uppercase text-emerald-700">Total Verified Credits</p>
                <p class="text-2xl font-black text-emerald-950 mt-1 font-mono">₹{{ number_format($stats['verified_total_paise'] / 100, 2) }}</p>
                <p class="text-xs text-emerald-600 mt-0.5">Added via UTR verification</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-indigo-200 bg-gradient-to-br from-white to-indigo-50/40">
                <p class="text-[11px] font-bold uppercase text-indigo-700">Active Vendor Float</p>
                <p class="text-2xl font-black text-indigo-950 mt-1 font-mono">₹{{ number_format($stats['total_wallet_balance_paise'] / 100, 2) }}</p>
                <p class="text-xs text-indigo-600 mt-0.5">Available for pickups</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-slate-200">
                <p class="text-[11px] font-bold uppercase text-slate-500">Rate Deduction Rule</p>
                <p class="text-sm font-black text-slate-900 mt-1.5">Exact Listed Provider Rate</p>
                <p class="text-xs text-slate-500 mt-0.5">Auto-cut on Confirm Pickup</p>
            </div>
        </div>

        <!-- Status Filter Tabs -->
        <div class="flex items-center gap-2 overflow-x-auto text-xs">
            @foreach(['pending' => 'Pending Review', 'verified' => 'Verified', 'rejected' => 'Rejected', 'all' => 'All Requests'] as $k => $lbl)
                <a href="{{ route('admin.shipping_wallet.index', ['status' => $k]) }}"
                   class="px-4 py-2 rounded-xl font-bold transition {{ $status === $k ? 'bg-zinc-950 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                    {{ $lbl }}
                </a>
            @endforeach
        </div>

        <!-- Top-Up Requests List -->
        <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase font-bold">
                        <tr>
                            <th class="px-5 py-3.5 text-left">Vendor</th>
                            <th class="px-4 py-3.5 text-left">Amount &amp; UPI</th>
                            <th class="px-4 py-3.5 text-left">UTR &amp; Proof</th>
                            <th class="px-4 py-3.5 text-left">Order Ref</th>
                            <th class="px-4 py-3.5 text-left">Status</th>
                            <th class="px-5 py-3.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($topups as $tp)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-4">
                                    <div class="font-bold text-slate-900">{{ $tp->vendor?->shop_name ?? 'Vendor #' . $tp->vendor_id }}</div>
                                    <div class="text-[11px] text-slate-500">Current Wallet: <strong class="font-mono text-indigo-700">₹{{ number_format(($tp->vendor?->shipping_wallet_balance_paise ?? 0) / 100, 2) }}</strong></div>
                                    <div class="text-[10px] text-slate-400">{{ $tp->created_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="text-sm font-black font-mono text-emerald-700">₹{{ number_format($tp->amount_paise / 100, 2) }}</div>
                                    <div class="text-[10px] font-mono text-slate-500">To: {{ $tp->upi_vpa_used }}</div>
                                    @if($tp->required_rate_paise > 0)
                                        <div class="text-[10px] text-amber-700">Courier rate: ₹{{ number_format($tp->required_rate_paise / 100, 2) }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-mono font-bold text-slate-900 bg-slate-100 px-2 py-1 rounded inline-block select-all">{{ $tp->utr_number }}</div>
                                    @if($tp->proof_screenshot)
                                        <div class="mt-1.5">
                                            <a href="{{ asset('storage/' . $tp->proof_screenshot) }}" target="_blank" class="inline-flex items-center gap-1 text-indigo-600 font-bold hover:underline">
                                                <span>🖼️ View Screenshot ↗</span>
                                            </a>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    @if($tp->order)
                                        <a href="{{ route('admin.orders.show', $tp->order) }}" class="font-mono font-bold text-indigo-700 hover:underline">#{{ $tp->order->order_number }}</a>
                                    @else
                                        <span class="text-slate-400">General Top-Up</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase {{ $tp->status === 'verified' ? 'bg-emerald-100 text-emerald-800' : ($tp->status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                        {{ $tp->status }}
                                    </span>
                                    @if($tp->admin_note)
                                        <div class="text-[10px] text-slate-500 mt-1 max-w-[160px] truncate">{{ $tp->admin_note }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-right whitespace-nowrap">
                                    @if($tp->status === 'pending')
                                        <div class="inline-flex items-center gap-2">
                                            <form action="{{ route('admin.shipping_wallet.verify', $tp) }}" method="POST" onsubmit="return confirm('Verify UTR {{ $tp->utr_number }} and credit ₹{{ number_format($tp->amount_paise / 100, 2) }} to vendor shipping wallet?');">
                                                @csrf
                                                <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs cursor-pointer">
                                                    ✓ Verify &amp; Credit ₹{{ number_format($tp->amount_paise / 100, 2) }}
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.shipping_wallet.reject', $tp) }}" method="POST" onsubmit="return confirm('Reject this top-up proof?');">
                                                @csrf
                                                <button type="submit" class="px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs border border-rose-200 cursor-pointer">
                                                    Reject
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-[11px] text-slate-400">{{ $tp->verified_at?->timezone('Asia/Kolkata')->format('d M, h:i A') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                    No {{ $status === 'all' ? '' : $status }} shipping wallet requests found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($topups->hasPages())
                <div class="p-4 border-t border-slate-100">{{ $topups->links() }}</div>
            @endif
        </div>
    </div>
</x-layouts.admin>
