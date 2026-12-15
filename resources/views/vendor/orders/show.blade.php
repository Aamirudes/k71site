<x-layouts.vendor title="Manage Order {{ $order->order_number }}">
    @php
        $totalConsignmentWeight = (int) round(($weightKg ?? 0.5) * 1000);
        $productNetSubtotal = max(0, $order->subtotal - $order->discount_amount);
        $platformCommissionPaise = (int) round($productNetSubtotal * 0.05);
        $vendorNetPayoutPaise = $order->vendor_payout_amount ?: ($productNetSubtotal - $platformCommissionPaise);
        $walletPaise = (int) ($walletBalancePaise ?? ($order->vendor?->shipping_wallet_balance_paise ?? 0));
        $masterUpi = $platformUpiId ?? '9251246505@fam';
        $courierOptionsPayload = collect($ratesData['available_couriers'] ?? [])->take(4)->map(function ($c) {
            $rawRate = (float) ($c['rate'] ?? 42.00);
            if ($rawRate <= 0) { $rawRate = 42.00; }
            return [
                'id' => (string) ($c['courier_company_id'] ?? ''),
                'name' => (string) ($c['courier_name'] ?? 'Courier Partner'),
                'rate_paise' => (int) round($rawRate * 100),
                'etd' => (string) ($c['estimated_delivery_days'] ?? 3),
            ];
        })->values()->all();
        if (empty($courierOptionsPayload)) {
            $courierOptionsPayload = [[
                'id' => (string) ($defaultProviderQuote['courier_company_id'] ?? 101),
                'name' => (string) ($defaultProviderQuote['courier_name'] ?? 'Standard Courier'),
                'rate_paise' => (int) ($defaultProviderQuote['rate_paise'] ?? 4200),
                'etd' => (string) ($defaultProviderQuote['estimated_delivery_days'] ?? 3),
            ]];
        }
        $initCourierId = (string) ($defaultProviderQuote['courier_company_id'] ?? $courierOptionsPayload[0]['id']);
        $initRatePaise = (int) ($defaultProviderQuote['rate_paise'] ?? $courierOptionsPayload[0]['rate_paise']);
        $autoOpenWizard = (bool) session('needs_shipping_topup');
    @endphp

    <div class="max-w-6xl mx-auto space-y-6 pb-12">
        <!-- Flash Feedback -->
        @if(session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs sm:text-sm font-bold text-emerald-900 shadow-xs">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs sm:text-sm font-bold text-rose-900 shadow-xs">
                {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs font-semibold text-rose-900 shadow-xs">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Clean Page Header -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <a href="{{ route('vendor.orders.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-slate-500 hover:text-slate-900 mb-1.5">
                    ← Back to Orders
                </a>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Order {{ $order->order_number }}</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase border
                        {{ $order->status === 'cancelled' ? 'bg-rose-50 text-rose-700 border-rose-200' : '' }}
                        {{ $order->status === 'pending' ? 'bg-amber-50 text-amber-700 border-amber-200' : '' }}
                        {{ $order->status === 'processing' ? 'bg-sky-50 text-sky-700 border-sky-200' : '' }}
                        {{ $order->status === 'ready_for_pickup' ? 'bg-amber-50 text-amber-800 border-amber-200' : '' }}
                        {{ $order->status === 'shipped' ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : '' }}
                        {{ $order->status === 'delivered' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : '' }}">
                        {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Placed {{ $order->created_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A') ?? '—' }} IST · {{ ucfirst($order->payment_method) }} ({{ ucfirst($order->payment_status) }})
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('vendor.orders.shipping_label', $order) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-slate-950 px-3.5 py-2 text-xs font-bold text-white hover:bg-black transition">
                    🏷️ Shipping Label
                </a>
                <a href="{{ route('orders.invoice', $order) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-white px-3.5 py-2 text-xs font-bold text-slate-700 border border-slate-200 hover:bg-slate-50 transition">
                    🧾 Invoice
                </a>
            </div>
        </div>

        @if($order->status === 'cancelled')
            <div class="p-5 bg-rose-50 border border-rose-200 rounded-2xl flex items-start gap-3">
                <span class="w-8 h-8 rounded-full bg-rose-100 text-rose-700 flex items-center justify-center font-bold shrink-0">✕</span>
                <div class="text-xs sm:text-sm text-rose-900">
                    <p class="font-bold">Order Cancelled ({{ ucfirst($order->cancelled_by ?? 'vendor') }})</p>
                    @if($order->cancel_reason)
                        <p class="mt-1">Reason: <strong>{{ $order->cancel_reason }}</strong></p>
                    @endif
                </div>
            </div>
        @endif

        @if($order->status !== 'cancelled' && $order->payment_method === 'phonepe' && $order->payment_status === 'paid')
            @if($order->settlement_status === 'cleared' && $order->vendor_payout_status !== 'paid')
                <div class="p-5 rounded-3xl bg-gradient-to-r from-emerald-900 to-teal-800 text-white shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-300 text-emerald-950">Settlement Cleared</span>
                        <h2 class="text-lg font-bold mt-1">₹{{ number_format($vendorNetPayoutPaise / 100, 2) }} Ready for Instant UPI Transfer</h2>
                        <p class="text-xs text-emerald-100">Destination UPI: <strong class="font-mono">{{ $order->vendor?->settings?->upi_id ?? 'Not configured' }}</strong></p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <form action="{{ route('vendor.orders.accept', $order) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-400 hover:bg-emerald-300 text-emerald-950 font-black text-xs cursor-pointer">
                                Accept &amp; Receive ₹{{ number_format($vendorNetPayoutPaise / 100, 2) }}
                            </button>
                        </form>
                        <form action="{{ route('vendor.orders.reject', $order) }}" method="POST" onsubmit="return confirm('Reject this order and refund the buyer?')">
                            @csrf
                            <button type="submit" class="px-3.5 py-2.5 rounded-xl bg-rose-500/30 hover:bg-rose-500/50 text-white font-bold text-xs cursor-pointer">Reject</button>
                        </form>
                    </div>
                </div>
            @elseif($order->vendor_payout_status === 'paid')
                <div class="p-4 rounded-2xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-950 flex flex-wrap items-center justify-between gap-2">
                    <span><strong>✓ Payout Settled:</strong> ₹{{ number_format($vendorNetPayoutPaise / 100, 2) }} transferred to <span class="font-mono font-bold">{{ $order->vendor?->settings?->upi_id ?? 'your UPI' }}</span> (UTR: {{ $order->vendor_payout_utr }})</span>
                </div>
            @endif
        @endif

        <!-- Main Clean Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- LEFT 2 COLUMNS -->
            <div class="lg:col-span-2 space-y-6">

                <!-- 1. Doorstep Courier Pickup & Shipping Wallet (Physical Orders) -->
                @if(!$order->isFoodOrder() && $order->vendor && $order->vendor->isMarketplacePhysical())
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden"
                     x-data="{
                        couriers: @js($courierOptionsPayload),
                        selectedCourier: @js($initCourierId),
                        walletBalancePaise: {{ $walletPaise }},
                        platformUpi: @js($masterUpi),
                        showWalletWizard: {{ $autoOpenWizard ? 'true' : 'false' }},
                        wizardStep: 1,
                        topupAmountRupees: {{ max(1, (int) ceil(max(100, $initRatePaise - $walletPaise) / 100)) }},
                        utrCopied: false,
                        utrNumber: '',
                        proofPreviewUrl: '',
                        get currentCourier() {
                            return this.couriers.find(c => String(c.id) === String(this.selectedCourier)) || this.couriers[0] || { id: '', name: 'Standard Courier', rate_paise: 4200, etd: '3' };
                        },
                        get selectedRatePaise() {
                            return Number(this.currentCourier?.rate_paise || 4200);
                        },
                        get shortfallPaise() {
                            return Math.max(0, this.selectedRatePaise - this.walletBalancePaise);
                        },
                        get hasEnoughBalance() {
                            return this.walletBalancePaise >= this.selectedRatePaise;
                        },
                        get formattedAmount() {
                            const num = parseFloat(this.topupAmountRupees);
                            return (!isNaN(num) && num > 0 ? num : 1).toFixed(2);
                        },
                        get upiParams() {
                            const pa = encodeURIComponent(this.platformUpi);
                            const pn = encodeURIComponent('K71 Shipping Wallet');
                            const am = encodeURIComponent(this.formattedAmount);
                            const tn = encodeURIComponent('Pickup Order {{ $order->order_number }}');
                            const tr = encodeURIComponent('WALLET{{ $order->vendor_id }}ORD{{ $order->id }}');
                            return `pa=${pa}&pn=${pn}&am=${am}&cu=INR&tn=${tn}&tr=${tr}`;
                        },
                        get qrUrl() {
                            return 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=8&data=' + encodeURIComponent('upi://pay?' + this.upiParams);
                        },
                        openTopupWizard() {
                            const needed = Math.max(1, Math.ceil((this.shortfallPaise > 0 ? this.shortfallPaise : this.selectedRatePaise) / 100));
                            this.topupAmountRupees = needed;
                            this.wizardStep = 1;
                            this.showWalletWizard = true;
                        },
                        previewProof(ev) {
                            const file = ev?.target?.files?.[0];
                            if (file) { this.proofPreviewUrl = URL.createObjectURL(file); }
                        }
                     }">
                    <!-- Header + Wallet Balance Pill -->
                    <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-gradient-to-r from-slate-50 via-white to-indigo-50/40">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-indigo-600 text-white flex items-center justify-center text-lg shadow-xs">🚚</div>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Courier Dispatch &amp; Confirm Pickup</h2>
                                <p class="text-xs text-slate-500">Provider rate is auto-deducted from your Shipping Wallet when confirming pickup.</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <div class="px-3.5 py-2 rounded-2xl border text-right"
                                 :class="hasEnoughBalance ? 'bg-emerald-50 border-emerald-200' : 'bg-amber-50 border-amber-200'">
                                <span class="text-[10px] font-bold uppercase tracking-wider block"
                                      :class="hasEnoughBalance ? 'text-emerald-700' : 'text-amber-700'">Shipping Wallet</span>
                                <span class="text-sm font-black font-mono"
                                      :class="hasEnoughBalance ? 'text-emerald-900' : 'text-amber-900'">₹{{ number_format($walletPaise / 100, 2) }}</span>
                            </div>
                            <button type="button" @click="openTopupWizard()"
                                    class="px-3 py-2.5 rounded-2xl bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-500 hover:to-violet-500 text-white text-xs font-bold shadow-xs cursor-pointer">
                                + Add Balance
                            </button>
                        </div>
                    </div>

                    <div class="p-5 sm:p-6 space-y-5">
                        @if($order->shipment)
                            <!-- Booked Shipment Summary -->
                            <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200 space-y-3">
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                                    <div>
                                        <span class="text-slate-500 block">Courier</span>
                                        <strong class="text-slate-900">{{ $order->shipment->courier_name }}</strong>
                                    </div>
                                    <div>
                                        <span class="text-slate-500 block">AWB Tracking #</span>
                                        <strong class="font-mono text-emerald-800 select-all">{{ $order->shipment->awb_code }}</strong>
                                    </div>
                                    <div>
                                        <span class="text-slate-500 block">Status</span>
                                        <strong class="uppercase text-emerald-700">{{ str_replace('_', ' ', $order->shipment->status) }}</strong>
                                    </div>
                                    <div>
                                        <span class="text-slate-500 block">Weight</span>
                                        <strong class="text-slate-900">{{ $order->shipment->package_weight_kg }} kg</strong>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-2 pt-2 border-t border-emerald-200/70">
                                    <a href="{{ $order->shipment->label_url ?: route('vendor.orders.shipping_label', $order) }}" target="_blank"
                                       class="px-3.5 py-1.5 rounded-xl bg-slate-950 text-white text-xs font-bold">🏷️ Print Label</a>
                                    @if($order->shipment->tracking_url)
                                        <a href="{{ $order->shipment->tracking_url }}" target="_blank"
                                           class="px-3.5 py-1.5 rounded-xl bg-white border border-slate-300 text-slate-800 text-xs font-bold">📍 Track Shipment ↗</a>
                                    @endif
                                </div>
                            </div>

                            <details class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs">
                                <summary class="cursor-pointer font-semibold text-slate-600 select-none">Testing Simulator (Scan Events)</summary>
                                <div class="flex flex-wrap gap-2 mt-2.5">
                                    @foreach(['in_transit' => 'In-Transit', 'out_for_delivery' => 'Out for Delivery', 'delivered' => 'Mark Delivered'] as $tKey => $tLabel)
                                        <form action="{{ route('vendor.orders.simulate_shipping', $order) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="target_status" value="{{ $tKey }}">
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">{{ $tLabel }}</button>
                                        </form>
                                    @endforeach
                                </div>
                            </details>
                        @elseif($order->payment_method === 'phonepe' && $order->settlement_status === 'pending')
                            <div class="p-4 rounded-2xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-900">
                                Courier pickup unlocks automatically once payment settlement clears (~11:00 AM next banking day).
                            </div>
                        @elseif($order->payment_method === 'phonepe' && $order->settlement_status === 'cleared' && $order->vendor_payout_status !== 'paid')
                            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900">
                                Tap <strong>Accept &amp; Receive Payout</strong> above first to unlock doorstep courier pickup.
                            </div>
                        @else
                            <!-- Courier Options Selector -->
                            <div class="space-y-2.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold uppercase tracking-wider text-slate-700">Select Shipping Provider</span>
                                    <span class="text-slate-500">Listed provider tariff</span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <template x-for="c in couriers" :key="c.id">
                                        <button type="button" @click="selectedCourier = c.id"
                                                :class="String(selectedCourier) === String(c.id) ? 'border-indigo-600 bg-indigo-50/60 ring-2 ring-indigo-500/20' : 'border-slate-200 bg-white hover:border-slate-300'"
                                                class="p-3.5 rounded-2xl border text-left transition flex items-center justify-between gap-2 cursor-pointer">
                                            <div>
                                                <div class="text-xs font-bold text-slate-900" x-text="c.name"></div>
                                                <div class="text-[11px] text-slate-500 mt-0.5" x-text="'Est. ' + c.etd + ' Days · Pickup Ready'"></div>
                                            </div>
                                            <div class="text-right shrink-0">
                                                <div class="text-sm font-black font-mono text-slate-900" x-text="'₹' + (c.rate_paise / 100).toFixed(2)"></div>
                                                <div class="text-[10px] text-slate-500">Provider Rate</div>
                                            </div>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <!-- Package Dimensions & Confirm Pickup Action -->
                            <form id="confirmPickupForm" action="{{ route('vendor.orders.ship_automated', $order) }}" method="POST" class="space-y-4">
                                @csrf
                                <input type="hidden" name="courier_company_id" :value="selectedCourier">

                                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                                    <div>
                                        <label class="text-[10px] font-bold uppercase text-slate-500 block mb-1">Weight (kg)</label>
                                        <input type="number" step="0.01" min="0.1" name="package_weight" value="{{ $weightKg ?? 0.45 }}" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono font-bold text-xs">
                                    </div>
                                    <div>
                                        <label class="text-[10px] font-bold uppercase text-slate-500 block mb-1">Length (cm)</label>
                                        <input type="number" min="1" max="200" name="package_length" value="22" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono font-bold text-xs">
                                    </div>
                                    <div>
                                        <label class="text-[10px] font-bold uppercase text-slate-500 block mb-1">Breadth (cm)</label>
                                        <input type="number" min="1" max="200" name="package_breadth" value="18" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono font-bold text-xs">
                                    </div>
                                    <div>
                                        <label class="text-[10px] font-bold uppercase text-slate-500 block mb-1">Height (cm)</label>
                                        <input type="number" min="1" max="200" name="package_height" value="8" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono font-bold text-xs">
                                    </div>
                                </div>

                                <!-- Balance Check Callout + Confirm Pickup CTA -->
                                <div class="p-4 rounded-2xl border flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                                     :class="hasEnoughBalance ? 'bg-emerald-50/70 border-emerald-200' : 'bg-gradient-to-r from-amber-50 via-rose-50/60 to-indigo-50/60 border-amber-200'">
                                    <div class="text-xs">
                                        <template x-if="hasEnoughBalance">
                                            <div>
                                                <p class="font-bold text-emerald-950">Ready to Confirm Pickup</p>
                                                <p class="text-emerald-800 mt-0.5">
                                                    Exact provider tariff of <strong class="font-mono" x-text="'₹' + (selectedRatePaise / 100).toFixed(2)"></strong> will be deducted automatically from your Shipping Wallet.
                                                </p>
                                            </div>
                                        </template>
                                        <template x-if="!hasEnoughBalance">
                                            <div>
                                                <p class="font-bold text-amber-950">Add Balance Before Confirming Pickup</p>
                                                <p class="text-amber-800 mt-0.5">
                                                    Courier cost: <strong class="font-mono" x-text="'₹' + (selectedRatePaise / 100).toFixed(2)"></strong> · Shortfall: <strong class="font-mono text-rose-700" x-text="'₹' + (shortfallPaise / 100).toFixed(2)"></strong>. Pay in 3 simple UPI steps.
                                                </p>
                                            </div>
                                        </template>
                                    </div>

                                    <div class="shrink-0">
                                        <button type="submit" x-show="hasEnoughBalance"
                                                onclick="return confirm('Confirm Pickup and deduct shipping provider rate from your Shipping Wallet?')"
                                                class="w-full sm:w-auto px-5 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs sm:text-sm shadow-md transition cursor-pointer">
                                            📦 Confirm Pickup (Deduct <span x-text="'₹' + (selectedRatePaise / 100).toFixed(2)"></span>)
                                        </button>

                                        <button type="button" x-show="!hasEnoughBalance" @click="openTopupWizard()"
                                                class="w-full sm:w-auto px-5 py-3 rounded-xl bg-gradient-to-r from-indigo-600 via-purple-600 to-fuchsia-600 hover:from-indigo-500 hover:to-fuchsia-500 text-white font-black text-xs sm:text-sm shadow-lg transition cursor-pointer">
                                            🔒 Confirm Pickup · Add ₹<span x-text="(shortfallPaise / 100).toFixed(2)"></span>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        @endif

                        <!-- Recent Shipping Wallet Top-Up Proofs Status -->
                        @if(isset($pendingTopups) && $pendingTopups->isNotEmpty())
                            <div class="pt-3 border-t border-slate-100 space-y-2">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Your Shipping Wallet Top-Up Proofs</p>
                                <div class="space-y-1.5">
                                    @foreach($pendingTopups as $tp)
                                        <div class="flex items-center justify-between px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/70 text-xs">
                                            <div>
                                                <span class="font-mono font-bold text-slate-900">₹{{ number_format($tp->amount_paise / 100, 2) }}</span>
                                                <span class="text-slate-500 ml-2 font-mono">UTR: {{ $tp->utr_number }}</span>
                                            </div>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase {{ $tp->status === 'verified' ? 'bg-emerald-100 text-emerald-800' : ($tp->status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800 animate-pulse') }}">
                                                {{ $tp->status === 'pending' ? '⏳ Awaiting Admin Verify' : ucfirst($tp->status) }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- COLORFUL MAX-MORPHISM 3-STEP SHIPPING WALLET SETUP WIZARD MODAL -->
                    <div x-show="showWalletWizard" x-cloak @keydown.escape.window="showWalletWizard = false"
                         class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-950/75 backdrop-blur-md">
                        <div @click.away="showWalletWizard = false"
                             class="w-full sm:max-w-lg rounded-t-[28px] sm:rounded-[28px] overflow-hidden shadow-2xl border border-white/25 bg-white text-slate-900 max-h-[92vh] overflow-y-auto">
                            
                            <!-- Colorful Max-Morphism Top Header -->
                            <div class="relative p-6 text-white overflow-hidden"
                                 style="background: linear-gradient(135deg, #312e81 0%, #6d28d9 52%, #0d9488 100%);">
                                <div class="absolute -top-10 -right-10 w-36 h-36 rounded-full bg-cyan-300/25 blur-2xl pointer-events-none"></div>
                                <div class="relative z-10 flex items-start justify-between gap-3">
                                    <div>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-white/15 border border-white/25 text-[10px] font-black uppercase tracking-wider">
                                            🚚 Shipping Wallet Setup Wizard
                                        </span>
                                        <h3 class="text-xl font-black mt-2">Add Balance to Confirm Pickup</h3>
                                        <p class="text-xs text-indigo-100 mt-0.5">Simple 3-step verified UPI recharge — no complex forms</p>
                                    </div>
                                    <button type="button" @click="showWalletWizard = false" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center text-white font-bold cursor-pointer">✕</button>
                                </div>

                                <!-- 3 Step Progress Pills -->
                                <div class="relative z-10 grid grid-cols-3 gap-2 mt-4">
                                    <div :class="wizardStep === 1 ? 'bg-white text-indigo-950' : (wizardStep > 1 ? 'bg-emerald-400 text-emerald-950' : 'bg-white/15 text-white/80')"
                                         class="py-1.5 px-2 rounded-xl text-[11px] font-black text-center transition">1. Shipping Rate</div>
                                    <div :class="wizardStep === 2 ? 'bg-white text-indigo-950' : (wizardStep > 2 ? 'bg-emerald-400 text-emerald-950' : 'bg-white/15 text-white/80')"
                                         class="py-1.5 px-2 rounded-xl text-[11px] font-black text-center transition">2. Pay UPI</div>
                                    <div :class="wizardStep === 3 ? 'bg-white text-indigo-950' : 'bg-white/15 text-white/80'"
                                         class="py-1.5 px-2 rounded-xl text-[11px] font-black text-center transition">3. Submit Proof</div>
                                </div>
                            </div>

                            <!-- STEP 1: Shipping Cost Breakdown & Amount Selection -->
                            <div x-show="wizardStep === 1" class="p-6 space-y-5">
                                <div class="rounded-2xl p-4 bg-gradient-to-br from-slate-50 to-indigo-50/50 border border-indigo-100 space-y-2.5 text-xs">
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-600">Selected Courier (<span class="font-bold text-slate-900" x-text="currentCourier.name"></span>)</span>
                                        <strong class="font-mono text-sm text-slate-900" x-text="'₹' + (selectedRatePaise / 100).toFixed(2)"></strong>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-600">Your Current Wallet Balance</span>
                                        <strong class="font-mono text-slate-900" x-text="'₹' + (walletBalancePaise / 100).toFixed(2)"></strong>
                                    </div>
                                    <div class="flex items-center justify-between pt-2 border-t border-indigo-100">
                                        <span class="font-bold text-indigo-950">Minimum Needed to Confirm Pickup</span>
                                        <strong class="font-mono text-base text-rose-600" x-text="'₹' + (shortfallPaise / 100).toFixed(2)"></strong>
                                    </div>
                                </div>

                                <div class="space-y-2.5">
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Choose Top-Up Amount (₹)</label>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" @click="topupAmountRupees = Math.max(1, Math.ceil((shortfallPaise > 0 ? shortfallPaise : selectedRatePaise) / 100))"
                                                class="px-3 py-1.5 rounded-xl border border-indigo-200 bg-indigo-50 text-indigo-800 text-xs font-bold hover:bg-indigo-100 cursor-pointer">
                                            Exact ₹<span x-text="Math.max(1, Math.ceil((shortfallPaise > 0 ? shortfallPaise : selectedRatePaise) / 100))"></span>
                                        </button>
                                        <template x-for="amt in [100, 250, 500, 1000]" :key="amt">
                                            <button type="button" @click="topupAmountRupees = amt"
                                                    :class="Number(topupAmountRupees) === amt ? 'bg-slate-950 text-white border-slate-950' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
                                                    class="px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer">
                                                +₹<span x-text="amt"></span>
                                            </button>
                                        </template>
                                    </div>
                                    <div class="relative">
                                        <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-slate-400">₹</span>
                                        <input type="number" step="1" min="1" x-model="topupAmountRupees"
                                               class="w-full pl-8 pr-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 text-base font-black font-mono text-slate-900">
                                    </div>
                                </div>

                                <button type="button" @click="wizardStep = 2"
                                        class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-indigo-600 via-purple-600 to-cyan-600 hover:from-indigo-500 hover:to-cyan-500 text-white font-black text-sm shadow-lg transition cursor-pointer">
                                    Step 2: Pay ₹<span x-text="formattedAmount"></span> via UPI →
                                </button>
                            </div>

                            <!-- STEP 2: 1-Click UPI Payment to Master Admin -->
                            <div x-show="wizardStep === 2" x-cloak class="p-6 space-y-4">
                                <div class="text-center space-y-2">
                                    <p class="text-xs font-bold uppercase tracking-wider text-indigo-700">Scan QR or Tap 1-Click UPI App</p>
                                    <div class="inline-block p-3 rounded-2xl bg-white border-2 border-indigo-100 shadow-sm">
                                        <img :src="qrUrl" alt="K71 Admin UPI QR" class="w-40 h-40 object-contain rounded-xl">
                                    </div>
                                    <div class="text-lg font-black font-mono text-slate-900">₹<span x-text="formattedAmount"></span></div>
                                </div>

                                <!-- Copyable Master Admin UPI ID -->
                                <div class="flex items-center justify-between px-4 py-2.5 rounded-2xl bg-slate-50 border border-slate-200">
                                    <div>
                                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Pay to K71 Official UPI ID</span>
                                        <span class="text-sm font-mono font-black text-slate-900 select-all" x-text="platformUpi"></span>
                                    </div>
                                    <button type="button" @click="navigator.clipboard.writeText(platformUpi); utrCopied = true; setTimeout(() => utrCopied = false, 2000)"
                                            class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer">
                                        <span x-text="utrCopied ? '✓ Copied!' : 'Copy UPI'"></span>
                                    </button>
                                </div>

                                <!-- 1-Click Deep Links -->
                                <div class="grid grid-cols-2 gap-2.5">
                                    <a :href="'tez://upi/pay?' + upiParams" class="p-3 rounded-2xl border border-slate-200 hover:border-indigo-400 bg-white flex items-center justify-center gap-2 text-xs font-bold text-slate-900 transition shadow-2xs">
                                        <span>Google Pay</span> ↗
                                    </a>
                                    <a :href="'phonepe://pay?' + upiParams" class="p-3 rounded-2xl border border-slate-200 hover:border-purple-400 bg-white flex items-center justify-center gap-2 text-xs font-bold text-slate-900 transition shadow-2xs">
                                        <span>PhonePe</span> ↗
                                    </a>
                                    <a :href="'paytmmp://pay?' + upiParams" class="p-3 rounded-2xl border border-slate-200 hover:border-sky-400 bg-white flex items-center justify-center gap-2 text-xs font-bold text-slate-900 transition shadow-2xs">
                                        <span>Paytm</span> ↗
                                    </a>
                                    <a :href="'upi://pay?' + upiParams" class="p-3 rounded-2xl border border-slate-200 hover:border-emerald-400 bg-white flex items-center justify-center gap-2 text-xs font-bold text-slate-900 transition shadow-2xs">
                                        <span>Any UPI App</span> ↗
                                    </a>
                                </div>

                                <div class="flex items-center justify-between gap-2 pt-2">
                                    <button type="button" @click="wizardStep = 1" class="px-4 py-3 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 cursor-pointer">← Back</button>
                                    <button type="button" @click="wizardStep = 3" class="flex-1 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs sm:text-sm shadow-md cursor-pointer">
                                        I Have Paid · Submit Proof →
                                    </button>
                                </div>
                            </div>

                            <!-- STEP 3: Submit Payment Proof Form -->
                            <form x-show="wizardStep === 3" x-cloak action="{{ route('vendor.shipping_wallet.topup') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                                @csrf
                                <input type="hidden" name="order_id" value="{{ $order->id }}">
                                <input type="hidden" name="required_rate_paise" :value="selectedRatePaise">
                                <input type="hidden" name="amount_rupees" :value="formattedAmount">

                                <div class="p-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 flex items-center justify-between">
                                    <span>Top-up Paid to <strong class="font-mono" x-text="platformUpi"></strong></span>
                                    <strong class="font-mono text-sm">₹<span x-text="formattedAmount"></span></strong>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                        12-Digit UTR / Transaction Reference ID <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" name="utr_number" required minlength="6" maxlength="60" x-model="utrNumber"
                                           placeholder="e.g. 435128940123"
                                           class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 font-mono font-bold text-sm text-slate-900">
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                        Payment Screenshot Proof <span class="text-slate-400 font-normal">(Optional)</span>
                                    </label>
                                    <input type="file" name="proof_screenshot" accept="image/*" @change="previewProof($event)"
                                           class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 cursor-pointer">
                                    <div x-show="proofPreviewUrl" class="mt-2">
                                        <img :src="proofPreviewUrl" class="h-24 rounded-xl border border-slate-200 object-cover">
                                    </div>
                                </div>

                                <div class="flex items-center justify-between gap-2 pt-2">
                                    <button type="button" @click="wizardStep = 2" class="px-4 py-3 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 cursor-pointer">← Back</button>
                                    <button type="submit" class="flex-1 py-3.5 rounded-2xl bg-gradient-to-r from-indigo-600 to-emerald-600 hover:from-indigo-500 hover:to-emerald-500 text-white font-black text-xs sm:text-sm shadow-lg cursor-pointer">
                                        ✓ Submit Proof for Admin Verification
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                @endif

                <!-- 2. Order Items Card -->
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Order Items ({{ $order->items->count() }})</h3>
                        <span class="text-xs font-mono text-slate-500">Weight ~{{ $weightKg ?? 0.5 }} kg</span>
                    </div>
                    <ul class="divide-y divide-slate-100 p-5">
                        @foreach($order->items as $item)
                            <li class="py-3.5 first:pt-0 last:pb-0 flex gap-4">
                                <div class="w-16 h-20 bg-slate-100 rounded-xl overflow-hidden shrink-0 border border-slate-200/60">
                                    @if($item->product)
                                        <img src="{{ $item->product->primary_image_url }}" class="w-full h-full object-cover" onerror="this.onerror=null; this.src='{{ asset('images/product-placeholder.svg') }}';">
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-start justify-between gap-2">
                                        <h4 class="font-bold text-sm text-slate-900">{{ $item->product->title ?? $item->snapshot['title'] ?? 'Product' }}</h4>
                                        <span class="font-bold text-sm text-slate-900 shrink-0">₹{{ number_format($item->total_price / 100, 2) }}</span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Option: {{ $item->variant->name ?? $item->variant->sku ?? $item->snapshot['variant_sku'] ?? 'Standard' }} · Qty {{ $item->quantity }} × ₹{{ number_format($item->unit_price / 100, 2) }}
                                    </p>
                                    @if(!empty($item->selected_modifiers_json))
                                        <div class="flex flex-wrap gap-1 mt-1.5">
                                            @foreach($item->selected_modifiers_json as $mod)
                                                <span class="text-[11px] text-amber-800 bg-amber-50 px-2 py-0.5 rounded border border-amber-200 font-semibold">+ {{ $mod['name'] }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                    @if(!empty($item->special_instructions))
                                        <p class="mt-1.5 text-[11px] text-rose-700 font-semibold">Note: {{ $item->special_instructions }}</p>
                                    @endif
                                    @php
                                        $customData = $item->customization_data ?? $item->meta_json['gift_customization'] ?? $item->snapshot['gift_customization'] ?? null;
                                    @endphp
                                    @if(!empty($customData) && is_array($customData))
                                        <div class="mt-2 p-3 bg-purple-50/80 border border-purple-200 rounded-xl text-xs space-y-1.5">
                                            <span class="font-bold text-purple-900 text-[10px] uppercase tracking-wider block">🎁 Production Personalization Specs</span>
                                            @if(!empty($customData['custom_text']))
                                                <p class="font-semibold text-purple-950">"{{ $customData['custom_text'] }}"</p>
                                            @endif
                                            <div class="flex flex-wrap gap-1.5 text-[11px]">
                                                @if(!empty($customData['font'])) <span class="px-2 py-0.5 rounded bg-white border border-purple-200">Font: {{ $customData['font'] }}</span> @endif
                                                @if(!empty($customData['color'])) <span class="px-2 py-0.5 rounded bg-white border border-purple-200">Color: {{ $customData['color'] }}</span> @endif
                                                @if(!empty($customData['gift_wrap'])) <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 font-bold">🎀 Luxury Gift Wrap Required</span> @endif
                                            </div>
                                            @if(!empty($customData['photo_url']))
                                                <a href="{{ $customData['photo_url'] }}" target="_blank" download class="inline-flex items-center gap-1.5 text-xs font-bold text-purple-700 hover:underline">⬇️ Download Customer Photo</a>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>

                @if($order->isFoodOrder())
                <!-- 3. Food Kitchen Dispatch Card (Preserved Cleanly) -->
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="text-xl">🍳</span>
                            <h3 class="text-base font-bold text-slate-900">Food Order Stage</h3>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $order->isFoodTakeaway() ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800' }}">
                                {{ $order->isFoodTakeaway() ? 'Takeaway' : 'Delivery' }}
                            </span>
                        </div>
                        @if(!empty($order->pickup_code))
                            <span class="font-mono font-black text-xs px-2.5 py-1 rounded-lg bg-slate-900 text-white">OTP: {{ $order->pickup_code }}</span>
                        @endif
                    </div>

                    @if($order->kitchen_notes)
                        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-950 font-semibold">
                            📝 Kitchen Note: {{ $order->kitchen_notes }}
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center gap-2.5">
                        @if($order->status === 'pending')
                            <form action="{{ route('vendor.orders.status', $order) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="status" value="processing">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs cursor-pointer">🍳 Start Cooking</button>
                            </form>
                        @endif
                        @if($order->status === 'processing' && $order->isFoodTakeaway())
                            <form action="{{ route('vendor.orders.status', $order) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="status" value="ready_for_pickup">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white font-bold text-xs cursor-pointer">🥡 Ready for Pickup</button>
                            </form>
                        @endif
                        @if(in_array($order->status, ['processing', 'shipped', 'ready_for_pickup']))
                            <form action="{{ route('vendor.orders.status', $order) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="status" value="delivered">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs cursor-pointer">✅ Mark Delivered</button>
                            </form>
                        @endif
                    </div>
                </div>
                @endif

                <!-- 4. Clean Order Status, UPI Proof & Manual Tracking Card -->
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden"
                     x-data="{ status: '{{ $order->status }}', paymentStatus: '{{ $order->payment_status }}' }">
                    <div class="px-5 py-4 border-b border-slate-100">
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Order Status &amp; Payment Verification</h3>
                    </div>
                    <form action="{{ route('vendor.orders.status', $order) }}" method="POST" class="p-5 sm:p-6 space-y-4">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="status" class="block text-xs font-bold text-slate-700 mb-1">Fulfillment Status</label>
                                <select id="status" name="status" x-model="status" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold">
                                    <option value="pending">Pending Verification</option>
                                    <option value="processing">Processing (Packing)</option>
                                    <option value="ready_for_pickup">Ready for Pickup</option>
                                    <option value="shipped">Shipped / In Transit</option>
                                    <option value="delivered">Delivered</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>

                            @if($order->payment_method === 'upi')
                                <div>
                                    <label for="payment_status" class="block text-xs font-bold text-slate-700 mb-1">Customer UPI Payment Verification</label>
                                    <select id="payment_status" name="payment_status" x-model="paymentStatus" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold">
                                        <option value="processing">Unverified / Processing</option>
                                        <option value="paid">Paid &amp; Verified</option>
                                        <option value="failed">Rejected / Invalid UTR</option>
                                    </select>
                                </div>
                            @endif
                        </div>

                        @if($order->payment_method === 'upi')
                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-500 font-semibold">Customer UTR:</span>
                                    <span class="font-mono font-bold bg-white px-2.5 py-1 rounded-lg border border-slate-200 select-all">{{ $order->paymentClaim?->utr_number ?? 'Not submitted yet' }}</span>
                                </div>
                                @if($order->paymentClaim?->screenshot)
                                    <a href="{{ asset('storage/' . $order->paymentClaim->screenshot) }}" target="_blank" class="inline-flex items-center gap-1.5 text-indigo-600 font-bold hover:underline">
                                        🖼️ View Customer Payment Screenshot ↗
                                    </a>
                                @endif
                            </div>
                        @endif

                        <div x-show="status === 'cancelled'" x-cloak>
                            <label for="cancel_reason" class="block text-xs font-bold text-rose-700 mb-1">Cancellation Reason</label>
                            <input type="text" name="cancel_reason" id="cancel_reason" value="{{ $order->cancel_reason }}" placeholder="Reason for cancellation" class="w-full rounded-xl border border-rose-200 px-3 py-2 text-xs">
                        </div>

                        @if(!$order->isFoodOrder())
                            <details class="rounded-2xl bg-slate-50 border border-slate-200/80 px-4 py-3 text-xs">
                                <summary class="cursor-pointer font-bold text-slate-700 select-none">Manual AWB / Courier Override (Optional)</summary>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                                    <input type="text" name="courier_name" value="{{ $order->courier_name }}" placeholder="Courier Name (e.g. Delhivery)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                                    <input type="text" name="tracking_number" value="{{ \Illuminate\Support\Str::startsWith($order->tracking_number, 'TXN_') ? '' : $order->tracking_number }}" placeholder="Tracking Number (AWB)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-mono">
                                    <input type="url" name="tracking_url" value="{{ $order->tracking_url }}" placeholder="Tracking URL" class="sm:col-span-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                                </div>
                            </details>
                        @endif

                        <div class="flex justify-end">
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-950 hover:bg-black text-white text-xs font-bold cursor-pointer">
                                Save Status Update
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- RIGHT COLUMN -->
            <div class="space-y-6">
                <!-- Payment & Payout Summary -->
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-5 space-y-3 text-xs">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100">Order Financials</h3>
                    <div class="flex justify-between text-slate-600">
                        <span>Product Subtotal</span>
                        <span class="font-bold text-slate-900">₹{{ number_format($order->subtotal / 100, 2) }}</span>
                    </div>
                    @if($order->discount_amount > 0)
                        <div class="flex justify-between text-emerald-700">
                            <span>Coupon Discount</span>
                            <span>-₹{{ number_format($order->discount_amount / 100, 2) }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-slate-600">
                        <span>Shipping Charged</span>
                        <span class="font-bold text-slate-900">{{ $order->shipping_amount > 0 ? '₹' . number_format($order->shipping_amount / 100, 2) : 'FREE' }}</span>
                    </div>
                    <div class="flex justify-between text-sm font-black text-slate-900 pt-2 border-t border-slate-100">
                        <span>Order Total</span>
                        <span>₹{{ number_format($order->total_amount / 100, 2) }}</span>
                    </div>
                    <div class="p-3 rounded-2xl bg-emerald-50 border border-emerald-200 flex justify-between items-center mt-1">
                        <span class="font-bold text-emerald-900">Your Net (95%)</span>
                        <span class="font-black font-mono text-sm text-emerald-800">₹{{ number_format($vendorNetPayoutPaise / 100, 2) }}</span>
                    </div>
                </div>

                <!-- Customer Details Card -->
                @php
                    $custAddr = is_array($order->address_snapshot) ? $order->address_snapshot : (json_decode($order->address_snapshot ?? '[]', true) ?: []);
                    $customerFullName = trim(($order->user?->first_name ?? '') . ' ' . ($order->user?->last_name ?? '')) ?: ($order->user?->name ?? ($custAddr['name'] ?? 'Guest Customer'));
                    $rawPhone = $custAddr['phone'] ?? $order->user?->phone ?? '';
                    $cleanPhone = preg_replace('/[^0-9]/', '', (string) $rawPhone);
                    if (strlen($cleanPhone) === 10) { $cleanPhone = '91' . $cleanPhone; }
                    $waMsg = rawurlencode("Namaste {$customerFullName}! This is {$order->vendor?->shop_name} regarding your Order #{$order->order_number}.");
                @endphp
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-5 space-y-3 text-xs">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100">Customer &amp; Delivery Address</h3>
                    <div>
                        <p class="font-bold text-sm text-slate-900">{{ $customerFullName }}</p>
                        @if($order->user?->email || !empty($custAddr['email']))
                            <p class="text-slate-500 mt-0.5">{{ $order->user?->email ?? $custAddr['email'] }}</p>
                        @endif
                    </div>
                    <address class="not-italic text-slate-600 leading-relaxed pt-1">
                        {{ $custAddr['line_1'] ?? ($custAddr['address_line_1'] ?? ($custAddr['address'] ?? '')) }}<br>
                        {{ $custAddr['city'] ?? '' }}{{ !empty($custAddr['city']) && !empty($custAddr['state']) ? ', ' : '' }}{{ $custAddr['state'] ?? '' }}{{ !empty($custAddr['pincode']) ? ' - ' . $custAddr['pincode'] : '' }}<br>
                        <strong class="text-slate-800">Phone:</strong> {{ $rawPhone ?: 'N/A' }}
                    </address>
                    @if(!empty($cleanPhone))
                        <a href="https://wa.me/{{ $cleanPhone }}?text={{ $waMsg }}" target="_blank"
                           class="inline-flex items-center justify-center gap-2 w-full py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold transition">
                            💬 Message Buyer on WhatsApp
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.vendor>
