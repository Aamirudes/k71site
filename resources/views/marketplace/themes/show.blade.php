<x-layouts.public :title="$theme->name . ' — K71 Theme Marketplace'" :fullWidth="true">
    <div class="min-h-screen bg-[#f6f6f4] text-[#0b0b0c]">
        <div class="max-w-7xl mx-auto px-4 sm:px-8 py-6 sm:py-8 space-y-6">
            {{-- Breadcrumb & Actions --}}
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="text-xs font-bold text-stone-500 flex flex-wrap items-center gap-2">
                    <a href="{{ route('themes.marketplace.index') }}" class="hover:text-black">Themes</a>
                    <span>/</span>
                    @if($theme->main_category_slug)
                        <a href="{{ route('themes.marketplace.category', $theme->main_category_slug) }}" class="hover:text-black">{{ $theme->main_category_label }}</a>
                        <span>/</span>
                    @endif
                    <span class="text-black">{{ $theme->name }}</span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('themes.marketplace.preview_frame', $theme->slug) }}" target="_blank" rel="noopener"
                       class="px-4 py-2 rounded-full bg-white border border-stone-300 text-xs font-bold hover:border-black transition">
                        Fullscreen Preview ↗
                    </a>
                    @if($vendor && $isEntitled)
                        <a href="{{ route('vendor.themes.customize', $theme->theme_id) }}"
                           class="px-5 py-2 rounded-full bg-black text-white text-xs font-extrabold uppercase tracking-wider hover:bg-stone-800 transition">
                            Customize Theme →
                        </a>
                    @elseif($vendor)
                        <form method="POST" action="{{ route('vendor.themes.request', $theme->theme_id) }}">
                            @csrf
                            <button type="submit" class="px-5 py-2 rounded-full bg-amber-500 text-white text-xs font-extrabold uppercase tracking-wider hover:bg-amber-600 transition">
                                Request Access ({{ $theme->formatted_price }})
                            </button>
                        </form>
                    @else
                        <a href="{{ route('vendor.register') }}"
                           class="px-5 py-2 rounded-full bg-black text-white text-xs font-extrabold uppercase tracking-wider hover:bg-stone-800 transition">
                            Start Store With This Theme →
                        </a>
                    @endif
                </div>
            </div>

            {{-- Live Responsive Preview Stage (Real Viewport Resizing) --}}
            <div class="bg-[#0e0e11] rounded-3xl border border-stone-800 overflow-hidden shadow-2xl">
                <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-b border-white/10 text-white">
                    <div class="flex items-center gap-2 text-xs font-bold">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <span class="ml-2 text-stone-300 truncate max-w-[200px] sm:max-w-none">{{ $theme->name }}</span>
                    </div>
                    <div class="flex items-center gap-1.5 bg-white/10 p-1 rounded-full">
                        <button type="button" onclick="k71SetViewport('100%', '82vh', this)" class="k71-vp px-3 py-1 rounded-full text-[11px] font-bold bg-white text-black">Desktop</button>
                        <button type="button" onclick="k71SetViewport('768px', '82vh', this)" class="k71-vp px-3 py-1 rounded-full text-[11px] font-bold text-stone-300 hover:text-white">Tablet</button>
                        <button type="button" onclick="k71SetViewport('390px', '82vh', this)" class="k71-vp px-3 py-1 rounded-full text-[11px] font-bold text-stone-300 hover:text-white">Mobile</button>
                    </div>
                </div>
                <div class="flex justify-center bg-[#18181b] p-0 sm:p-4 overflow-auto">
                    <iframe id="k71-detail-iframe"
                            src="{{ route('themes.marketplace.preview_frame', $theme->slug) }}"
                            title="{{ $theme->name }} Live Preview"
                            sandbox="allow-scripts allow-forms allow-popups"
                            loading="lazy"
                            style="width:100%;height:82vh;border:0;background:#fff;border-radius:12px;transition:width .3s ease;"></iframe>
                </div>
            </div>

            {{-- Metadata & Compatibility --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white rounded-3xl border border-stone-200 p-6 sm:p-8 space-y-6">
                    <div>
                        <div class="flex flex-wrap gap-2 mb-3">
                            <span class="px-3 py-1 rounded-full bg-stone-100 text-stone-800 text-[11px] font-bold uppercase">{{ $theme->main_category_label }}</span>
                            <span class="px-3 py-1 rounded-full bg-stone-100 text-stone-600 text-[11px] font-bold">{{ $theme->subcategory_label }}</span>
                            <span class="px-3 py-1 rounded-full {{ $theme->is_free ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }} text-[11px] font-bold">
                                {{ $theme->is_free ? 'Free / Included' : $theme->formatted_price }}
                            </span>
                        </div>
                        <h1 class="text-2xl sm:text-4xl font-black tracking-tight">{{ $theme->name }}</h1>
                        <p class="mt-3 text-sm sm:text-base text-stone-600 leading-relaxed">{{ $theme->description ?: $theme->tagline }}</p>
                    </div>

                    @if(!empty($theme->design_attributes))
                        <div>
                            <h2 class="text-xs font-extrabold uppercase tracking-widest text-stone-400 mb-3">Key Capabilities</h2>
                            <div class="flex flex-wrap gap-2">
                                @foreach($theme->design_attributes as $attr)
                                    <span class="px-3 py-1.5 rounded-xl bg-stone-100 text-stone-800 text-xs font-bold">{{ $attr }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @php $deps = $theme->dependencies_report ?? []; @endphp
                    @if(!empty($deps))
                        <div class="pt-4 border-t border-stone-100 space-y-3">
                            <h2 class="text-xs font-extrabold uppercase tracking-widest text-stone-400">Source & Dependency Report</h2>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                                <div class="p-3 rounded-xl bg-stone-50 border border-stone-200">
                                    <div class="text-stone-400">Source Type</div>
                                    <div class="font-bold mt-0.5">{{ $theme->isHtmlSource() ? 'HTML Archive' : 'Native Blade' }}</div>
                                </div>
                                <div class="p-3 rounded-xl bg-stone-50 border border-stone-200">
                                    <div class="text-stone-400">Embedded Assets</div>
                                    <div class="font-bold mt-0.5">{{ $deps['base64_asset_count'] ?? 0 }} inline</div>
                                </div>
                                <div class="p-3 rounded-xl bg-stone-50 border border-stone-200">
                                    <div class="text-stone-400">Appearance</div>
                                    <div class="font-bold mt-0.5 uppercase">{{ $theme->appearance ?: 'Both' }}</div>
                                </div>
                                <div class="p-3 rounded-xl bg-stone-50 border border-stone-200">
                                    <div class="text-stone-400">Version</div>
                                    <div class="font-bold mt-0.5">v{{ $theme->version }}</div>
                                </div>
                            </div>
                            @if(!empty($deps['relative_asset_refs']))
                                <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                                    <strong>Compatibility Notice:</strong> This source file contains {{ count($deps['relative_asset_refs']) }} relative local reference(s) that were flagged during import:
                                    <span class="font-mono block mt-1 break-all">{{ implode(', ', array_slice($deps['relative_asset_refs'], 0, 6)) }}</span>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <aside class="bg-white rounded-3xl border border-stone-200 p-6 space-y-5 h-fit">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-stone-400">Licensing & Access</div>
                        <div class="text-3xl font-black mt-1">{{ $theme->is_free ? 'Included' : $theme->formatted_price }}</div>
                        <p class="text-xs text-stone-500 mt-1">Isolated per vendor store. Drafts never overwrite your published storefront until you publish.</p>
                    </div>
                    <div class="space-y-2 text-xs text-stone-700 border-t border-stone-100 pt-4">
                        <div class="flex justify-between"><span>Responsive</span><strong class="text-emerald-700">Desktop, Tablet & Mobile</strong></div>
                        <div class="flex justify-between"><span>Preview Isolation</span><strong class="text-emerald-700">Sandboxed Iframe</strong></div>
                        <div class="flex justify-between"><span>Live Store Sync</span><strong>Products, Cart, Portfolio, Leads</strong></div>
                        @if($theme->source_filename)
                            <div class="flex justify-between gap-2"><span>Source File</span><strong class="font-mono text-[10px] truncate">{{ $theme->source_filename }}</strong></div>
                        @endif
                    </div>
                    @if($vendor && $isEntitled)
                        <a href="{{ route('vendor.themes.customize', $theme->theme_id) }}" class="w-full inline-flex items-center justify-center px-5 py-3.5 rounded-2xl bg-black text-white text-xs font-extrabold uppercase tracking-wider">Open Theme Editor</a>
                    @elseif($vendor)
                        <form method="POST" action="{{ route('vendor.themes.request', $theme->theme_id) }}">
                            @csrf
                            <button type="submit" class="w-full px-5 py-3.5 rounded-2xl bg-amber-500 text-white text-xs font-extrabold uppercase tracking-wider">Unlock Theme</button>
                        </form>
                    @else
                        <a href="{{ route('vendor.register') }}" class="w-full inline-flex items-center justify-center px-5 py-3.5 rounded-2xl bg-black text-white text-xs font-extrabold uppercase tracking-wider">Register Vendor Account</a>
                    @endif
                </aside>
            </div>

            {{-- Related Themes --}}
            @if($related->isNotEmpty())
                <section class="pt-4 space-y-4">
                    <h2 class="text-xl font-extrabold tracking-tight">More in {{ $theme->main_category_label }}</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        @foreach($related as $rel)
                            <a href="{{ route('themes.marketplace.show', $rel->slug) }}" class="bg-white rounded-2xl border border-stone-200 p-4 hover:border-black transition">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-stone-400">{{ $rel->subcategory_label }}</div>
                                <div class="text-sm font-extrabold mt-1 line-clamp-1">{{ $rel->name }}</div>
                                <div class="text-xs text-stone-500 mt-1 line-clamp-2">{{ $rel->tagline }}</div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>
    <script>
        function k71SetViewport(w, h, btn) {
            const frame = document.getElementById('k71-detail-iframe');
            if (frame) { frame.style.width = w; frame.style.height = h; }
            document.querySelectorAll('.k71-vp').forEach(b => {
                b.className = 'k71-vp px-3 py-1 rounded-full text-[11px] font-bold text-stone-300 hover:text-white';
            });
            btn.className = 'k71-vp px-3 py-1 rounded-full text-[11px] font-bold bg-white text-black';
        }
    </script>
</x-layouts.public>
