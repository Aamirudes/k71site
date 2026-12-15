<x-layouts.admin title="Session Logs &amp; Chat Automation">
    <div class="space-y-6">

        {{-- Header --}}
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-zinc-200/80 shadow-xs flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="text-[10px] font-mono uppercase font-bold tracking-wider px-2 py-0.5 rounded bg-zinc-950 text-white">
                        Master Controls
                    </span>
                    <span class="text-xs text-zinc-400">• Presence Automation, Scheduled Messaging &amp; Session Audit</span>
                </div>
                <h2 class="text-xl sm:text-2xl font-bold text-zinc-950 tracking-tight">User Session Logs &amp; Messaging Automation</h2>
                <p class="text-xs sm:text-sm text-zinc-500 mt-0.5">
                    Toggle 24/7 hourly active/offline chat presence, daily 8–9 PM automated message delivery, and full user login/logout duration tracking.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.users.index') }}" class="px-3.5 py-2 rounded-lg border border-zinc-200 bg-white text-xs font-semibold text-zinc-700 hover:bg-zinc-50 transition">
                    All Users
                </a>
                <form action="{{ route('admin.session_activity.close_stale') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-lg bg-zinc-950 text-white text-xs font-semibold hover:bg-zinc-800 transition cursor-pointer">
                        Close Expired Sessions
                    </button>
                </form>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 rounded-xl p-4 text-xs sm:text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-900 rounded-xl p-4 text-xs sm:text-sm font-medium">
                {{ session('error') }}
            </div>
        @endif
        @if(session('info'))
            <div class="bg-amber-50 border border-amber-200 text-amber-900 rounded-xl p-4 text-xs sm:text-sm font-medium">
                {{ session('info') }}
            </div>
        @endif

        {{-- 3 Toggle Cards --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

            {{-- Toggle 1: 24/7 Hourly 5m Active / 55m Offline Presence --}}
            <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs flex flex-col justify-between space-y-4">
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-[10px] font-mono uppercase tracking-wider px-2 py-0.5 rounded {{ $presenceCycle['enabled'] ? ($presenceCycle['currently_online'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800') : 'bg-zinc-100 text-zinc-500' }} font-bold">
                            {{ $presenceCycle['enabled'] ? ($presenceCycle['currently_online'] ? '● ACTIVE WINDOW' : '○ OFFLINE WINDOW') : 'PAUSED' }}
                        </span>
                        <form action="{{ route('admin.session_activity.toggle_presence') }}" method="POST">
                            @csrf
                            <input type="hidden" name="enabled" value="{{ $presenceCycle['enabled'] ? '0' : '1' }}">
                            <button type="submit"
                                    class="px-3.5 py-1.5 rounded-full text-xs font-bold transition cursor-pointer {{ $presenceCycle['enabled'] ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'bg-zinc-200 text-zinc-700 hover:bg-zinc-300' }}">
                                {{ $presenceCycle['enabled'] ? 'ON · Turn Off' : 'OFF · Turn On' }}
                            </button>
                        </form>
                    </div>

                    <h3 class="text-sm font-bold text-zinc-950">24/7 Hourly Chat Active Cycle</h3>
                    <p class="text-xs text-zinc-500 leading-relaxed">
                        Shows <strong>{{ $masterUser?->username ?? 'masteradmin' }}</strong> active in others' Messages for <strong>5 min every hour</strong>, then <strong>Offline for 55 min</strong> continuously 24/7.
                    </p>

                    <div class="rounded-xl bg-zinc-50 border border-zinc-200/70 p-3 text-[11px] space-y-1">
                        <div class="flex justify-between gap-2">
                            <span class="text-zinc-500">Account:</span>
                            <span class="font-mono font-semibold text-zinc-900">{{ $masterUser ? "{$masterUser->username} (#{$masterUser->id})" : 'Not resolved' }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-zinc-500">Phase:</span>
                            <span class="font-semibold text-zinc-900">{{ $presenceCycle['phase_label'] }}</span>
                        </div>
                        @if($presenceCycle['enabled'] && $presenceCycle['next_transition_at'])
                            <div class="flex justify-between gap-2">
                                <span class="text-zinc-500">Next Switch:</span>
                                <span class="font-mono text-zinc-800">{{ $presenceCycle['next_transition_at'] }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <form action="{{ route('admin.session_activity.toggle_presence') }}" method="POST" class="pt-1">
                    @csrf
                    <input type="hidden" name="reset_anchor" value="1">
                    <button type="submit" class="w-full py-2 px-3 rounded-xl border border-zinc-200 text-xs font-semibold text-zinc-800 hover:bg-zinc-50 transition cursor-pointer">
                        Restart 5-Min Active Cycle Now
                    </button>
                </form>
            </div>

            {{-- Toggle 2: Daily 8-9 PM Message to Safiya --}}
            <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs flex flex-col justify-between space-y-4">
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-[10px] font-mono uppercase tracking-wider px-2 py-0.5 rounded {{ $autoMsgEnabled ? 'bg-emerald-100 text-emerald-800' : 'bg-zinc-100 text-zinc-500' }} font-bold">
                            {{ $autoMsgEnabled ? 'SCHEDULED · 8–9 PM IST' : 'PAUSED' }}
                        </span>
                        <form action="{{ route('admin.session_activity.toggle_auto_message') }}" method="POST">
                            @csrf
                            <input type="hidden" name="enabled" value="{{ $autoMsgEnabled ? '0' : '1' }}">
                            <button type="submit"
                                    class="px-3.5 py-1.5 rounded-full text-xs font-bold transition cursor-pointer {{ $autoMsgEnabled ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'bg-zinc-200 text-zinc-700 hover:bg-zinc-300' }}">
                                {{ $autoMsgEnabled ? 'ON · Turn Off' : 'OFF · Turn On' }}
                            </button>
                        </form>
                    </div>

                    <h3 class="text-sm font-bold text-zinc-950">Daily 8–9 PM Auto-Message to Safiya</h3>
                    <p class="text-xs text-zinc-500 leading-relaxed">
                        Automatically sends once per evening between <strong>8:00 PM – 9:00 PM IST</strong> from <strong>{{ $masterUser?->username ?? 'masteradmin' }}</strong> to <strong>{{ $safiyaUser?->username ?? 'safiya' }}</strong>.
                    </p>

                    <div class="rounded-xl bg-zinc-50 border border-zinc-200/70 p-3 text-[11px] space-y-1">
                        <div class="flex justify-between gap-2">
                            <span class="text-zinc-500">Sender:</span>
                            <span class="font-mono font-semibold text-zinc-900">{{ $masterUser ? ($masterUser->username ?: $masterUser->email) . " (#{$masterUser->id})" : 'Not found' }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-zinc-500">Recipient:</span>
                            <span class="font-mono font-semibold {{ $safiyaUser ? 'text-emerald-700' : 'text-rose-600' }}">{{ $safiyaUser ? ($safiyaUser->username ?: $safiyaUser->first_name) . " (#{$safiyaUser->id})" : 'User "safiya" not found yet' }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-zinc-500">Last Sent:</span>
                            <span class="font-mono text-zinc-800">{{ $autoMsgLastSentAt ?: 'Not sent yet' }}</span>
                        </div>
                    </div>
                </div>

                <form action="{{ route('admin.session_activity.send_now') }}" method="POST" class="pt-1 space-y-2">
                    @csrf
                    <button type="submit" class="w-full py-2 px-3 rounded-xl border border-zinc-200 text-xs font-semibold text-zinc-800 hover:bg-zinc-50 transition cursor-pointer">
                        Send Message Test Now
                    </button>
                </form>
                <a href="{{ route('admin.session_activity.export_chat', ['sender_id' => $masterUser?->id, 'recipient_id' => $safiyaUser?->id]) }}"
                   class="block w-full text-center py-2 px-3 rounded-xl bg-zinc-950 text-white text-xs font-semibold hover:bg-zinc-800 transition">
                    Download Full Chat (HTML · Old → New)
                </a>
            </div>

            {{-- Toggle 3: Login / Logout Session Duration Tracking --}}
            <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs flex flex-col justify-between space-y-4">
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-[10px] font-mono uppercase tracking-wider px-2 py-0.5 rounded {{ $loggingEnabled ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' }} font-bold">
                            {{ $loggingEnabled ? 'RECORDING LIVE' : 'LOGGING OFF' }}
                        </span>
                        <form action="{{ route('admin.session_activity.toggle_logging') }}" method="POST">
                            @csrf
                            <input type="hidden" name="enabled" value="{{ $loggingEnabled ? '0' : '1' }}">
                            <button type="submit"
                                    class="px-3.5 py-1.5 rounded-full text-xs font-bold transition cursor-pointer {{ $loggingEnabled ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'bg-zinc-200 text-zinc-700 hover:bg-zinc-300' }}">
                                {{ $loggingEnabled ? 'ON · Turn Off' : 'OFF · Turn On' }}
                            </button>
                        </form>
                    </div>

                    <h3 class="text-sm font-bold text-zinc-950">User Login / Logout Session Logger</h3>
                    <p class="text-xs text-zinc-500 leading-relaxed">
                        Logs every login timestamp, logout timestamp, total elapsed duration, IP address, and device across Customers, Vendors, Fleet &amp; Admin.
                    </p>

                    <div class="grid grid-cols-2 gap-2 pt-1">
                        <div class="rounded-xl bg-zinc-50 border border-zinc-200/70 p-2.5">
                            <p class="text-[10px] font-mono uppercase text-zinc-400">Active Sessions</p>
                            <p class="text-lg font-extrabold text-emerald-700">{{ $stats['active_now'] }}</p>
                        </div>
                        <div class="rounded-xl bg-zinc-50 border border-zinc-200/70 p-2.5">
                            <p class="text-[10px] font-mono uppercase text-zinc-400">Today Logins</p>
                            <p class="text-lg font-extrabold text-zinc-900">{{ $stats['today_logins'] }}</p>
                        </div>
                        <div class="rounded-xl bg-zinc-50 border border-zinc-200/70 p-2.5">
                            <p class="text-[10px] font-mono uppercase text-zinc-400">Total Logs</p>
                            <p class="text-lg font-extrabold text-zinc-900">{{ $stats['total_logs'] }}</p>
                        </div>
                        <div class="rounded-xl bg-zinc-50 border border-zinc-200/70 p-2.5">
                            <p class="text-[10px] font-mono uppercase text-zinc-400">Tracked Users</p>
                            <p class="text-lg font-extrabold text-zinc-900">{{ $stats['unique_users'] }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Auto-Message Target & Text Configuration --}}
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-zinc-950">Auto-Message Configuration (8:00 PM – 9:00 PM IST)</h3>
                    <p class="text-xs text-zinc-500">Status: <span class="font-medium text-zinc-700">{{ $autoMsgLastStatus }}</span></p>
                </div>
            </div>

            <form action="{{ route('admin.session_activity.settings') }}" method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="md:col-span-3 space-y-1">
                    <label class="text-[10px] font-mono uppercase font-bold text-zinc-500">Sender (MasterAdmin)</label>
                    <select name="sender_id" class="w-full px-3 py-2 rounded-lg border border-zinc-200 bg-zinc-50 text-xs font-medium text-zinc-900">
                        @foreach($directoryUsers as $du)
                            <option value="{{ $du->id }}" {{ $masterUser && (int) $masterUser->id === (int) $du->id ? 'selected' : '' }}>
                                #{{ $du->id }} · {{ $du->username ?: ($du->first_name ?: $du->email) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-3 space-y-1">
                    <label class="text-[10px] font-mono uppercase font-bold text-zinc-500">Recipient (Safiya)</label>
                    <select name="recipient_id" class="w-full px-3 py-2 rounded-lg border border-zinc-200 bg-zinc-50 text-xs font-medium text-zinc-900">
                        <option value="">-- Auto-resolve "safiya" --</option>
                        @foreach($directoryUsers as $du)
                            <option value="{{ $du->id }}" {{ $safiyaUser && (int) $safiyaUser->id === (int) $du->id ? 'selected' : '' }}>
                                #{{ $du->id }} · {{ trim(($du->first_name ?? '') . ' ' . ($du->last_name ?? '')) ?: $du->username }} (@{{ $du->username ?: 'user' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-4 space-y-1">
                    <label class="text-[10px] font-mono uppercase font-bold text-zinc-500">Daily Evening Message</label>
                    <input type="text" name="message_text" value="{{ $autoMsgText }}" required
                           class="w-full px-3 py-2 rounded-lg border border-zinc-200 bg-zinc-50 text-xs font-medium text-zinc-900">
                </div>

                <div class="md:col-span-2">
                    <button type="submit" class="w-full px-4 py-2 rounded-lg bg-zinc-950 text-white text-xs font-semibold hover:bg-zinc-800 transition cursor-pointer">
                        Save Config
                    </button>
                </div>
            </form>
        </div>

        {{-- Filters for Login / Logout Session Logs --}}
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-zinc-950">
                    All User Login &amp; Logout Session Logs
                    @if($selectedUser)
                        <span class="ml-2 px-2 py-0.5 rounded bg-zinc-900 text-white text-[10px] font-mono">
                            Filtered: {{ $selectedUser->name }} (#{{ $selectedUser->id }})
                        </span>
                    @endif
                </h3>
                @if(request()->hasAny(['search', 'user_id', 'role', 'status', 'date_from', 'date_to']))
                    <a href="{{ route('admin.session_activity.index') }}" class="text-xs font-semibold text-rose-600 hover:underline">
                        Clear Filters
                    </a>
                @endif
            </div>

            <form action="{{ route('admin.session_activity.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                @if(request('user_id'))
                    <input type="hidden" name="user_id" value="{{ request('user_id') }}">
                @endif
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search user, email, phone, IP..."
                       class="lg:col-span-2 px-3 py-2 rounded-lg border border-zinc-200 bg-zinc-50 text-xs font-medium text-zinc-900">
                <select name="role" class="px-3 py-2 rounded-lg border border-zinc-200 bg-zinc-50 text-xs font-medium text-zinc-900">
                    <option value="">All Roles</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                    <option value="vendor" {{ request('role') === 'vendor' ? 'selected' : '' }}>Vendor</option>
                    <option value="fleet" {{ request('role') === 'fleet' ? 'selected' : '' }}>Fleet</option>
                    <option value="customer" {{ request('role') === 'customer' ? 'selected' : '' }}>Customer</option>
                </select>
                <select name="status" class="px-3 py-2 rounded-lg border border-zinc-200 bg-zinc-50 text-xs font-medium text-zinc-900">
                    <option value="">All States</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active Session</option>
                    <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Logged Out / Closed</option>
                </select>
                <input type="date" name="date_from" value="{{ request('date_from') }}" title="From Date"
                       class="px-3 py-2 rounded-lg border border-zinc-200 bg-zinc-50 text-xs font-medium text-zinc-900">
                <div class="flex gap-2">
                    <input type="date" name="date_to" value="{{ request('date_to') }}" title="To Date"
                           class="flex-1 min-w-0 px-3 py-2 rounded-lg border border-zinc-200 bg-zinc-50 text-xs font-medium text-zinc-900">
                    <button type="submit" class="px-4 py-2 rounded-lg bg-zinc-950 text-white text-xs font-semibold hover:bg-zinc-800 transition cursor-pointer shrink-0">
                        Filter
                    </button>
                </div>
            </form>
        </div>

        {{-- Full Session History Table --}}
        <div class="bg-white rounded-2xl border border-zinc-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto no-scrollbar">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-zinc-100 bg-zinc-50/80 text-[10px] font-mono uppercase tracking-wider text-zinc-500">
                            <th class="py-3 px-4">User</th>
                            <th class="py-3 px-4">Role / Method</th>
                            <th class="py-3 px-4">Login Time</th>
                            <th class="py-3 px-4">Logout Time</th>
                            <th class="py-3 px-4">Session Duration</th>
                            <th class="py-3 px-4">IP / Device</th>
                            <th class="py-3 px-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 text-xs">
                        @forelse($logs as $log)
                            @php
                                $u = $log->user;
                                $displayUserName = $u ? (trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? '')) ?: ($u->username ?: $u->email)) : 'Deleted User #' . $log->user_id;
                                $loginIst = $log->login_at?->copy()->timezone('Asia/Kolkata');
                                $logoutIst = $log->logout_at?->copy()->timezone('Asia/Kolkata');
                                $lastActIst = $log->last_activity_at?->copy()->timezone('Asia/Kolkata');
                            @endphp
                            <tr class="hover:bg-zinc-50/80 transition">
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-zinc-950">
                                        <a href="{{ route('admin.session_activity.index', ['user_id' => $log->user_id]) }}" class="hover:underline">
                                            {{ $displayUserName }}
                                        </a>
                                    </div>
                                    <div class="text-[11px] text-zinc-500 font-mono">
                                        ID #{{ $log->user_id }}@if($u?->username) · @{{ $u->username }}@endif
                                    </div>
                                    @if($u?->email)
                                        <div class="text-[10px] text-zinc-400">{{ $u->email }}</div>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4">
                                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase {{ $log->role_context === 'admin' ? 'bg-zinc-950 text-white' : ($log->role_context === 'vendor' ? 'bg-amber-100 text-amber-800' : 'bg-zinc-100 text-zinc-700') }}">
                                        {{ $log->role_context }}
                                    </span>
                                    <div class="text-[10px] text-zinc-500 font-mono mt-1">{{ $log->login_method }}</div>
                                </td>

                                <td class="py-3.5 px-4 font-mono">
                                    @if($loginIst)
                                        <div class="font-bold text-zinc-900">{{ $loginIst->format('d M Y') }}</div>
                                        <div class="text-[11px] text-emerald-700">{{ $loginIst->format('h:i:s A') }} IST</div>
                                    @else
                                        <span class="text-zinc-400">—</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 font-mono">
                                    @if($log->is_active)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                            ACTIVE NOW
                                        </span>
                                        @if($lastActIst)
                                            <div class="text-[10px] text-zinc-400 mt-1">Seen {{ $lastActIst->format('h:i A') }}</div>
                                        @endif
                                    @elseif($logoutIst)
                                        <div class="font-bold text-zinc-900">{{ $logoutIst->format('d M Y') }}</div>
                                        <div class="text-[11px] text-rose-700">{{ $logoutIst->format('h:i:s A') }} IST</div>
                                        @if($log->logout_reason)
                                            <div class="text-[10px] text-zinc-400">{{ str_replace('_', ' ', $log->logout_reason) }}</div>
                                        @endif
                                    @else
                                        <span class="text-zinc-400">—</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4">
                                    <div class="font-mono font-bold text-zinc-950 text-xs">{{ $log->formatted_duration }}</div>
                                    <div class="text-[10px] text-zinc-400 font-mono">{{ $log->effective_duration_seconds }}s total</div>
                                </td>

                                <td class="py-3.5 px-4">
                                    <div class="font-mono text-[11px] text-zinc-800">{{ $log->ip_address ?: '—' }}</div>
                                    <div class="text-[10px] text-zinc-500">{{ $log->device_summary ?: 'Unknown Device' }}</div>
                                </td>

                                <td class="py-3.5 px-4 text-right">
                                    @if($log->is_active)
                                        <form action="{{ route('admin.session_activity.close_one', $log) }}" method="POST" class="inline-block">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg border border-zinc-200 text-[11px] font-semibold text-zinc-700 hover:bg-zinc-100 transition cursor-pointer">
                                                End Log
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-[10px] font-mono text-zinc-400">Closed</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-zinc-400 text-xs">
                                    No login/logout session logs recorded yet. Logins across Customer, Vendor, Fleet &amp; Admin will appear here automatically while tracking is ON.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($logs->hasPages())
                <div class="p-4 border-t border-zinc-100 bg-zinc-50/50">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>

    </div>
</x-layouts.admin>
