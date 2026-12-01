<x-layouts.food :title="'Enter Table PIN — ' . $table->label">
<div class="min-h-[70vh] flex items-center justify-center px-4 py-10 bg-slate-50">
    <div class="max-w-md w-full bg-white rounded-3xl shadow-sm border border-slate-200 p-6 sm:p-8">
        <div class="text-center mb-6">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-orange-100 text-orange-800 text-xs font-bold uppercase tracking-wide mb-3">
                🔐 {{ $table->label }} {{ $table->area ? '· ' . $table->area->name : '' }}
            </span>
            <h1 class="text-2xl font-extrabold text-slate-900">{{ $restaurant->shop_name }}</h1>
            <p class="text-sm text-slate-600 mt-1">Enter the table access code printed on your table stand or shared by your server.</p>
        </div>

        @if($errors->any())
            <div class="mb-4 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700 font-medium">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('food.table.pin', $table->qr_token) }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1.5">Your Name (optional)</label>
                <input type="text" name="guest_name" value="{{ old('guest_name') }}" maxlength="80" placeholder="e.g., Aarav"
                       class="w-full min-h-[44px] rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:ring-2 focus:ring-orange-200 outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1.5">Table Access Code</label>
                <input type="password" name="access_code" required autofocus maxlength="32" inputmode="numeric" placeholder="Enter PIN"
                       class="w-full min-h-[48px] rounded-xl border border-slate-300 px-4 py-3 text-center text-lg font-bold tracking-[0.25em] focus:border-orange-500 focus:ring-2 focus:ring-orange-200 outline-none">
            </div>
            <button type="submit"
                    class="w-full min-h-[48px] rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-bold text-sm shadow-sm transition">
                Unlock Table Menu
            </button>
        </form>
    </div>
</div>
</x-layouts.food>
