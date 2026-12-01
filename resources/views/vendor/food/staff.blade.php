<x-layouts.vendor title="Restaurant Staff & RBAC Permissions">
<div class="max-w-6xl mx-auto space-y-6 pb-16">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <span class="inline-flex px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 text-[10px] font-extrabold uppercase mb-1">Role-Based Access Control</span>
        <h1 class="text-xl sm:text-2xl font-black text-slate-900">Restaurant Staff &amp; Shift Permissions</h1>
        <p class="text-xs text-slate-500 mt-0.5">Invite chefs, waiters, cashiers, kitchen managers, and accountants with strict permission boundaries.</p>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold">✓ {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-bold">! {{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('vendor.food.staff.store') }}" class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
        @csrf
        <h2 class="text-sm font-black text-slate-900">Add or Update Staff Member</h2>
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <input type="text" name="name" required placeholder="Full Name" class="min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
            <input type="email" name="email" required placeholder="Staff Email" class="min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
            <select name="role" required class="min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs bg-white">
                @foreach($roles as $rKey => $rLabel)
                    <option value="{{ $rKey }}">{{ $rLabel }}</option>
                @endforeach
            </select>
            <input type="password" name="password" placeholder="Initial password (min 6)" class="min-h-[40px] rounded-xl border border-slate-300 px-3 text-xs">
        </div>
        <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">+ Save Staff Access</button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
        <h2 class="text-sm font-black text-slate-900">Team Roster ({{ $staffMembers->count() }})</h2>
        <div class="space-y-2.5">
            @forelse($staffMembers as $member)
                <div class="rounded-xl border border-slate-200 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-extrabold text-slate-900">{{ $member->user?->name ?? 'Staff' }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-indigo-100 text-indigo-800">{{ $roles[$member->role] ?? $member->role }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $member->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                {{ $member->is_active ? 'Active' : 'Suspended' }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">{{ $member->user?->email }}</div>
                        <div class="flex flex-wrap gap-1 mt-1.5">
                            @foreach($member->effectivePermissions() as $perm)
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-mono">{{ $perm }}</span>
                            @endforeach
                        </div>
                    </div>
                    <form method="POST" action="{{ route('vendor.food.staff.toggle', $member->id) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="min-h-[38px] px-3.5 py-1.5 rounded-xl border border-slate-300 text-xs font-bold {{ $member->is_active ? 'text-rose-700 hover:bg-rose-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                            {{ $member->is_active ? 'Suspend Access' : 'Reactivate' }}
                        </button>
                    </form>
                </div>
            @empty
                <p class="text-xs text-slate-500">No additional staff accounts configured yet. The restaurant owner has full access.</p>
            @endforelse
        </div>
    </div>
</div>
</x-layouts.vendor>
