@php
    $odSettings = $config['theme_settings']['odaline'] ?? app(\App\Services\Storefront\Themes\OdalineLookbookService::class)->getDefaultSettings();
    $auSettings = $config['theme_settings']['aurora'] ?? app(\App\Services\Storefront\Themes\AuroraThemeService::class)->getDefaultSettings();
    $odDemo = app(\App\Services\Storefront\Themes\OdalineLookbookService::class)->getDemoData();
    $odConfiguredLooks = is_array($odSettings['looks'] ?? null) ? $odSettings['looks'] : [];
@endphp

<x-layouts.vendor :title="'Customize · ' . ($manifest['name'] ?? $themeId)">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-6 space-y-6">
        {{-- Header Bar --}}
        <div class="bg-white rounded-3xl border border-slate-200 p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-bold text-slate-500">
                    <a href="{{ route('vendor.themes.index') }}" class="hover:text-slate-900">Theme Marketplace</a>
                    <span>/</span>
                    <span class="uppercase text-slate-900">{{ $themeId }}</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-1">{{ $manifest['name'] ?? ucfirst($themeId) }} Settings</h1>
                <p class="text-xs text-slate-500 mt-0.5">Configure your storefront typography, copy, and featured looks cleanly. Save Draft to preview before publishing live.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('vendor.themes.preview', ['themeId' => $themeId, 'mode' => 'live']) }}"
                   class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-800">
                    👁 Live Preview
                </a>
                <form method="POST" action="{{ route('vendor.themes.draft.reset', $themeId) }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold">
                        Reset Defaults
                    </button>
                </form>
            </div>
        </div>

        @foreach(['success' => 'bg-emerald-50 border-emerald-200 text-emerald-900', 'error' => 'bg-rose-50 border-rose-200 text-rose-900'] as $k => $cls)
            @if(session($k))
                <div class="rounded-2xl border px-4 py-3 text-sm font-semibold {{ $cls }}">{{ session($k) }}</div>
            @endif
        @endforeach

        <form method="POST"
              action="{{ route('vendor.themes.draft.save', $themeId) }}"
              enctype="multipart/form-data"
              class="space-y-6">
            @csrf

            @if($themeId === 'odaline')
                {{-- 1. Collection & Season Identity --}}
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-4">
                    <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">1. Runway Header & Season Identity</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Wordmark Override (optional)</label>
                            <input type="text" name="theme_settings[odaline][wordmark_override]" value="{{ $odSettings['wordmark_override'] ?? '' }}" placeholder="{{ $vendor->shop_name }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Collection Kicker</label>
                            <input type="text" name="theme_settings[odaline][collection_kicker]" value="{{ $odSettings['collection_kicker'] ?? 'SALT LINE' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Season Title</label>
                            <input type="text" name="theme_settings[odaline][season_title]" value="{{ $odSettings['season_title'] ?? 'AUTUMN WINTER 2026' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Left Nav Link Label</label>
                            <input type="text" name="theme_settings[odaline][journal_label]" value="{{ $odSettings['journal_label'] ?? 'JOURNAL' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Accent Color (Muted Gold)</label>
                            <input type="color" name="theme_settings[odaline][accent_color]" value="{{ $odSettings['accent_color'] ?? '#9A845C' }}"
                                   class="h-11 w-24 p-1 rounded-xl border border-slate-200 cursor-pointer">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Initial Runway Look (1–8)</label>
                            <input type="number" min="1" max="8" name="theme_settings[odaline][initial_look_index]" value="{{ $odSettings['initial_look_index'] ?? 3 }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Short Season Description</label>
                        <textarea name="theme_settings[odaline][season_description]" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">{{ $odSettings['season_description'] ?? '' }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-2">
                        @foreach([
                            'show_prices' => 'Show Item Prices',
                            'show_wishlist' => 'Show Heart Wishlist',
                            'show_buy_complete_look' => 'Show "Buy Complete Look"',
                            'show_film_grain' => 'Analog Grain & Fog Drift',
                        ] as $tKey => $tLabel)
                            <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer text-xs font-bold text-slate-800">
                                <input type="checkbox" name="theme_settings[odaline][{{ $tKey }}]" value="1"
                                       {{ !empty($odSettings[$tKey]) ? 'checked' : '' }}
                                       class="rounded border-slate-300 text-stone-900">
                                <span>{{ $tLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- 2. Image Preparation Guide --}}
                <div class="rounded-3xl border border-amber-200 bg-amber-50/70 p-5 text-xs text-amber-950 space-y-1.5">
                    <div class="font-extrabold uppercase tracking-wider text-amber-900">📸 Model Cutout Preparation Guide</div>
                    <p>Upload transparent <strong>.webp</strong> or <strong>.png</strong> full-body photos (consistent 2:3 ratio, e.g., 1200×1800 px) with the model’s feet near the bottom edge so all 8 figures align seamlessly in the fog queue. Empty slots automatically showcase studio demo looks paired with your active products.</p>
                </div>

                {{-- 3. Up to 8 Runway Looks Builder --}}
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-5">
                    <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">2. Configure Runway Queue (Looks 01–08)</h2>
                    <div class="space-y-4">
                        @for($i = 0; $i < 8; $i++)
                            @php
                                $demoL = $odDemo['looks'][$i] ?? [];
                                $savedL = $odConfiguredLooks[$i] ?? [];
                                $curImg = !empty($savedL['model_image']) ? $savedL['model_image'] : ($demoL['model_image'] ?? '/themes/odaline/demo/looks/look-01.webp');
                                $curTitle = $savedL['title'] ?? ($demoL['title'] ?? ('Look ' . ($i + 1)));
                                $curCaption = $savedL['caption'] ?? ($demoL['caption'] ?? '');
                                $curPids = array_map('strval', $savedL['product_ids'] ?? []);
                            @endphp
                            <div class="rounded-2xl border border-slate-200 p-4 grid grid-cols-1 md:grid-cols-[96px_1fr] gap-4 items-start bg-slate-50/50">
                                <div class="w-24 aspect-[2/3] rounded-xl bg-[#F4EFE8] border border-slate-200 overflow-hidden flex items-end justify-center p-1">
                                    <img src="{{ $curImg }}" alt="Look {{ $i + 1 }}" class="max-h-full object-contain">
                                </div>
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between">
                                        <span class="px-2.5 py-0.5 rounded-full bg-stone-900 text-white text-[10px] font-black uppercase tracking-widest">LOOK {{ str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Look Title</label>
                                            <input type="text" name="theme_settings[odaline][looks][{{ $i }}][title]" value="{{ $curTitle }}"
                                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Upload Model Cutout (WebP/PNG)</label>
                                            <input type="file" name="look_files[{{ $i }}]" accept=".webp,.png,.jpg,.jpeg"
                                                   class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-stone-900 file:text-white file:text-[11px] file:font-bold">
                                            <input type="hidden" name="theme_settings[odaline][looks][{{ $i }}][model_image]" value="{{ $savedL['model_image'] ?? '' }}">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Short Styling Note</label>
                                        <input type="text" name="theme_settings[odaline][looks][{{ $i }}][caption]" value="{{ $curCaption }}"
                                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Ordered Products in This Look (Optional — auto-fills from your shop if unchecked)</label>
                                        @if($vendorProducts->isEmpty())
                                            <p class="text-[11px] text-slate-500">Add products in My Products to assign real pieces to this look.</p>
                                        @else
                                            <select name="theme_settings[odaline][looks][{{ $i }}][product_ids][]" multiple size="3"
                                                    class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white">
                                                @foreach($vendorProducts as $vp)
                                                    <option value="{{ $vp->id }}" {{ in_array((string) $vp->id, $curPids, true) ? 'selected' : '' }}>
                                                        {{ $vp->title }} (₹{{ number_format($vp->base_price / 100, 0) }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endfor
                    </div>
                </div>
            @elseif($themeId === 'aurora')
                {{-- Aurora Settings Form --}}
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-4">
                    <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">Aurora Hero Video & Typography Settings</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Badge Prefix</label>
                            <input type="text" name="theme_settings[aurora][badge_prefix]" value="{{ $auSettings['badge_prefix'] ?? "We're trusted by" }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Badge Highlight</label>
                            <input type="text" name="theme_settings[aurora][badge_strong]" value="{{ $auSettings['badge_strong'] ?? 'teams worldwide' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Headline Line 1</label>
                            <input type="text" name="theme_settings[aurora][hero_title_line_1]" value="{{ $auSettings['hero_title_line_1'] ?? 'Design That' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Headline Line 2</label>
                            <input type="text" name="theme_settings[aurora][hero_title_line_2]" value="{{ $auSettings['hero_title_line_2'] ?? 'Lights the Way' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Primary CTA Button</label>
                            <input type="text" name="theme_settings[aurora][primary_cta_label]" value="{{ $auSettings['primary_cta_label'] ?? 'Get Started' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Navbar Contact Pill Label</label>
                            <input type="text" name="theme_settings[aurora][nav_cta_label]" value="{{ $auSettings['nav_cta_label'] ?? 'Contact Us' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Background Video URL (MP4)</label>
                            <input type="text" name="theme_settings[aurora][hero_video_url]" value="{{ $auSettings['hero_video_url'] ?? '/themes/aurora/hero.mp4' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Emerald Accent Color</label>
                            <input type="color" name="theme_settings[aurora][accent_color]" value="{{ $auSettings['accent_color'] ?? '#10b981' }}"
                                   class="h-11 w-24 p-1 rounded-xl border border-slate-200 cursor-pointer">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Hero Subheadline</label>
                        <textarea name="theme_settings[aurora][hero_subtitle]" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">{{ $auSettings['hero_subtitle'] ?? '' }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Navbar Links (comma-separated)</label>
                            <input type="text" name="theme_settings[aurora][nav_links_csv]" value="{{ $auSettings['nav_links_csv'] ?? 'Product, Pricing, Docs, Contact' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div class="flex items-end">
                            <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer text-xs font-bold text-slate-800 w-full">
                                <input type="checkbox" name="theme_settings[aurora][use_car_emblem]" value="1"
                                       {{ !empty($auSettings['use_car_emblem']) ? 'checked' : '' }}
                                       class="rounded border-slate-300 text-stone-900">
                                <span>Show White Line-Art Car Emblem in Navbar</span>
                            </label>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Sticky Save / Publish Bar --}}
            <div class="sticky bottom-4 bg-white/95 backdrop-blur-md rounded-2xl border border-slate-200 p-4 shadow-lg flex flex-wrap items-center justify-between gap-3">
                <span class="text-xs font-semibold text-slate-600">
                    Status: <strong class="text-slate-900">{{ $isActive ? 'Currently LIVE on your shop' : 'Unpublished Draft' }}</strong>
                </span>
                <div class="flex items-center gap-2.5">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-900 text-xs font-bold">
                        Save Draft
                    </button>
                    <button type="submit" name="publish_now" value="1" class="px-6 py-2.5 rounded-xl bg-stone-950 hover:bg-stone-800 text-white text-xs font-extrabold uppercase tracking-wider">
                        Save & Publish Live ↗
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-layouts.vendor>
