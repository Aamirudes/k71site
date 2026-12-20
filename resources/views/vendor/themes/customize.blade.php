@php
    $odSettings = $config['theme_settings']['odaline'] ?? app(\App\Services\Storefront\Themes\OdalineLookbookService::class)->getDefaultSettings();
    $auSettings = $config['theme_settings']['aurora'] ?? app(\App\Services\Storefront\Themes\AuroraThemeService::class)->getDefaultSettings();
    $scSettings = $config['theme_settings']['scarf'] ?? app(\App\Services\Storefront\Themes\ScarfThemeService::class)->getDefaultSettings();
    $tjSettings = $config['theme_settings']['thejealous'] ?? app(\App\Services\Storefront\Themes\TheJealousThemeService::class)->getDefaultSettings();
    $tgSettings = $config['theme_settings']['tech-galaxy'] ?? app(\App\Services\Storefront\Themes\TechGalaxyThemeService::class)->getDefaultSettings();
    $gsSettings = $config['theme_settings']['giftshop'] ?? app(\App\Services\Storefront\Themes\GiftShopThemeService::class)->getDefaultSettings();
    $lbSettings = $config['theme_settings']['libas'] ?? app(\App\Services\Storefront\Themes\LibasThemeService::class)->getDefaultSettings();
    $wfSettings = $config['theme_settings']['walfredo'] ?? app(\App\Services\Storefront\Themes\WalfredoThemeService::class)->getDefaultSettings();
    $ptSettings = $config['theme_settings']['patike'] ?? app(\App\Services\Storefront\Themes\PatikeThemeService::class)->getDefaultSettings();
    $infSettings = $config['theme_settings']['infinity'] ?? app(\App\Services\Storefront\Themes\InfinityThemeService::class)->getDefaultSettings();
    $amSettings = $config['theme_settings']['atelier-motion'] ?? app(\App\Services\Storefront\Themes\AtelierMotionThemeService::class)->getDefaultSettings();
    $smSettings = $config['theme_settings']['sole-motion'] ?? app(\App\Services\Storefront\Themes\SoleMotionThemeService::class)->getDefaultSettings();
    $odDemo = app(\App\Services\Storefront\Themes\OdalineLookbookService::class)->getDemoData();
    $odConfiguredLooks = is_array($odSettings['looks'] ?? null) ? $odSettings['looks'] : [];
    $nextTabPreviewUrl = app(\App\Services\Storefront\ThemeMarketplaceService::class)->buildSignedPreviewUrl($vendor, $themeId);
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
                <p class="text-xs text-slate-500 mt-0.5">Configure your storefront composition, media, and copy. Preview opens in a new tab using your real shop name and products.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ $nextTabPreviewUrl }}" target="_blank" rel="noopener"
                   class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-xs font-bold text-white transition">
                    👁 Live Preview ↗
                </a>
                <form method="POST" action="{{ route('vendor.themes.draft.reset', $themeId) }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold cursor-pointer">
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
                    <p>Upload transparent <strong>.webp</strong> or <strong>.png</strong> full-body photos (consistent 2:3 ratio) with the model’s feet near the bottom edge so all 8 figures align seamlessly in the fog queue. Tag your real products on any look below so shoppers add the worn pieces straight from that runway frame.</p>
                </div>

                {{-- 3. Looks 01–08 with Visual Click-to-Tag Product Tagger --}}
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-5">
                    <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">2. Configure Runway Queue & Tag Products (Looks 01–08)</h2>
                    <div class="space-y-5">
                        @for($i = 0; $i < 8; $i++)
                            @php
                                $demoL = $odDemo['looks'][$i] ?? [];
                                $savedL = $odConfiguredLooks[$i] ?? [];
                                $curImg = !empty($savedL['model_image']) ? $savedL['model_image'] : ($demoL['model_image'] ?? '/themes/odaline/demo/looks/look-01.webp');
                                $curTitle = $savedL['title'] ?? ($demoL['title'] ?? ('Look ' . ($i + 1)));
                                $curCaption = $savedL['caption'] ?? ($demoL['caption'] ?? '');
                                $curPids = array_map('strval', $savedL['product_ids'] ?? []);
                            @endphp
                            <div x-data="{ prodFilter: '', taggedCount: {{ count($curPids) }} }"
                                 class="rounded-2xl border border-slate-200 p-4 grid grid-cols-1 md:grid-cols-[104px_1fr] gap-4 items-start bg-slate-50/50">
                                <div class="w-26 aspect-[2/3] rounded-xl bg-[#F4EFE8] border border-slate-200 overflow-hidden flex items-end justify-center p-1">
                                    <img src="{{ $curImg }}" alt="Look {{ $i + 1 }}" class="max-h-full object-contain">
                                </div>
                                <div class="space-y-3 min-w-0">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full bg-stone-900 text-white text-[10px] font-black uppercase tracking-widest">
                                            LOOK {{ str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) }}
                                        </span>
                                        <span class="text-[11px] font-bold text-stone-700" x-text="taggedCount > 0 ? taggedCount + ' product(s) tagged' : 'Auto-rotating shop showcase'"></span>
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

                                    {{-- Interactive Visual Tagging Selector --}}
                                    <div class="pt-1 space-y-2">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <label class="text-[11px] font-bold text-slate-700">Click Products Worn in Look {{ str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) }}</label>
                                            @if($vendorProducts->count() > 6)
                                                <input type="search" x-model="prodFilter" placeholder="Filter products..."
                                                       class="px-2.5 py-1 rounded-lg border border-slate-200 text-[11px] bg-white w-44">
                                            @endif
                                        </div>

                                        @if($vendorProducts->isEmpty())
                                            <p class="text-[11px] text-slate-500">Add active products in <strong>My Products</strong> first to attach real garments to each look.</p>
                                        @else
                                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 max-h-52 overflow-y-auto p-1">
                                                @foreach($vendorProducts as $vp)
                                                    @php
                                                        $vImgPath = $vp->images?->first()?->path ?? null;
                                                        $vImg = $vImgPath ? (str_starts_with($vImgPath, 'http') || str_starts_with($vImgPath, '/') ? $vImgPath : asset('storage/' . $vImgPath)) : '/themes/odaline/demo/products/coat.webp';
                                                        $isChecked = in_array((string) $vp->id, $curPids, true);
                                                    @endphp
                                                    <label x-show="!prodFilter || @js(strtolower($vp->title)).includes(prodFilter.toLowerCase())"
                                                           x-data="{ checked: {{ $isChecked ? 'true' : 'false' }} }"
                                                           class="flex items-center gap-2.5 p-2 rounded-xl border cursor-pointer transition select-none"
                                                           :class="checked ? 'border-stone-900 bg-stone-900 text-white' : 'border-slate-200 bg-white text-slate-800 hover:border-slate-300'">
                                                        <input type="checkbox"
                                                               name="theme_settings[odaline][looks][{{ $i }}][product_ids][]"
                                                               value="{{ $vp->id }}"
                                                               x-model="checked"
                                                               @change="taggedCount += checked ? 1 : -1"
                                                               class="hidden">
                                                        <img src="{{ $vImg }}" alt="" class="w-9 h-10 rounded-lg object-cover shrink-0 bg-stone-100">
                                                        <div class="min-w-0 flex-1">
                                                            <div class="text-[11px] font-bold truncate">{{ $vp->title }}</div>
                                                            <div class="text-[10px] opacity-75">₹{{ number_format($vp->base_price / 100, 0) }}</div>
                                                        </div>
                                                        <span class="text-xs font-bold shrink-0" x-text="checked ? '✓' : '+'"></span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endfor
                    </div>
                </div>

            @elseif($themeId === 'aurora')
                {{-- Aurora Clothing Boutique Settings Form (Image or Animated GIF — No Video) --}}
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-5">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-extrabold text-slate-900">Aurora Clothing Boutique · Hero Image / Animated GIF & Copy</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Upload a high-resolution fashion photograph or looping animated GIF (JPG, PNG, WebP, GIF). Video MP4 backgrounds are intentionally disabled for crisp fashion framing.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-[150px_1fr] gap-5 items-center bg-stone-50 rounded-2xl p-4 border border-stone-200">
                        <div class="aspect-[3/4] rounded-xl overflow-hidden bg-stone-200 border border-stone-300">
                            <img src="{{ $auSettings['hero_bg_image'] ?? '/themes/odaline/demo/looks/look-01.webp' }}" alt="Hero Preview" class="w-full h-full object-cover">
                        </div>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Upload Hero Fashion Image or Animated GIF</label>
                                <input type="file" name="aurora_hero_file" accept=".jpg,.jpeg,.png,.webp,.gif"
                                       class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-stone-900 file:text-white file:text-xs file:font-bold">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Or Hero Image / GIF URL</label>
                                <input type="text" name="theme_settings[aurora][hero_bg_image]" value="{{ $auSettings['hero_bg_image'] ?? '/themes/odaline/demo/looks/look-01.webp' }}"
                                       class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-white">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Dark Veil Overlay Opacity ({{ (int) ($auSettings['hero_overlay_opacity'] ?? 28) }}%)</label>
                                <input type="range" min="10" max="75" name="theme_settings[aurora][hero_overlay_opacity]" value="{{ (int) ($auSettings['hero_overlay_opacity'] ?? 28) }}"
                                       class="w-full accent-stone-900">
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Top Announcement Ribbon</label>
                            <input type="text" name="theme_settings[aurora][announcement_bar]" value="{{ $auSettings['announcement_bar'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Collection Kicker</label>
                            <input type="text" name="theme_settings[aurora][hero_kicker]" value="{{ $auSettings['hero_kicker'] ?? 'AUTUMN / WINTER CAPSULE' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero CTA Label</label>
                            <input type="text" name="theme_settings[aurora][primary_cta_label]" value="{{ $auSettings['primary_cta_label'] ?? 'Shop New Arrivals' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Headline Line 1</label>
                            <input type="text" name="theme_settings[aurora][hero_title_line_1]" value="{{ $auSettings['hero_title_line_1'] ?? 'Tailored silhouettes' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Headline Line 2 (Italic Serif)</label>
                            <input type="text" name="theme_settings[aurora][hero_title_line_2]" value="{{ $auSettings['hero_title_line_2'] ?? 'for everyday ease.' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Boutique Accent Color</label>
                            <input type="color" name="theme_settings[aurora][accent_color]" value="{{ $auSettings['accent_color'] ?? '#5E4B3C' }}"
                                   class="h-11 w-24 p-1 rounded-xl border border-slate-200 cursor-pointer">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Material Story Heading</label>
                            <input type="text" name="theme_settings[aurora][editorial_heading]" value="{{ $auSettings['editorial_heading'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Hero Subheadline</label>
                        <textarea name="theme_settings[aurora][hero_subtitle]" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">{{ $auSettings['hero_subtitle'] ?? '' }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Material Story Description</label>
                        <textarea name="theme_settings[aurora][editorial_body]" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">{{ $auSettings['editorial_body'] ?? '' }}</textarea>
                    </div>
                </div>

            @elseif($themeId === 'scarf')
                {{-- Scarf Footwear Settings Form --}}
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-5">
                    <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">Scarf Footwear Showcase · Hero Sneaker & Orange Accent</h2>

                    <div class="grid grid-cols-1 md:grid-cols-[140px_1fr] gap-5 items-center bg-orange-50/50 rounded-2xl p-4 border border-orange-200">
                        <div class="aspect-square rounded-xl overflow-hidden bg-white border border-orange-100 flex items-center justify-center p-2">
                            <img src="{{ $scSettings['hero_shoe_image'] ?? '/themes/odaline/demo/products/loafer.webp' }}" alt="Footwear Hero" class="max-h-full object-contain">
                        </div>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Upload Hero Sneaker / Footwear Cutout (PNG/WebP/JPG)</label>
                                <input type="file" name="scarf_hero_file" accept=".jpg,.jpeg,.png,.webp"
                                       class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-[#F95B0F] file:text-white file:text-xs file:font-bold">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Or Footwear Image URL</label>
                                <input type="text" name="theme_settings[scarf][hero_shoe_image]" value="{{ $scSettings['hero_shoe_image'] ?? '' }}"
                                       class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-white">
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Social Proof Line</label>
                            <input type="text" name="theme_settings[scarf][trust_text]" value="{{ $scSettings['trust_text'] ?? 'Trusted by 750,000+ customers' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Primary Accent Color</label>
                            <input type="color" name="theme_settings[scarf][accent_color]" value="{{ $scSettings['accent_color'] ?? '#F95B0F' }}"
                                   class="h-11 w-24 p-1 rounded-xl border border-slate-200 cursor-pointer">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Headline Line 1</label>
                            <input type="text" name="theme_settings[scarf][hero_title_line_1]" value="{{ $scSettings['hero_title_line_1'] ?? 'Elegance In Every' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Headline Line 2</label>
                            <input type="text" name="theme_settings[scarf][hero_title_line_2]" value="{{ $scSettings['hero_title_line_2'] ?? 'Step. Aesthetics' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero CTA Label</label>
                            <input type="text" name="theme_settings[scarf][hero_cta_label]" value="{{ $scSettings['hero_cta_label'] ?? 'Shop Now' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Voucher Copy Code</label>
                            <input type="text" name="theme_settings[scarf][promo_code]" value="{{ $scSettings['promo_code'] ?? 'STEP10' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Promo Heading</label>
                            <input type="text" name="theme_settings[scarf][promo_heading]" value="{{ $scSettings['promo_heading'] ?? 'Big Promotion Grab Your Vouchers!' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Help Center Hours</label>
                            <input type="text" name="theme_settings[scarf][help_hours]" value="{{ $scSettings['help_hours'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Promo Subtext</label>
                        <input type="text" name="theme_settings[scarf][promo_subtext]" value="{{ $scSettings['promo_subtext'] ?? '' }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                    </div>
                </div>

            @elseif($themeId === 'thejealous')
                {{-- TheJealous 3D Atelier Settings Form --}}
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-5">
                    <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">TheJealous 3D Atelier · Valet Studio & Manifesto</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Navbar Subtitle Tag</label>
                            <input type="text" name="theme_settings[thejealous][subtitle_tag]" value="{{ $tjSettings['subtitle_tag'] ?? '3D ATELIER' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Default Lighting Mode</label>
                            <select name="theme_settings[thejealous][default_mode]" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white">
                                <option value="dark" {{ ($tjSettings['default_mode'] ?? 'dark') === 'dark' ? 'selected' : '' }}>Obsidian Dark (Default)</option>
                                <option value="light" {{ ($tjSettings['default_mode'] ?? 'dark') === 'light' ? 'selected' : '' }}>Architectural Chalk Light</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Archive Kicker</label>
                            <input type="text" name="theme_settings[thejealous][archive_kicker]" value="{{ $tjSettings['archive_kicker'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Archive Section Heading</label>
                            <input type="text" name="theme_settings[thejealous][archive_heading]" value="{{ $tjSettings['archive_heading'] ?? 'Available Pieces' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Manifesto Kicker</label>
                            <input type="text" name="theme_settings[thejealous][manifesto_kicker]" value="{{ $tjSettings['manifesto_kicker'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Manifesto Line 1</label>
                            <input type="text" name="theme_settings[thejealous][manifesto_heading_1]" value="{{ $tjSettings['manifesto_heading_1'] ?? 'Built for Presence.' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Manifesto Line 2</label>
                            <input type="text" name="theme_settings[thejealous][manifesto_heading_2]" value="{{ $tjSettings['manifesto_heading_2'] ?? 'Zero Distraction.' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Manifesto Body Copy</label>
                        <textarea name="theme_settings[thejealous][manifesto_body]" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">{{ $tjSettings['manifesto_body'] ?? '' }}</textarea>
                    </div>
                </div>

            @elseif($themeId === 'tech-galaxy')
                {{-- Tech Galaxy 3D Universe Settings Form --}}
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-5">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-extrabold text-slate-900">Tech Galaxy · 3D Universe Hero & Motion Settings</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Customize your orbital universe accent, lighting mood, animation intensity, hero copy, and 3-beat product story.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Eyebrow Label</label>
                            <input type="text" name="theme_settings[tech-galaxy][eyebrow]" value="{{ $tgSettings['eyebrow'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Default Appearance</label>
                            <select name="theme_settings[tech-galaxy][default_mode]" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white">
                                <option value="dark" {{ ($tgSettings['default_mode'] ?? 'dark') === 'dark' ? 'selected' : '' }}>Obsidian Dark (Default)</option>
                                <option value="light" {{ ($tgSettings['default_mode'] ?? 'dark') === 'light' ? 'selected' : '' }}>Studio Light</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Headline</label>
                            <input type="text" name="theme_settings[tech-galaxy][hero_headline]" value="{{ $tgSettings['hero_headline'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Animation Intensity</label>
                            <select name="theme_settings[tech-galaxy][animation_intensity]" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white">
                                <option value="cinematic" {{ ($tgSettings['animation_intensity'] ?? 'cinematic') === 'cinematic' ? 'selected' : '' }}>Cinematic (Full Orbit + Scroll)</option>
                                <option value="subtle" {{ ($tgSettings['animation_intensity'] ?? 'cinematic') === 'subtle' ? 'selected' : '' }}>Subtle (Calmer Transitions)</option>
                                <option value="minimal" {{ ($tgSettings['animation_intensity'] ?? 'cinematic') === 'minimal' ? 'selected' : '' }}>Minimal (Reduced Parallax)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Accent Color (Electric Violet Default)</label>
                            <input type="color" name="theme_settings[tech-galaxy][accent_color]" value="{{ $tgSettings['accent_color'] ?? '#8B5CF6' }}"
                                   class="h-11 w-24 p-1 rounded-xl border border-slate-200 cursor-pointer">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Product Override Image (Optional)</label>
                            <input type="file" name="tech_galaxy_hero_file" accept=".jpg,.jpeg,.png,.webp"
                                   class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-slate-900 file:text-white file:text-xs file:font-bold">
                            <input type="hidden" name="theme_settings[tech-galaxy][hero_image]" value="{{ $tgSettings['hero_image'] ?? '' }}">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Primary CTA Label</label>
                            <input type="text" name="theme_settings[tech-galaxy][hero_cta_primary]" value="{{ $tgSettings['hero_cta_primary'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Secondary CTA Label</label>
                            <input type="text" name="theme_settings[tech-galaxy][hero_cta_secondary]" value="{{ $tgSettings['hero_cta_secondary'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Hero Subheadline</label>
                        <textarea name="theme_settings[tech-galaxy][hero_subheadline]" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">{{ $tgSettings['hero_subheadline'] ?? '' }}</textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Story Heading</label>
                            <input type="text" name="theme_settings[tech-galaxy][story_heading]" value="{{ $tgSettings['story_heading'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Final Call-To-Action Headline</label>
                            <input type="text" name="theme_settings[tech-galaxy][final_headline]" value="{{ $tgSettings['final_headline'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Stage 01 Title</label>
                            <input type="text" name="theme_settings[tech-galaxy][story_point_1_title]" value="{{ $tgSettings['story_point_1_title'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Stage 01 Copy</label>
                            <input type="text" name="theme_settings[tech-galaxy][story_point_1_body]" value="{{ $tgSettings['story_point_1_body'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Stage 02 Title</label>
                            <input type="text" name="theme_settings[tech-galaxy][story_point_2_title]" value="{{ $tgSettings['story_point_2_title'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Stage 02 Copy</label>
                            <input type="text" name="theme_settings[tech-galaxy][story_point_2_body]" value="{{ $tgSettings['story_point_2_body'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Stage 03 Title</label>
                            <input type="text" name="theme_settings[tech-galaxy][story_point_3_title]" value="{{ $tgSettings['story_point_3_title'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Stage 03 Copy</label>
                            <input type="text" name="theme_settings[tech-galaxy][story_point_3_body]" value="{{ $tgSettings['story_point_3_body'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                    </div>
                </div>

            @elseif($themeId === 'giftshop')
                {{-- GiftBox Lavender Gift Shop Settings Form --}}
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-5">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-extrabold text-slate-900">GiftBox Lavender · Gift Shop Banner, Colors & Personalization</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Customize your purple/lavender storefront identity, viral section titles, WhatsApp shortcut, and PDP personalization field.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Line 1</label>
                            <input type="text" name="theme_settings[giftshop][hero_heading_1]" value="{{ $gsSettings['hero_heading_1'] ?? 'Personalised' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Pill Line 2</label>
                            <input type="text" name="theme_settings[giftshop][hero_heading_2]" value="{{ $gsSettings['hero_heading_2'] ?? 'Specially for You!' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Upload Hero Gift Banner (Optional)</label>
                            <input type="file" name="giftshop_hero_file" accept=".jpg,.jpeg,.png,.webp"
                                   class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-[#5B2C91] file:text-white file:text-xs file:font-bold">
                            <input type="hidden" name="theme_settings[giftshop][hero_banner_image]" value="{{ $gsSettings['hero_banner_image'] ?? '' }}">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Search Bar Placeholder</label>
                            <input type="text" name="theme_settings[giftshop][search_placeholder]" value="{{ $gsSettings['search_placeholder'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Primary Purple Color</label>
                            <input type="color" name="theme_settings[giftshop][primary_purple]" value="{{ $gsSettings['primary_purple'] ?? '#5B2C91' }}"
                                   class="h-11 w-24 p-1 rounded-xl border border-slate-200 cursor-pointer">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Berry CTA Accent Color</label>
                            <input type="color" name="theme_settings[giftshop][accent_berry]" value="{{ $gsSettings['accent_berry'] ?? '#B3365B' }}"
                                   class="h-11 w-24 p-1 rounded-xl border border-slate-200 cursor-pointer">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Viral Section Heading</label>
                            <input type="text" name="theme_settings[giftshop][viral_heading]" value="{{ $gsSettings['viral_heading'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Top Selling Heading</label>
                            <input type="text" name="theme_settings[giftshop][top_selling_heading]" value="{{ $gsSettings['top_selling_heading'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">WhatsApp Floating Button (optional)</label>
                            <input type="text" name="theme_settings[giftshop][whatsapp_number]" value="{{ $gsSettings['whatsapp_number'] ?? '' }}" placeholder="919876543210"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">PDP Personalization Label</label>
                            <input type="text" name="theme_settings[giftshop][personalization_label]" value="{{ $gsSettings['personalization_label'] ?? '✨ NAME ON BOX' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                    </div>

                    <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer text-xs font-bold text-slate-800 w-fit">
                        <input type="checkbox" name="theme_settings[giftshop][show_gift_addons]" value="1"
                               {{ !empty($gsSettings['show_gift_addons']) ? 'checked' : '' }}
                               class="rounded border-slate-300 text-purple-900">
                        <span>Show Optional Gift Wrap & Message Card Checkboxes on PDP</span>
                    </label>
                </div>

            @elseif($themeId === 'libas')
                {{-- Libas Plum Ethnic Fashion Settings Form --}}
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-5">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-extrabold text-slate-900">Libas Plum · Flash Sale, Campaign Banner & Colors</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Customize your plum countdown bar, hero sale badge, coupon ticker, and blush pink footer colors.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Flash Sale Bar Text</label>
                            <input type="text" name="theme_settings[libas][flash_bar_text]" value="{{ $lbSettings['flash_bar_text'] ?? 'Flash Sale Ends In' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Badge Kicker</label>
                            <input type="text" name="theme_settings[libas][hero_badge]" value="{{ $lbSettings['hero_badge'] ?? 'END OF SEASON' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Headline</label>
                            <input type="text" name="theme_settings[libas][hero_headline]" value="{{ $lbSettings['hero_headline'] ?? 'SALE' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Discount Text</label>
                            <input type="text" name="theme_settings[libas][hero_discount]" value="{{ $lbSettings['hero_discount'] ?? 'UP TO 70% OFF' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Upload Hero Campaign Banner (Optional)</label>
                            <input type="file" name="libas_hero_file" accept=".jpg,.jpeg,.png,.webp"
                                   class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-[#71006A] file:text-white file:text-xs file:font-bold">
                            <input type="hidden" name="theme_settings[libas][hero_banner_image]" value="{{ $lbSettings['hero_banner_image'] ?? '' }}">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero CTA Button</label>
                            <input type="text" name="theme_settings[libas][hero_cta]" value="{{ $lbSettings['hero_cta'] ?? 'SHOP NOW' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Coupon Ticker 1</label>
                            <input type="text" name="theme_settings[libas][coupon_strip_1]" value="{{ $lbSettings['coupon_strip_1'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Coupon Ticker 2</label>
                            <input type="text" name="theme_settings[libas][coupon_strip_2]" value="{{ $lbSettings['coupon_strip_2'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Primary Plum Color</label>
                            <input type="color" name="theme_settings[libas][primary_plum]" value="{{ $lbSettings['primary_plum'] ?? '#71006A' }}"
                                   class="h-11 w-24 p-1 rounded-xl border border-slate-200 cursor-pointer">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Footer Blush Pink Color</label>
                            <input type="color" name="theme_settings[libas][footer_blush]" value="{{ $lbSettings['footer_blush'] ?? '#F9CDD4' }}"
                                   class="h-11 w-24 p-1 rounded-xl border border-slate-200 cursor-pointer">
                        </div>
                    </div>

                    <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer text-xs font-bold text-slate-800 w-fit">
                        <input type="checkbox" name="theme_settings[libas][flash_bar_enabled]" value="1"
                               {{ !empty($lbSettings['flash_bar_enabled']) ? 'checked' : '' }}
                               class="rounded border-slate-300 text-purple-900">
                        <span>Show Sticky Flash Sale Countdown Bar</span>
                    </label>
                </div>

            @elseif($themeId === 'walfredo')
                {{-- Walfredo Cloud Comic Pop Footwear Full Customizer --}}
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-5">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-extrabold text-slate-900">Walfredo Cloud · Full Footwear Theme Customizer</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Customize hero artwork, comic headlines, all 4 theme colors, sky-blue size band, craftsmanship story card, trust cards, and footer.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Script Kicker</label>
                            <input type="text" name="theme_settings[walfredo][hero_kicker]" value="{{ $wfSettings['hero_kicker'] ?? 'Street-inspired' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Headline Line 1</label>
                            <input type="text" name="theme_settings[walfredo][hero_line_1]" value="{{ $wfSettings['hero_line_1'] ?? 'HAND-CRAFTED' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Giant Pop Word</label>
                            <input type="text" name="theme_settings[walfredo][hero_pop_word]" value="{{ $wfSettings['hero_pop_word'] ?? 'KICKS' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Upload Hero Artwork (JPG/PNG/WebP/GIF)</label>
                            <input type="file" name="walfredo_hero_file" accept=".jpg,.jpeg,.png,.webp,.gif"
                                   class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-[#FF5A4A] file:text-white file:text-xs file:font-bold">
                            <input type="hidden" name="theme_settings[walfredo][hero_artwork_image]" value="{{ $wfSettings['hero_artwork_image'] ?? '' }}">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Subtitle</label>
                            <input type="text" name="theme_settings[walfredo][hero_subtitle]" value="{{ $wfSettings['hero_subtitle'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Primary CTA Button</label>
                            <input type="text" name="theme_settings[walfredo][hero_cta_primary]" value="{{ $wfSettings['hero_cta_primary'] ?? 'Shop the drops' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Secondary CTA Button</label>
                            <input type="text" name="theme_settings[walfredo][hero_cta_secondary]" value="{{ $wfSettings['hero_cta_secondary'] ?? 'Explore sizes' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-2 border-t border-slate-100">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Coral Pop Accent</label>
                            <input type="color" name="theme_settings[walfredo][accent_coral]" value="{{ $wfSettings['accent_coral'] ?? '#FF5A4A' }}"
                                   class="h-11 w-full p-1 rounded-xl border border-slate-200 cursor-pointer">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Marigold Highlight</label>
                            <input type="color" name="theme_settings[walfredo][accent_yellow]" value="{{ $wfSettings['accent_yellow'] ?? '#FDC902' }}"
                                   class="h-11 w-full p-1 rounded-xl border border-slate-200 cursor-pointer">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Starry Night BG</label>
                            <input type="color" name="theme_settings[walfredo][night_bg]" value="{{ $wfSettings['night_bg'] ?? '#080E28' }}"
                                   class="h-11 w-full p-1 rounded-xl border border-slate-200 cursor-pointer">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Sky Band Color</label>
                            <input type="color" name="theme_settings[walfredo][sky_band]" value="{{ $wfSettings['sky_band'] ?? '#AEE5F6' }}"
                                   class="h-11 w-full p-1 rounded-xl border border-slate-200 cursor-pointer">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Sky Band Heading</label>
                            <input type="text" name="theme_settings[walfredo][sky_heading]" value="{{ $wfSettings['sky_heading'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Story Card Heading</label>
                            <input type="text" name="theme_settings[walfredo][story_heading]" value="{{ $wfSettings['story_heading'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Story Signature Text</label>
                            <input type="text" name="theme_settings[walfredo][story_signature]" value="{{ $wfSettings['story_signature'] ?? '' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Instagram Handle</label>
                            <input type="text" name="theme_settings[walfredo][instagram_handle]" value="{{ $wfSettings['instagram_handle'] ?? '@k71footwear' }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Story Body Copy</label>
                            <textarea name="theme_settings[walfredo][story_body]" rows="2"
                                      class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">{{ $wfSettings['story_body'] ?? '' }}</textarea>
                        </div>
                    </div>
                </div>

            @elseif($themeId === 'patike')
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-5">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-extrabold text-slate-900">Patike Atelier · Cloud Hero, Bezel & Leather Accents</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Customize your Swiss rounded-bezel cloud hero, amber leather accent, midnight navy footer, and atelier craft story.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Eyebrow Label</label>
                            <input type="text" name="theme_settings[patike][eyebrow]" value="{{ $ptSettings['eyebrow'] ?? '' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Headline</label>
                            <input type="text" name="theme_settings[patike][hero_headline]" value="{{ $ptSettings['hero_headline'] ?? '' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Subtitle</label>
                            <input type="text" name="theme_settings[patike][hero_sub]" value="{{ $ptSettings['hero_sub'] ?? '' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Upload Optional Hero Photo</label>
                            <input type="file" name="patike_hero_file" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-slate-600">
                            <input type="hidden" name="theme_settings[patike][hero_bg_image]" value="{{ $ptSettings['hero_bg_image'] ?? '' }}">
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <div><label class="block text-[11px] font-bold mb-1">Amber</label><input type="color" name="theme_settings[patike][accent_amber]" value="{{ $ptSettings['accent_amber'] ?? '#E3A06A' }}" class="h-10 w-full rounded-lg border"></div>
                            <div><label class="block text-[11px] font-bold mb-1">Navy</label><input type="color" name="theme_settings[patike][navy_color]" value="{{ $ptSettings['navy_color'] ?? '#071C47' }}" class="h-10 w-full rounded-lg border"></div>
                            <div><label class="block text-[11px] font-bold mb-1">Bezel</label><input type="color" name="theme_settings[patike][bezel_color]" value="{{ $ptSettings['bezel_color'] ?? '#1C1A17' }}" class="h-10 w-full rounded-lg border"></div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Atelier Craft Heading</label>
                            <input type="text" name="theme_settings[patike][atelier_heading]" value="{{ $ptSettings['atelier_heading'] ?? '' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                    </div>
                </div>

            @elseif($themeId === 'infinity')
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-5">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-extrabold text-slate-900">Infinity Court · Performance Lab Hero & Colors</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Customize your court spotlight hero, terracotta HUD accent, monumental headlines, and flagship photo.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Brand Symbol Mark</label>
                            <input type="text" name="theme_settings[infinity][hero_brand_mark]" value="{{ $infSettings['hero_brand_mark'] ?? '∞' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Tagline Pulse</label>
                            <input type="text" name="theme_settings[infinity][hero_tagline]" value="{{ $infSettings['hero_tagline'] ?? 'DETAILS WIN GAMES.' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Statement</label>
                            <input type="text" name="theme_settings[infinity][hero_statement]" value="{{ $infSettings['hero_statement'] ?? '' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Upload Flagship Court Photo</label>
                            <input type="file" name="infinity_hero_file" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-slate-600">
                            <input type="hidden" name="theme_settings[infinity][hero_image]" value="{{ $infSettings['hero_image'] ?? '' }}">
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <div><label class="block text-[11px] font-bold mb-1">Terracotta</label><input type="color" name="theme_settings[infinity][accent_terracotta]" value="{{ $infSettings['accent_terracotta'] ?? '#C15A37' }}" class="h-10 w-full rounded-lg border"></div>
                            <div><label class="block text-[11px] font-bold mb-1">Court BG</label><input type="color" name="theme_settings[infinity][court_bg]" value="{{ $infSettings['court_bg'] ?? '#0B0A08' }}" class="h-10 w-full rounded-lg border"></div>
                            <div><label class="block text-[11px] font-bold mb-1">Cream Ink</label><input type="color" name="theme_settings[infinity][cream_ink]" value="{{ $infSettings['cream_ink'] ?? '#F6EFE3' }}" class="h-10 w-full rounded-lg border"></div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Banner Line 1</label>
                            <input type="text" name="theme_settings[infinity][banner_line_1]" value="{{ $infSettings['banner_line_1'] ?? 'NOW AVAILABLE' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Banner Line 2</label>
                            <input type="text" name="theme_settings[infinity][banner_line_2]" value="{{ $infSettings['banner_line_2'] ?? 'FOR YOUR CREW' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                    </div>
                </div>

            @elseif($themeId === 'atelier-motion')
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-5">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-extrabold text-slate-900">Atelier Motion · 3D Runway Cover, Campaign &amp; Appearance</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Configure your editorial fashion campaign imagery, headlines, oxblood accent, light/espresso appearance, and 3D/GSAP motion intensity.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Eyebrow Label</label>
                            <input type="text" name="theme_settings[atelier-motion][eyebrow]" value="{{ $amSettings['eyebrow'] ?? 'COLLECTION 02 · IN MOTION' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Headline</label>
                            <input type="text" name="theme_settings[atelier-motion][hero_headline]" value="{{ $amSettings['hero_headline'] ?? 'DRESSED IN MOTION.' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Subtitle</label>
                            <input type="text" name="theme_settings[atelier-motion][hero_subtitle]" value="{{ $amSettings['hero_subtitle'] ?? '' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Upload Hero Cover Photo</label>
                            <input type="file" name="atelier_motion_hero_file" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-slate-600">
                            <input type="hidden" name="theme_settings[atelier-motion][hero_image]" value="{{ $amSettings['hero_image'] ?? '' }}">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Upload Campaign Spread Photo</label>
                            <input type="file" name="atelier_motion_campaign_file" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-slate-600">
                            <input type="hidden" name="theme_settings[atelier-motion][campaign_image]" value="{{ $amSettings['campaign_image'] ?? '' }}">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Runway Scene Title</label>
                            <input type="text" name="theme_settings[atelier-motion][runway_title]" value="{{ $amSettings['runway_title'] ?? 'THE SILHOUETTE STUDY' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Final Editorial Headline</label>
                            <input type="text" name="theme_settings[atelier-motion][final_headline]" value="{{ $amSettings['final_headline'] ?? 'MAKE EVERY ENTRANCE YOURS.' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Oxblood Accent Color</label>
                            <input type="color" name="theme_settings[atelier-motion][accent_oxblood]" value="{{ $amSettings['accent_oxblood'] ?? '#6E1F2A' }}" class="h-11 w-24 p-1 rounded-xl border border-slate-200 cursor-pointer">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Default Mode</label>
                                <select name="theme_settings[atelier-motion][default_mode]" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm">
                                    <option value="light" {{ ($amSettings['default_mode'] ?? 'light') === 'light' ? 'selected' : '' }}>Ivory (Light)</option>
                                    <option value="dark" {{ ($amSettings['default_mode'] ?? 'light') === 'dark' ? 'selected' : '' }}>Espresso (Dark)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Motion Intensity</label>
                                <select name="theme_settings[atelier-motion][animation_intensity]" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm">
                                    <option value="cinematic" {{ ($amSettings['animation_intensity'] ?? 'cinematic') === 'cinematic' ? 'selected' : '' }}>Cinematic</option>
                                    <option value="subtle" {{ ($amSettings['animation_intensity'] ?? 'cinematic') === 'subtle' ? 'selected' : '' }}>Subtle</option>
                                    <option value="minimal" {{ ($amSettings['animation_intensity'] ?? 'cinematic') === 'minimal' ? 'selected' : '' }}>Minimal (No 3D)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

            @elseif($themeId === 'sole-motion')
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-5">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-extrabold text-slate-900">Sole Motion · 3D Footwear Lab &amp; Stage Controls</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Configure your hero sneaker photo, lab headlines, electric lime accent, and 3D plinth/tread motion intensity.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Eyebrow Label</label>
                            <input type="text" name="theme_settings[sole-motion][eyebrow]" value="{{ $smSettings['eyebrow'] ?? 'LAB 03 · FOOTWEAR EXHIBITION' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Headline</label>
                            <input type="text" name="theme_settings[sole-motion][hero_headline]" value="{{ $smSettings['hero_headline'] ?? 'BUILT TO MOVE.' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Subtitle</label>
                            <input type="text" name="theme_settings[sole-motion][hero_subtitle]" value="{{ $smSettings['hero_subtitle'] ?? 'Discover your next step.' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Upload Featured Hero Shoe Photo</label>
                            <input type="file" name="sole_motion_hero_file" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-slate-600">
                            <input type="hidden" name="theme_settings[sole-motion][hero_image]" value="{{ $smSettings['hero_image'] ?? '' }}">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Sole Lab Headline</label>
                            <input type="text" name="theme_settings[sole-motion][sole_lab_headline]" value="{{ $smSettings['sole_lab_headline'] ?? 'THE SOLE LAB.' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Final Step Headline</label>
                            <input type="text" name="theme_settings[sole-motion][final_headline]" value="{{ $smSettings['final_headline'] ?? 'MAKE EVERY STEP COUNT.' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Electric Accent Color</label>
                            <input type="color" name="theme_settings[sole-motion][accent_lime]" value="{{ $smSettings['accent_lime'] ?? '#D4FF2B' }}" class="h-11 w-24 p-1 rounded-xl border border-slate-200 cursor-pointer">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">3D Motion Intensity</label>
                            <select name="theme_settings[sole-motion][animation_intensity]" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm">
                                <option value="cinematic" {{ ($smSettings['animation_intensity'] ?? 'cinematic') === 'cinematic' ? 'selected' : '' }}>Cinematic</option>
                                <option value="subtle" {{ ($smSettings['animation_intensity'] ?? 'cinematic') === 'subtle' ? 'selected' : '' }}>Subtle</option>
                                <option value="minimal" {{ ($smSettings['animation_intensity'] ?? 'cinematic') === 'minimal' ? 'selected' : '' }}>Minimal (No 3D)</option>
                            </select>
                        </div>
                    </div>
                </div>

            @else
                @php
                    $k3dManifest = app(\App\Services\Storefront\ThemeMarketplaceRegistry::class)->getManifest($themeId) ?? [];
                    $k3dSaved = $config['theme_settings'][$themeId] ?? [];
                    $k3dDefAccent = $k3dManifest['design_tokens']['accent'] ?? '#D4AF37';
                @endphp
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-5">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-extrabold text-slate-900">{{ $k3dManifest['name'] ?? $themeId }} · 3D Studio Customizer</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Customize your hero headline, featured image, accent color, and Three.js 3D motion intensity.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Eyebrow Label</label>
                            <input type="text" name="theme_settings[{{ $themeId }}][eyebrow]" value="{{ $k3dSaved['eyebrow'] ?? ($k3dManifest['eyebrow'] ?? 'FLAGSHIP 3D') }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Headline</label>
                            <input type="text" name="theme_settings[{{ $themeId }}][hero_headline]" value="{{ $k3dSaved['hero_headline'] ?? ($k3dManifest['hero_headline'] ?? '') }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero Subtitle</label>
                            <input type="text" name="theme_settings[{{ $themeId }}][hero_subtitle]" value="{{ $k3dSaved['hero_subtitle'] ?? ($k3dManifest['tagline'] ?? '') }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Hero CTA Button</label>
                            <input type="text" name="theme_settings[{{ $themeId }}][hero_cta]" value="{{ $k3dSaved['hero_cta'] ?? ($k3dManifest['hero_cta'] ?? 'EXPLORE') }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Upload Featured Hero Photo</label>
                            <input type="file" name="studio_hero_file" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-slate-600">
                            <input type="hidden" name="theme_settings[{{ $themeId }}][hero_image]" value="{{ $k3dSaved['hero_image'] ?? '' }}">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Accent Color</label>
                            <input type="color" name="theme_settings[{{ $themeId }}][accent_color]" value="{{ $k3dSaved['accent_color'] ?? $k3dDefAccent }}" class="h-11 w-24 p-1 rounded-xl border border-slate-200 cursor-pointer">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">3D Motion Intensity</label>
                            <select name="theme_settings[{{ $themeId }}][animation_intensity]" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm">
                                <option value="cinematic" {{ ($k3dSaved['animation_intensity'] ?? 'cinematic') === 'cinematic' ? 'selected' : '' }}>Cinematic</option>
                                <option value="subtle" {{ ($k3dSaved['animation_intensity'] ?? 'cinematic') === 'subtle' ? 'selected' : '' }}>Subtle</option>
                                <option value="minimal" {{ ($k3dSaved['animation_intensity'] ?? 'cinematic') === 'minimal' ? 'selected' : '' }}>Minimal (No 3D)</option>
                            </select>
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
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-900 text-xs font-bold cursor-pointer">
                        Save Draft
                    </button>
                    <button type="submit" name="publish_now" value="1" class="px-6 py-2.5 rounded-xl bg-stone-950 hover:bg-stone-800 text-white text-xs font-extrabold uppercase tracking-wider cursor-pointer">
                        Save & Publish Live ↗
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-layouts.vendor>
