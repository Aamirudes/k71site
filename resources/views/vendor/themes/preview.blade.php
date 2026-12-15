<x-layouts.vendor :title="'Preview · ' . ($manifest['name'] ?? $themeId)">
    <div x-data="{ device: 'mobile', dataMode: '{{ $mode }}' }" class="max-w-7xl mx-auto px-4 sm:px-6 py-5 space-y-4">
        {{-- Preview Control Header --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('vendor.themes.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-800">
                    ← Marketplace
                </a>
                <div>
                    <h1 class="text-base font-extrabold text-slate-900">{{ $manifest['name'] ?? ucfirst($themeId) }}</h1>
                    <p class="text-xs text-slate-500">Test mobile swipe (390px), tablet (768px), and full desktop (1440px) before activating.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                {{-- Viewport Switcher --}}
                <div class="inline-flex rounded-xl bg-slate-100 p-1">
                    <button type="button" @click="device = 'mobile'" :class="device === 'mobile' ? 'bg-stone-900 text-white shadow-xs' : 'text-slate-600'" class="px-3 py-1.5 rounded-lg text-xs font-bold transition">
                        📱 Mobile (390)
                    </button>
                    <button type="button" @click="device = 'tablet'" :class="device === 'tablet' ? 'bg-stone-900 text-white shadow-xs' : 'text-slate-600'" class="px-3 py-1.5 rounded-lg text-xs font-bold transition">
                        ⬜ Tablet (768)
                    </button>
                    <button type="button" @click="device = 'desktop'" :class="device === 'desktop' ? 'bg-stone-900 text-white shadow-xs' : 'text-slate-600'" class="px-3 py-1.5 rounded-lg text-xs font-bold transition">
                        🖥 Desktop (100%)
                    </button>
                </div>

                {{-- Demo vs My Products Toggle --}}
                <div class="inline-flex rounded-xl bg-slate-100 p-1">
                    <a href="{{ route('vendor.themes.preview', ['themeId' => $themeId, 'mode' => 'demo']) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $mode === 'demo' ? 'bg-white text-stone-900 shadow-xs' : 'text-slate-600' }}">
                        Demo Looks
                    </a>
                    <a href="{{ route('vendor.themes.preview', ['themeId' => $themeId, 'mode' => 'live']) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $mode === 'live' ? 'bg-white text-stone-900 shadow-xs' : 'text-slate-600' }}">
                        My Products
                    </a>
                </div>

                @if($isEntitled)
                    <a href="{{ route('vendor.themes.customize', $themeId) }}" class="px-3.5 py-2 rounded-xl bg-indigo-50 text-indigo-800 text-xs font-bold">
                        ⚙ Customize
                    </a>
                    <form method="POST" action="{{ route('vendor.themes.publish', $themeId) }}">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold uppercase tracking-wider">
                            {{ $isActive ? '✓ Active Live' : 'Install & Activate Live' }}
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Responsive Live Iframe Canvas --}}
        <div class="bg-slate-200/80 rounded-3xl border border-slate-300 p-4 sm:p-6 flex justify-center overflow-x-auto">
            <div :style="device === 'mobile' ? 'width:390px;height:820px;border-radius:36px;' : (device === 'tablet' ? 'width:768px;height:900px;border-radius:20px;' : 'width:100%;height:820px;border-radius:14px;')"
                 class="bg-white overflow-hidden shadow-2xl border-4 border-stone-900 transition-all duration-300 shrink-0">
                <iframe src="{{ route('vendor.themes.preview_frame', ['themeId' => $themeId, 'mode' => $mode, 'demo' => $mode === 'demo' ? 1 : 0]) }}"
                        class="w-full h-full border-0"
                        title="Live Theme Preview"></iframe>
            </div>
        </div>
    </div>
</x-layouts.vendor>
