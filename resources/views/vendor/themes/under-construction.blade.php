<x-layouts.vendor title="Theme Marketplace">
<div class="py-10 sm:py-16 px-4 sm:px-6 lg:px-8 max-w-3xl mx-auto">
    <div class="rounded-3xl border border-slate-200 bg-white p-8 sm:p-12 shadow-sm text-center space-y-6">
        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-extrabold uppercase tracking-widest">
            <span>🚧</span>
            <span>Under Construction</span>
        </div>

        <div class="space-y-2.5">
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">
                Theme Marketplace is Under Construction
            </h1>
            <p class="text-sm text-slate-600 max-w-xl mx-auto leading-relaxed">
                All third-party and marketplace themes have been temporarily removed while we prepare our next theme collection for future release.
                Your live storefront continues running cleanly on your selected Design &amp; Presets theme.
            </p>
        </div>

        <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('vendor.design.index') }}"
               class="px-5 py-3 rounded-xl bg-zinc-900 text-white text-xs sm:text-sm font-bold hover:bg-zinc-800 transition shadow-xs">
                Open Store Design &amp; Presets (10 Themes) &rarr;
            </a>
            <a href="{{ route('vendor.dashboard') }}"
               class="px-5 py-3 rounded-xl border border-slate-300 bg-white text-slate-700 text-xs sm:text-sm font-semibold hover:bg-slate-50 transition">
                Back to Dashboard
            </a>
        </div>
    </div>
</div>
</x-layouts.vendor>
