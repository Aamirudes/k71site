<x-layouts.admin title="Theme Marketplace">
<div class="py-10 sm:py-16 px-4 sm:px-6 lg:px-8 max-w-3xl mx-auto">
    <div class="rounded-3xl border border-zinc-200 bg-white p-8 sm:p-12 shadow-xs text-center space-y-6">
        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-extrabold uppercase tracking-widest">
            <span>🚧</span>
            <span>Under Construction</span>
        </div>

        <div class="space-y-2.5">
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-zinc-900">
                Theme Marketplace is Under Construction
            </h1>
            <p class="text-sm text-zinc-600 max-w-xl mx-auto leading-relaxed">
                All marketplace themes have been removed from storefronts so vendors run strictly on the default 10 Storefront Design themes. New marketplace themes will be added in a future update.
            </p>
        </div>

        <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('admin.dashboard') }}"
               class="px-5 py-3 rounded-xl bg-zinc-950 text-white text-xs sm:text-sm font-bold hover:bg-zinc-800 transition">
                &larr; Back to Admin Dashboard
            </a>
        </div>
    </div>
</div>
</x-layouts.admin>
