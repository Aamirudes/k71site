<x-layouts.public :title="$theme->name . ' — K71 Theme Marketplace'" :fullWidth="true">
    @push('head')
        <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    @endpush

    <div class="min-h-screen bg-[#F5F4EF] text-[#0D0D0E]" style="font-family: 'Space Grotesk', Inter, system-ui, sans-serif;">
        <div class="max-w-[1440px] mx-auto px-5 sm:px-10 py-8 space-y-8">
            {{-- Breadcrumb & Action Bar --}}
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-black/15 pb-5">
                <div class="text-xs font-bold uppercase tracking-[0.14em] text-black/55 flex flex-wrap items-center gap-2">
                    <a href="{{ route('themes.marketplace.index') }}" class="hover:text-black">Marketplace</a>
                    <span>/</span>
                    @if($theme->main_category_slug)
                        <a href="{{ route('themes.marketplace.category', $theme->main_category_slug) }}" class="hover:text-black">{{ $theme->main_category_label }}</a>
                        <span>/</span>
                    @endif
                    <span class="text-black">{{ $theme->name }}</span>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('themes.marketplace.preview_frame', $theme->slug) }}" target="_blank" rel="noopener"
                       class="px-4 py-2.5 border border-black/25 bg-white text-xs font-bold uppercase tracking-wider hover:border-black transition">
                        Fullscreen Preview ↗
                    </a>
                    @if($vendor && $isEntitled)
                        <a href="{{ route('vendor.themes.customize', $theme->theme_id) }}"
                           class="px-5 py-2.5 bg-black text-white text-xs font-bold uppercase tracking-wider hover:bg-neutral-800 transition">
                            Open Visual Studio →
                        </a>
                    @elseif($vendor)
                        <form method="POST" action="{{ route('vendor.themes.request', $theme->theme_id) }}">
                            @csrf
                            <button type="submit" class="px-5 py-2.5 bg-black text-white text-xs font-bold uppercase tracking-wider hover:bg-neutral-800 transition">
                                Unlock Theme ({{ $theme->formatted_price }})
                            </button>
                        </form>
                    @else
                        <a href="{{ route('vendor.register') }}"
                           class="px-5 py-2.5 bg-black text-white text-xs font-bold uppercase tracking-wider hover:bg-neutral-800 transition">
                            Start With This Theme →
                        </a>
                    @endif
                </div>
            </div>

            {{-- Live Responsive Preview Stage --}}
            <div class="bg-[#0B0B0D] border border-black overflow-hidden shadow-2xl">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 border-b border-white/15 text-white">
                    <div class="flex items-center gap-3 text-xs font-bold">
                        <span class="px-2.5 py-0.5 border border-white/25 text-[10px] uppercase tracking-wider">{{ $theme->layout_skin ?: 'COMPONENT ENGINE' }}</span>
                        <span class="truncate">{{ $theme->name }}</span>
                    </div>
                    <div class="flex items-center gap-1 bg-white/10 p-1">
                        <button type="button" onclick="k71SetViewport('100%', '74vh', this)" class="k71-vp px-3.5 py-1 text-[11px] font-bold bg-white text-black">Desktop</button>
                        <button type="button" onclick="k71SetViewport('768px', '74vh', this)" class="k71-vp px-3.5 py-1 text-[11px] font-bold text-stone-300 hover:text-white">Tablet (768px)</button>
                        <button type="button" onclick="k71SetViewport('390px', '74vh', this)" class="k71-vp px-3.5 py-1 text-[11px] font-bold text-stone-300 hover:text-white">Mobile (390px)</button>
                    </div>
                </div>
                <div class="flex justify-center bg-[#18181c] p-0 sm:p-5 overflow-auto">
                    <iframe id="k71-detail-iframe"
                            src="{{ route('themes.marketplace.preview_frame', $theme->slug) }}"
                            title="{{ $theme->name }} Live Preview"
                            sandbox="allow-scripts allow-forms"
                            style="width:100%;height:74vh;border:0;background:#fff;transition:width .25s ease;"></iframe>
                </div>
            </div>

            {{-- Architecture & Specs --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-7">
                <div class="lg:col-span-2 bg-white border border-black/15 p-7 sm:p-9 space-y-6">
                    <div>
                        <div class="flex flex-wrap gap-2 mb-3">
                            <span class="px-3 py-1 bg-[#F5F4EF] border border-black/10 text-[11px] font-bold uppercase">{{ $theme->main_category_label }}</span>
                            <span class="px-3 py-1 bg-[#F5F4EF] border border-black/10 text-[11px] font-bold">{{ $theme->subcategory_label }}</span>
                            <span class="px-3 py-1 bg-black text-white text-[11px] font-bold">{{ $theme->formatted_price }}</span>
                        </div>
                        <h1 class="text-3xl sm:text-5xl font-bold tracking-tight">{{ $theme->name }}</h1>
                        <p class="mt-3 text-base text-black/65 leading-relaxed">{{ $theme->description ?: $theme->tagline }}</p>
                    </div>

                    @if(!empty($theme->design_attributes))
                        <div>
                            <h2 class="text-[11px] font-bold uppercase tracking-[0.18em] text-black/45 mb-3">Design &amp; Motion Capabilities</h2>
                            <div class="flex flex-wrap gap-2">
                                @foreach($theme->design_attributes as $attr)
                                    <span class="px-3 py-1.5 bg-[#F5F4EF] border border-black/15 text-xs font-bold">{{ $attr }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @php $schemaSections = $theme->editor_schema['compatible_sections'] ?? []; @endphp
                    @if(!empty($schemaSections))
                        <div class="pt-5 border-t border-black/10">
                            <h2 class="text-[11px] font-bold uppercase tracking-[0.18em] text-black/45 mb-3">Supported Editable Components</h2>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-xs">
                                @foreach($schemaSections as $cs)
                                    <div class="p-3 bg-[#F5F4EF] border border-black/10 font-semibold">{{ $cs['label'] ?? '' }}</div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <aside class="bg-white border border-black/15 p-7 space-y-5 h-fit">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-black/45">Access &amp; Engine</div>
                        <div class="text-3xl font-bold mt-1">{{ $theme->is_free ? 'Included' : $theme->formatted_price }}</div>
                        <p class="text-xs text-black/60 mt-1.5">Vendor drafts are isolated per store. Customizations never affect live operations until explicitly published.</p>
                    </div>

                    @if($theme->resolved_thumbnail)
                        <div class="border border-black/15 overflow-hidden aspect-[16/10] bg-neutral-900">
                            <img src="{{ $theme->resolved_thumbnail }}" alt="{{ $theme->name }}" class="w-full h-full object-cover">
                        </div>
                    @endif

                    <div class="space-y-2.5 text-xs border-t border-black/10 pt-4">
                        <div class="flex justify-between"><span>Conversion Engine</span><strong class="uppercase">{{ str_replace('_', ' ', $theme->conversion_mode ?: 'component native') }}</strong></div>
                        <div class="flex justify-between"><span>Responsive</span><strong>Desktop / Tablet / Mobile</strong></div>
                        <div class="flex justify-between"><span>Live Binding</span><strong>Products, Portfolio, Leads</strong></div>
                        <div class="flex justify-between"><span>Version</span><strong>v{{ $theme->version }}</strong></div>
                    </div>

                    @if($vendor && $isEntitled)
                        <a href="{{ route('vendor.themes.customize', $theme->theme_id) }}" class="w-full block text-center px-5 py-3.5 bg-black text-white text-xs font-bold uppercase tracking-wider hover:bg-neutral-800 transition">Open in Visual Studio →</a>
                    @elseif($vendor)
                        <form method="POST" action="{{ route('vendor.themes.request', $theme->theme_id) }}">
                            @csrf
                            <button type="submit" class="w-full px-5 py-3.5 bg-black text-white text-xs font-bold uppercase tracking-wider hover:bg-neutral-800 transition">Unlock Theme</button>
                        </form>
                    @else
                        <a href="{{ route('vendor.register') }}" class="w-full block text-center px-5 py-3.5 bg-black text-white text-xs font-bold uppercase tracking-wider hover:bg-neutral-800 transition">Register Storefront</a>
                    @endif
                </aside>
            </div>

            {{-- Related Themes With Real Previews --}}
            @if($related->isNotEmpty())
                <section class="pt-4 space-y-4">
                    <h2 class="text-xl font-bold tracking-tight">More in {{ $theme->main_category_label }}</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                        @foreach($related as $rel)
                            <a href="{{ route('themes.marketplace.show', $rel->slug) }}" class="bg-white border border-black/15 hover:border-black transition block overflow-hidden">
                                <div class="aspect-[16/10] bg-neutral-900 overflow-hidden">
                                    @if($rel->resolved_thumbnail)
                                        <img src="{{ $rel->resolved_thumbnail }}" alt="{{ $rel->name }}" class="w-full h-full object-cover">
                                    @endif
                                </div>
                                <div class="p-4">
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-black/45">{{ $rel->subcategory_label }}</div>
                                    <div class="text-sm font-bold mt-1 truncate">{{ $rel->name }}</div>
                                </div>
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
            frame.style.width = w;
            frame.style.height = h;
            document.querySelectorAll('.k71-vp').forEach(b => {
                b.className = 'k71-vp px-3.5 py-1 text-[11px] font-bold text-stone-300 hover:text-white';
            });
            btn.className = 'k71-vp px-3.5 py-1 text-[11px] font-bold bg-white text-black';
        }
    </script>
</x-layouts.public>
