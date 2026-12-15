<x-layouts.vendor title="My Plan &amp; Subscription">
    <div class="max-w-6xl mx-auto space-y-8 pb-14">

        @if(session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-gradient-to-r from-emerald-50 to-teal-50 p-4 text-xs sm:text-sm font-bold text-emerald-900 shadow-xs flex items-center gap-2.5">
                <span class="w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs shrink-0">✓</span>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs sm:text-sm font-bold text-rose-900 shadow-xs">
                {{ session('error') }}
            </div>
        @endif

        <!-- Vibrant Visual Gradient Overview Hero -->
        <div class="relative overflow-hidden rounded-3xl p-6 sm:p-8 text-white shadow-xl"
             style="background: linear-gradient(135deg, #0f172a 0%, #312e81 48%, #0d9488 100%);">
            <div class="absolute -top-24 -right-24 w-72 h-72 rounded-full bg-cyan-400/20 blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -left-16 w-64 h-64 rounded-full bg-fuchsia-500/20 blur-3xl pointer-events-none"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider {{ $vendor->isVerifiedMerchant() ? 'bg-emerald-400 text-emerald-950' : 'bg-amber-300 text-amber-950' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $vendor->isVerifiedMerchant() ? 'bg-emerald-900 animate-pulse' : 'bg-amber-900' }}"></span>
                            Verified Status: {{ ucfirst(str_replace('_', ' ', $vendor->verification_status ?: $vendor->status)) }}
                        </span>
                        <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-white/15 backdrop-blur-md text-white border border-white/20">
                            💬 Concierge WhatsApp Activation
                        </span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">
                        {{ $vendor->shop_name }} — Plan &amp; Store Entitlements
                    </h1>
                    <p class="text-xs sm:text-sm text-indigo-100/90 max-w-2xl leading-relaxed">
                        Visual overview of your active sector plans, live catalog capacity meters, zero-surprise commission tier, and instant admin upgrade requests.
                    </p>
                </div>

                @php
                    $totalSectors = count($sectorCards);
                    $activeSectorsCount = collect($sectorCards)->filter(fn ($c) => ($c['active_sub'] ?? null) !== null)->count();
                @endphp
                <div class="flex items-center gap-3 shrink-0">
                    <div class="px-5 py-4 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 text-center min-w-[115px]">
                        <div class="text-[10px] font-mono uppercase tracking-wider text-cyan-200">Active Plans</div>
                        <div class="text-2xl font-black text-white mt-0.5">{{ $activeSectorsCount }} <span class="text-sm font-semibold text-white/70">/ {{ $totalSectors }}</span></div>
                    </div>
                    <div class="px-5 py-4 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 text-center min-w-[115px]">
                        <div class="text-[10px] font-mono uppercase tracking-wider text-emerald-200">Requests</div>
                        <div class="text-2xl font-black text-white mt-0.5">{{ $renewalRequests->count() }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Colorful Visual Plan & Quota Cards -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            @foreach($sectorCards as $secKey => $card)
                @php
                    $activeSub = $card['active_sub'];
                    $latestSub = $card['latest_sub'];
                    $displaySub = $activeSub ?: $latestSub;
                    $statusVal = $displaySub->status ?? 'inactive';

                    $accentGrad = match ($statusVal) {
                        'active' => 'from-emerald-500 via-teal-500 to-cyan-500',
                        'pending_activation' => 'from-blue-500 via-indigo-500 to-violet-500',
                        'grace_period' => 'from-amber-500 via-orange-500 to-rose-500',
                        default => 'from-slate-600 via-zinc-700 to-slate-800',
                    };
                    $statusBadge = match ($statusVal) {
                        'active' => 'bg-emerald-100 text-emerald-900 border-emerald-200',
                        'pending_activation' => 'bg-blue-100 text-blue-900 border-blue-200',
                        'grace_period' => 'bg-amber-100 text-amber-900 border-amber-200',
                        'inactive' => 'bg-slate-100 text-slate-600 border-slate-200',
                        default => 'bg-rose-100 text-rose-900 border-rose-200',
                    };
                @endphp

                <div class="group rounded-3xl bg-white border border-slate-200/90 shadow-sm hover:shadow-xl transition-all duration-300 overflow-hidden flex flex-col">
                    <!-- Top Colorful Gradient Accent Ribbon -->
                    <div class="h-2.5 w-full bg-gradient-to-r {{ $accentGrad }}"></div>

                    <div class="p-6 space-y-5 flex-1">
                        <!-- Plan Title & Status Badge -->
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <span class="inline-flex items-center gap-1.5 text-[10px] font-black uppercase tracking-wider text-indigo-600 bg-indigo-50 px-2.5 py-0.5 rounded-full border border-indigo-100">
                                    <span>⚡</span>
                                    <span>{{ $card['sector_label'] }} Sector</span>
                                </span>
                                <h2 class="text-xl font-black text-slate-900 mt-2">
                                    {{ $displaySub ? ($displaySub->plan_name_snapshot . ' (v' . $displaySub->plan_version_number . ')') : 'Starter / Pending Assignment' }}
                                </h2>
                            </div>
                            <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase border {{ $statusBadge }}">
                                {{ str_replace('_', ' ', $statusVal) }}
                            </span>
                        </div>

                        <!-- Visual Start / Expiry / Countdown Pills -->
                        @if($displaySub)
                            <div class="grid grid-cols-3 gap-2.5 text-xs">
                                <div class="rounded-2xl bg-gradient-to-br from-slate-50 to-slate-100/70 p-3 border border-slate-200/70">
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Started</span>
                                    <strong class="text-slate-900 text-xs sm:text-sm block mt-0.5">{{ $displaySub->starts_at?->format('d M Y') ?? 'Pending' }}</strong>
                                </div>
                                <div class="rounded-2xl bg-gradient-to-br from-indigo-50/70 to-purple-50/50 p-3 border border-indigo-100">
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-indigo-500">Valid Until</span>
                                    <strong class="text-indigo-950 text-xs sm:text-sm block mt-0.5">{{ $displaySub->ends_at?->format('d M Y') ?? 'Pending' }}</strong>
                                </div>
                                <div class="rounded-2xl bg-gradient-to-br from-emerald-50/70 to-teal-50/60 p-3 border border-emerald-100">
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-emerald-600">Time Left</span>
                                    <strong class="text-emerald-950 text-xs sm:text-sm block mt-0.5">
                                        {{ $displaySub->days_remaining !== null ? $displaySub->days_remaining . ' days' : 'Unlimited' }}
                                    </strong>
                                </div>
                            </div>
                        @endif

                        <!-- Visual Commission Highlight Card -->
                        <div class="rounded-2xl p-4 text-white flex items-center justify-between shadow-sm"
                             style="background: linear-gradient(120deg, #1e1b4b 0%, #312e81 100%);">
                            <div>
                                <span class="text-[10px] font-mono uppercase tracking-wider text-indigo-200 block">Effective Platform Commission</span>
                                <div class="flex items-baseline gap-2 mt-0.5">
                                    <strong class="text-2xl font-black text-emerald-300">{{ $card['commission']['rate_percent'] }}%</strong>
                                    @if(($card['commission']['fixed_fee_paise'] ?? 0) > 0)
                                        <span class="text-xs text-indigo-100">+ ₹{{ number_format($card['commission']['fixed_fee_paise'] / 100, 2) }} / order</span>
                                    @endif
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-xl bg-white/15 text-[11px] font-bold text-white border border-white/15">
                                {{ $card['commission']['name'] }}
                            </span>
                        </div>

                        <!-- Interactive Progress Usage Meters & Feature Badges -->
                        <div class="space-y-3">
                            <p class="text-[11px] font-black uppercase tracking-wider text-slate-500">Plan Limits &amp; Capabilities</p>

                            <!-- Numeric Quotas with Colored Progress Bars -->
                            <div class="space-y-2.5">
                                @foreach($card['usage'] as $item)
                                    @if($item['type'] !== 'bool')
                                        @php
                                            $limit = $item['limit'];
                                            $used = (int) ($item['used'] ?? 0);
                                            $pct = ($limit && $limit > 0) ? min(100, round(($used / $limit) * 100)) : 25;
                                        @endphp
                                        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100 space-y-1.5">
                                            <div class="flex items-center justify-between text-xs">
                                                <span class="font-bold text-slate-800">{{ $item['label'] }}</span>
                                                <span class="font-mono font-black text-indigo-700">
                                                    {{ $used }} / {{ $limit === null ? '∞ Unlimited' : $limit }}
                                                </span>
                                            </div>
                                            <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                                                <div class="h-full rounded-full bg-gradient-to-r {{ $pct >= 90 ? 'from-amber-500 to-rose-500' : 'from-indigo-500 to-cyan-500' }}"
                                                     style="width: {{ $pct }}%;"></div>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>

                            <!-- Boolean Capabilities Grid -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                                @foreach($card['usage'] as $item)
                                    @if($item['type'] === 'bool')
                                        <div class="flex items-center justify-between px-3 py-2 rounded-xl border text-xs {{ $item['allowed'] ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900' : 'bg-slate-50 border-slate-200 text-slate-400' }}">
                                            <span class="font-semibold truncate pr-2">{{ $item['label'] }}</span>
                                            <span class="shrink-0 font-black text-[10px] uppercase px-2 py-0.5 rounded-full {{ $item['allowed'] ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600' }}">
                                                {{ $item['allowed'] ? '✓ Enabled' : 'Locked' }}
                                            </span>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Bottom Action Studio: Request Upgrade + Alerts -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Colorful Request Renewal / Upgrade Panel -->
            <div class="rounded-3xl bg-gradient-to-br from-white via-indigo-50/40 to-purple-50/40 border border-indigo-200/80 p-6 shadow-sm space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-indigo-600 to-purple-600 text-white flex items-center justify-center text-lg shadow-sm">
                        🚀
                    </div>
                    <div>
                        <h3 class="text-base font-black text-slate-900">Request Renewal or Plan Upgrade</h3>
                        <p class="text-xs text-slate-600">Send a quick upgrade request directly to the K71 administrator.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('vendor.subscription.request_renewal') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">Sector</label>
                        <select name="sector_key" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-bold text-slate-900">
                            @foreach($sectorCards as $secKey => $card)
                                <option value="{{ $secKey }}">{{ $card['sector_label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if($publicPlans->isNotEmpty())
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">Preferred Plan</label>
                            <select name="requested_plan_id" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-900">
                                <option value="">Discuss with admin on WhatsApp</option>
                                @foreach($publicPlans as $pp)
                                    <option value="{{ $pp->id }}">{{ $pp->name }} ({{ $pp->sector_key }} — {{ $pp->is_free ? 'Free' : '₹' . number_format($pp->price_amount / 100, 0) }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">Note for Admin</label>
                        <textarea name="message" rows="3" placeholder="Mention your WhatsApp contact, renewal duration, or upgrade needs..." class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs text-slate-900"></textarea>
                    </div>

                    <button type="submit" class="w-full py-3 rounded-2xl bg-gradient-to-r from-indigo-600 via-purple-600 to-fuchsia-600 hover:from-indigo-500 hover:to-fuchsia-500 text-white text-xs font-black tracking-wide shadow-md transition cursor-pointer">
                        Send Renewal / Activation Request to Admin →
                    </button>
                </form>

                @if($renewalRequests->isNotEmpty())
                    <div class="pt-4 border-t border-indigo-100 space-y-2">
                        <p class="text-[11px] font-black uppercase tracking-wider text-indigo-700">Your Recent Requests</p>
                        @foreach($renewalRequests as $rr)
                            <div class="rounded-2xl border border-indigo-100 bg-white p-3 space-y-1 text-xs shadow-2xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-900">{{ ucfirst($rr->sector_key) }} — {{ $rr->requestedPlan?->name ?? 'Renewal' }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase {{ $rr->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $rr->status }}</span>
                                </div>
                                @if($rr->admin_reply || $rr->rejection_reason)
                                    <p class="text-[11px] text-slate-700"><strong>Admin Reply:</strong> {{ $rr->admin_reply ?: $rr->rejection_reason }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Alerts & Timeline Inbox -->
            <div class="rounded-3xl bg-white border border-slate-200 p-6 shadow-sm space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-amber-500 to-rose-500 text-white flex items-center justify-center text-lg shadow-sm">
                        🔔
                    </div>
                    <div>
                        <h3 class="text-base font-black text-slate-900">Subscription Alerts &amp; Timeline</h3>
                        <p class="text-xs text-slate-500">Plan renewals, verification updates &amp; important notices</p>
                    </div>
                </div>

                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($notifications as $notif)
                        <div class="py-3.5 flex items-start gap-3">
                            <span class="w-2.5 h-2.5 rounded-full bg-indigo-500 mt-1.5 shrink-0"></span>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <strong class="text-slate-950 font-bold">{{ $notif->title }}</strong>
                                    <span class="text-[10px] font-mono text-slate-400 shrink-0">{{ $notif->created_at?->format('d M Y') }}</span>
                                </div>
                                <p class="text-slate-600 mt-1 leading-relaxed">{{ $notif->message }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="py-12 text-center space-y-2">
                            <div class="text-3xl">✨</div>
                            <p class="text-slate-500 font-semibold">All clear! No pending expiry warnings or alerts.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-layouts.vendor>
