<x-layouts.food :title="'Table Unavailable — ' . $restaurant->shop_name">
<div class="min-h-[70vh] flex items-center justify-center px-4 py-12 bg-slate-50">
    <div class="max-w-md w-full bg-white rounded-3xl shadow-sm border border-slate-200 p-6 sm:p-8 text-center">
        <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-3xl">
            🍽️
        </div>
        <h1 class="text-xl font-extrabold text-slate-900 mb-2">{{ $restaurant->shop_name }}</h1>
        <p class="text-sm font-semibold text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2 mb-4">
            Table {{ $table->label }} QR ordering is currently unavailable
        </p>
        <p class="text-sm text-slate-600 leading-relaxed mb-6">
            @if(!$table->is_active || $table->status === 'disabled')
                This table is temporarily inactive. Please ask a staff member to seat you at an active table.
            @else
                QR table ordering is currently paused at this restaurant. Please place your order directly with your server or visit the restaurant storefront.
            @endif
        </p>
        <a href="{{ route('food.restaurant', $restaurant->slug) }}"
           class="inline-flex items-center justify-center w-full min-h-[44px] px-5 py-3 rounded-xl bg-slate-900 text-white text-sm font-bold hover:bg-slate-800 transition">
            View Restaurant Menu Online
        </a>
    </div>
</div>
</x-layouts.food>
