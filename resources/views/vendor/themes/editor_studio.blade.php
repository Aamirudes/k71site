<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Edit {{ $theme->name }} — K71 Theme Studio</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#0e0e11] text-white h-screen overflow-hidden flex flex-col font-sans">
    {{-- Top Editor Toolbar --}}
    <header class="h-14 shrink-0 bg-[#141418] border-b border-white/10 px-3 sm:px-4 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <a href="{{ route('vendor.themes.index') }}" class="px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-bold shrink-0">← Back</a>
            <div class="min-w-0">
                <div class="text-xs sm:text-sm font-extrabold truncate">{{ $theme->name }}</div>
                <div id="ed-status" class="text-[10px] text-emerald-400 font-semibold">Original HTML preserved · Autosave active</div>
            </div>
        </div>

        <div class="hidden md:flex items-center gap-1 bg-white/5 p-1 rounded-full border border-white/10">
            <button type="button" onclick="setEdVp('100%', this)" class="ed-vp px-3 py-1 rounded-full text-[11px] font-bold bg-white text-black">Desktop</button>
            <button type="button" onclick="setEdVp('768px', this)" class="ed-vp px-3 py-1 rounded-full text-[11px] font-bold text-stone-300">Tablet</button>
            <button type="button" onclick="setEdVp('390px', this)" class="ed-vp px-3 py-1 rounded-full text-[11px] font-bold text-stone-300">Mobile</button>
        </div>

        <div class="flex items-center gap-1.5 shrink-0">
            <button type="button" onclick="edUndo()" class="hidden sm:inline-flex px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-bold" title="Undo">↩</button>
            <button type="button" onclick="edRedo()" class="hidden sm:inline-flex px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-bold" title="Redo">↪</button>
            <button type="button" onclick="edSaveDraft()" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-bold">Save</button>
            <form method="POST" action="{{ route('vendor.themes.publish', $themeId) }}" class="inline">
                @csrf
                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-black text-xs font-extrabold">Publish</button>
            </form>
        </div>
    </header>

    @if(session('success'))
        <div class="bg-emerald-500 text-black text-xs font-bold text-center py-1.5 px-4">{{ session('success') }}</div>
    @endif

    {{-- 3-Pane Desktop Studio / Mobile Preview + Slide-Up Controls --}}
    <div class="flex-1 min-h-0 flex relative">
        {{-- Left Sidebar: Sections --}}
        <aside class="hidden lg:flex w-56 shrink-0 flex-col bg-[#141418] border-r border-white/10 p-3 space-y-1 overflow-y-auto">
            <div class="text-[10px] font-bold uppercase tracking-widest text-stone-500 px-2 pb-1">Customize</div>
            @foreach($schema['sections'] ?? [] as $idx => $sec)
                <button type="button" onclick="showSec('{{ $sec['key'] }}')"
                        class="ed-nav text-left px-3 py-2 rounded-xl text-xs font-bold {{ $idx === 0 ? 'bg-white text-black' : 'text-stone-300 hover:bg-white/10' }}"
                        data-sec="{{ $sec['key'] }}">
                    {{ $sec['label'] }}
                </button>
            @endforeach

            <div class="pt-4 mt-4 border-t border-white/10 space-y-1">
                <a href="{{ route('vendor.themes.preview_frame', ['themeId' => $themeId, 'mode' => 'live']) }}" target="_blank" class="block px-3 py-2 rounded-xl text-xs font-bold text-stone-300 hover:bg-white/10">Fullscreen Preview ↗</a>
                <a href="{{ route('vendor.themes.cms.portfolio') }}" target="_blank" class="block px-3 py-2 rounded-xl text-xs font-bold text-stone-300 hover:bg-white/10">Portfolio Projects ↗</a>
                <a href="{{ route('vendor.themes.cms.business') }}" target="_blank" class="block px-3 py-2 rounded-xl text-xs font-bold text-stone-300 hover:bg-white/10">Services & Team ↗</a>
            </div>

            @if($revisions->isNotEmpty())
                <div class="pt-4 mt-4 border-t border-white/10 space-y-1.5">
                    <div class="text-[10px] font-bold uppercase tracking-widest text-stone-500 px-2">Revisions</div>
                    @foreach($revisions->take(5) as $rev)
                        <form method="POST" action="{{ route('vendor.themes.revisions.restore', [$themeId, $rev->id]) }}">
                            @csrf
                            <button type="submit" class="w-full text-left px-2.5 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 text-[10px] text-stone-300">
                                <div class="font-bold text-white truncate">{{ $rev->summary ?: 'Snapshot' }}</div>
                                <div>{{ $rev->created_at?->format('d M, H:i') }} · Restore</div>
                            </button>
                        </form>
                    @endforeach
                </div>
            @endif
        </aside>

        {{-- Center Live Preview Stage (100% Original HTML Theme) --}}
        <main class="flex-1 min-w-0 bg-[#1b1b20] flex justify-center overflow-auto p-2 sm:p-4 pb-16 lg:pb-4">
            <iframe id="ed-iframe"
                    src="{{ route('vendor.themes.preview_frame', ['themeId' => $themeId, 'mode' => 'live']) }}"
                    title="Live Theme Preview"
                    sandbox="allow-scripts allow-forms allow-popups"
                    style="width:100%;height:100%;border:0;background:#fff;border-radius:14px;transition:width .25s ease;"></iframe>
        </main>

        {{-- Right Inspector Panel --}}
        <aside id="ed-panel" class="hidden lg:block w-80 xl:w-96 shrink-0 bg-[#141418] border-l border-white/10 p-4 overflow-y-auto">
            <div class="flex items-center justify-between lg:hidden mb-3">
                <span class="text-xs font-extrabold uppercase tracking-wider">Customize Theme</span>
                <button type="button" onclick="toggleMobEd(false)" class="px-2.5 py-1 rounded-lg bg-white/10 text-xs">Close</button>
            </div>

            <form id="ed-form" method="POST" action="{{ route('vendor.themes.draft.save', $themeId) }}" class="space-y-5">
                @csrf
                <input type="hidden" name="tagged_products" id="ed-tagged-json" value='@json($configData["tagged_products"] ?? [])'>
                <input type="hidden" name="text_replacements" id="ed-swaps-json" value='@json($configData["text_replacements"] ?? [])'>

                @foreach($schema['sections'] ?? [] as $idx => $sec)
                    <div class="ed-sec space-y-3 {{ $idx === 0 ? '' : 'lg:hidden' }}" data-sec-panel="{{ $sec['key'] }}">
                        <h2 class="text-xs font-extrabold uppercase tracking-widest text-stone-400">{{ $sec['label'] }}</h2>

                        @if($sec['key'] === 'tagged_products_sec')
                            <p class="text-[11px] text-stone-400 leading-relaxed">Tag your real K71 products and give each one a custom badge (e.g. <strong class="text-white">NEW</strong>, <strong class="text-white">DROP 01</strong>, <strong class="text-white">BESTSELLER</strong>). They appear first inside your live Shop Drawer.</p>
                            <input type="search" id="ed-prod-filter" placeholder="Search your products…" class="w-full px-3 py-2 rounded-xl bg-white/5 border border-white/15 text-xs text-white">
                            <div id="ed-tagged-list" class="space-y-2"></div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-stone-500 pt-2">Your Active Catalog</div>
                            <div id="ed-catalog-list" class="space-y-1.5 max-h-72 overflow-y-auto pr-1"></div>
                        @elseif($sec['key'] === 'text_swaps_sec')
                            <p class="text-[11px] text-stone-400 leading-relaxed">
                                Replace any word or phrase inside the original HTML theme while keeping the exact design, fonts &amp; 3D animations.
                                @if(!empty($originalBrandToken))
                                    Original brand wordmark: <strong class="text-emerald-400">{{ $originalBrandToken }}</strong>
                                @endif
                            </p>
                            <div id="ed-swaps-list" class="space-y-2"></div>
                            <button type="button" onclick="addSwapRow('','')" class="w-full py-2 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold">+ Add Text Replacement</button>
                        @else
                            @foreach($sec['fields'] as $f)
                                @php
                                    $fk = $f['key'];
                                    $fv = $configData[$fk] ?? '';
                                @endphp
                                <div>
                                    <label class="block text-[11px] font-bold text-stone-300 mb-1">{{ $f['label'] }}</label>
                                    @if($f['type'] === 'image_upload')
                                        <div class="space-y-2">
                                            <div class="flex gap-2 items-center">
                                                <input type="text" name="{{ $fk }}" id="inp-{{ $fk }}" value="{{ $fv }}" placeholder="https://… or upload below" class="ed-inp flex-1 min-w-0 px-3 py-2 rounded-xl bg-white/5 border border-white/15 text-xs text-white">
                                                <button type="button" onclick="clearImgField('{{ $fk }}')" class="px-2.5 py-2 rounded-xl bg-white/10 hover:bg-rose-500/30 text-xs" title="Remove">✕</button>
                                            </div>
                                            <label class="flex items-center justify-center gap-2 px-3 py-2 rounded-xl border border-dashed border-white/25 bg-white/5 hover:bg-white/10 text-[11px] font-bold text-emerald-300 cursor-pointer">
                                                <span>↑ Upload {{ $fk === 'logo_url' ? 'Logo' : 'Favicon' }} (PNG/JPG/WebP)</span>
                                                <input type="file" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden" onchange="uploadThemeImg(this, '{{ $fk }}')">
                                            </label>
                                            <div id="prev-{{ $fk }}" class="{{ $fv ? '' : 'hidden' }} p-2 rounded-xl bg-white/10 flex items-center justify-center">
                                                <img src="{{ $fv }}" alt="" class="max-h-12 object-contain">
                                            </div>
                                        </div>
                                    @elseif($f['type'] === 'textarea')
                                        <textarea name="{{ $fk }}" rows="3" class="ed-inp w-full px-3 py-2 rounded-xl bg-white/5 border border-white/15 text-xs text-white">{{ $fv }}</textarea>
                                    @elseif($f['type'] === 'color')
                                        <div class="flex gap-2">
                                            <input type="color" value="{{ $fv ?: '#000000' }}" oninput="this.nextElementSibling.value=this.value;edChanged();" class="w-10 h-9 rounded-lg border-0 bg-transparent cursor-pointer">
                                            <input type="text" name="{{ $fk }}" value="{{ $fv }}" placeholder="#000000" class="ed-inp flex-1 px-3 py-2 rounded-xl bg-white/5 border border-white/15 text-xs font-mono text-white">
                                        </div>
                                    @elseif($f['type'] === 'select')
                                        <select name="{{ $fk }}" class="ed-inp w-full px-3 py-2 rounded-xl bg-[#1f1f25] border border-white/15 text-xs text-white">
                                            <option value="">Default</option>
                                            @foreach($f['options'] as $opt)
                                                <option value="{{ $opt }}" {{ $fv === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                            @endforeach
                                        </select>
                                    @elseif($f['type'] === 'range')
                                        <div class="flex items-center gap-2">
                                            <input type="range" name="{{ $fk }}" min="{{ $f['min'] ?? 0 }}" max="{{ $f['max'] ?? 32 }}" value="{{ $fv !== '' ? $fv : ($fk === 'logo_height' ? 32 : 0) }}" oninput="this.nextElementSibling.textContent=this.value+'px'" class="ed-inp flex-1">
                                            <span class="text-[11px] font-mono text-stone-400 w-10 text-right">{{ $fv !== '' ? $fv : ($fk === 'logo_height' ? 32 : 0) }}px</span>
                                        </div>
                                    @elseif($f['type'] === 'toggle')
                                        <label class="inline-flex items-center gap-2 text-xs text-stone-200 cursor-pointer">
                                            <input type="hidden" name="{{ $fk }}" value="0">
                                            <input type="checkbox" name="{{ $fk }}" value="1" class="ed-inp rounded" {{ !empty($fv) ? 'checked' : '' }}>
                                            <span>Enabled</span>
                                        </label>
                                    @else
                                        <input type="text" name="{{ $fk }}" value="{{ $fv }}" class="ed-inp w-full px-3 py-2 rounded-xl bg-white/5 border border-white/15 text-xs text-white">
                                    @endif
                                </div>
                            @endforeach
                        @endif
                    </div>
                @endforeach

                <div class="pt-3 border-t border-white/10 flex gap-2">
                    <button type="submit" class="flex-1 px-4 py-2.5 rounded-xl bg-white text-black text-xs font-extrabold">Save Draft</button>
                    <button type="submit" name="publish_now" value="1" class="flex-1 px-4 py-2.5 rounded-xl bg-emerald-500 text-black text-xs font-extrabold">Save & Publish</button>
                </div>
            </form>
        </aside>
    </div>

    {{-- Mobile Bottom Editing Toolbar --}}
    <div class="lg:hidden fixed bottom-0 left-0 right-0 h-14 bg-[#141418] border-t border-white/10 px-4 flex items-center justify-between gap-2 z-30">
        <button type="button" onclick="toggleMobEd(true)" class="flex-1 py-2.5 rounded-xl bg-white text-black text-xs font-extrabold">Customize</button>
        <button type="button" onclick="edSaveDraft()" class="px-4 py-2.5 rounded-xl bg-white/10 text-xs font-bold">Save</button>
        <button type="button" onclick="reloadPreview()" class="px-4 py-2.5 rounded-xl bg-white/10 text-xs font-bold">↻</button>
    </div>

    <script>
        const ED_CSRF = document.querySelector('meta[name=csrf-token]').content;
        const AUTOSAVE_URL = @json(route('vendor.themes.draft.autosave', $themeId));
        const UPLOAD_URL = @json(route('vendor.themes.upload_media', $themeId));
        const VENDOR_PRODUCTS = @json($vendorProducts ?? []);
        let taggedProducts = @json($configData['tagged_products'] ?? []);
        let textSwaps = @json($configData['text_replacements'] ?? []);
        let edHistory = [], edFuture = [], edTimer = null;

        function escHtml(s) {
            const d = document.createElement('div');
            d.textContent = String(s == null ? '' : s);
            return d.innerHTML;
        }

        // Upload Logo / Favicon directly
        async function uploadThemeImg(input, fieldKey) {
            const file = input.files?.[0];
            if (!file) return;
            document.getElementById('ed-status').textContent = 'Uploading image…';
            const fd = new FormData();
            fd.append('file', file);
            try {
                const res = await fetch(UPLOAD_URL, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': ED_CSRF, 'Accept': 'application/json' },
                    body: fd,
                });
                const data = await res.json();
                if (res.ok && data.ok && data.url) {
                    const inp = document.getElementById('inp-' + fieldKey);
                    if (inp) inp.value = data.url;
                    const prev = document.getElementById('prev-' + fieldKey);
                    if (prev) { prev.classList.remove('hidden'); prev.querySelector('img').src = data.url; }
                    edSaveDraft();
                } else {
                    document.getElementById('ed-status').textContent = data.message || 'Upload failed';
                }
            } catch {
                document.getElementById('ed-status').textContent = 'Upload failed';
            }
            input.value = '';
        }

        function clearImgField(fieldKey) {
            const inp = document.getElementById('inp-' + fieldKey);
            if (inp) inp.value = '';
            const prev = document.getElementById('prev-' + fieldKey);
            if (prev) prev.classList.add('hidden');
            edChanged();
        }

        // Product Tagger UI
        function syncTaggedJson() {
            document.getElementById('ed-tagged-json').value = JSON.stringify(taggedProducts);
        }
        function renderTaggedUI() {
            const tWrap = document.getElementById('ed-tagged-list');
            if (!tWrap) return;
            tWrap.innerHTML = taggedProducts.length
                ? taggedProducts.map((row, idx) => {
                    const p = VENDOR_PRODUCTS.find(x => Number(x.id) === Number(row.product_id));
                    if (!p) return '';
                    return `<div class="p-2 rounded-xl bg-emerald-500/10 border border-emerald-500/30 flex items-center gap-2">
                        <img src="${escHtml(p.image)}" class="w-10 h-10 rounded-lg object-cover shrink-0 bg-white/10">
                        <div class="flex-1 min-w-0">
                            <div class="text-[11px] font-bold truncate">${escHtml(p.title)}</div>
                            <input type="text" value="${escHtml(row.badge || '')}" placeholder="Badge e.g. NEW DROP"
                                   onchange="updateTagBadge(${idx}, this.value)"
                                   class="mt-1 w-full px-2 py-1 rounded bg-black/40 border border-white/15 text-[10px] text-white">
                        </div>
                        <button type="button" onclick="removeTag(${idx})" class="text-xs px-2 py-1 text-rose-300 hover:text-rose-200">✕</button>
                    </div>`;
                }).join('')
                : '<div class="text-[11px] text-stone-500 italic">No products tagged yet — click + Tag below.</div>';

            const q = (document.getElementById('ed-prod-filter')?.value || '').trim().toLowerCase();
            const cWrap = document.getElementById('ed-catalog-list');
            if (!cWrap) return;
            const filtered = VENDOR_PRODUCTS.filter(p => !q || p.title.toLowerCase().includes(q));
            cWrap.innerHTML = filtered.length
                ? filtered.map(p => {
                    const isTagged = taggedProducts.some(r => Number(r.product_id) === Number(p.id));
                    return `<div class="p-1.5 rounded-xl bg-white/5 border border-white/10 flex items-center gap-2">
                        <img src="${escHtml(p.image)}" class="w-9 h-9 rounded-lg object-cover shrink-0 bg-white/10">
                        <div class="flex-1 min-w-0">
                            <div class="text-[11px] font-semibold truncate">${escHtml(p.title)}</div>
                            <div class="text-[10px] text-stone-400">₹${escHtml(p.price)}</div>
                        </div>
                        <button type="button" onclick="addTag(${p.id})" ${isTagged ? 'disabled' : ''}
                                class="px-2.5 py-1 rounded-lg text-[10px] font-bold ${isTagged ? 'bg-white/5 text-stone-500' : 'bg-white text-black hover:bg-emerald-400'}">${isTagged ? 'Tagged' : '+ Tag'}</button>
                    </div>`;
                }).join('')
                : '<div class="text-[11px] text-stone-500">No active products found.</div>';
        }
        function addTag(pid) {
            if (taggedProducts.some(r => Number(r.product_id) === Number(pid))) return;
            taggedProducts.push({ product_id: Number(pid), badge: 'FEATURED' });
            syncTaggedJson();
            renderTaggedUI();
            edChanged();
        }
        function updateTagBadge(idx, val) {
            if (!taggedProducts[idx]) return;
            taggedProducts[idx].badge = String(val || '').slice(0, 28);
            syncTaggedJson();
            edChanged();
        }
        function removeTag(idx) {
            taggedProducts.splice(idx, 1);
            syncTaggedJson();
            renderTaggedUI();
            edChanged();
        }

        // Text Replacement Pairs UI
        function syncSwapsJson() {
            document.getElementById('ed-swaps-json').value = JSON.stringify(textSwaps.filter(s => s && s.find));
        }
        function renderSwapsUI() {
            const w = document.getElementById('ed-swaps-list');
            if (!w) return;
            w.innerHTML = textSwaps.map((s, idx) => `
                <div class="p-2 rounded-xl bg-white/5 border border-white/10 space-y-1.5">
                    <div class="flex gap-1.5">
                        <input type="text" value="${escHtml(s.find || '')}" placeholder="Find text (e.g. Autumn)"
                               onchange="textSwaps[${idx}].find=this.value;syncSwapsJson();edChanged();"
                               class="flex-1 px-2.5 py-1.5 rounded-lg bg-black/30 border border-white/15 text-[11px] text-white">
                        <button type="button" onclick="textSwaps.splice(${idx},1);syncSwapsJson();renderSwapsUI();edChanged();" class="px-2 text-rose-300 text-xs">✕</button>
                    </div>
                    <input type="text" value="${escHtml(s.replace || '')}" placeholder="Replace with…"
                           onchange="textSwaps[${idx}].replace=this.value;syncSwapsJson();edChanged();"
                           class="w-full px-2.5 py-1.5 rounded-lg bg-black/30 border border-white/15 text-[11px] text-white">
                </div>
            `).join('');
        }
        function addSwapRow(f, r) {
            textSwaps.push({ find: f, replace: r });
            renderSwapsUI();
        }

        function readFormObj() {
            syncTaggedJson();
            syncSwapsJson();
            const fd = new FormData(document.getElementById('ed-form'));
            const o = {};
            fd.forEach((v, k) => { if (k !== '_token') o[k] = v; });
            o.tagged_products = taggedProducts;
            o.text_replacements = textSwaps.filter(s => s && s.find);
            return o;
        }
        function applyFormObj(o) {
            const form = document.getElementById('ed-form');
            Object.entries(o).forEach(([k, v]) => {
                if (k === 'tagged_products' && Array.isArray(v)) { taggedProducts = v; syncTaggedJson(); renderTaggedUI(); return; }
                if (k === 'text_replacements' && Array.isArray(v)) { textSwaps = v; syncSwapsJson(); renderSwapsUI(); return; }
                const el = form.elements[k];
                if (!el) return;
                if (el.type === 'checkbox') el.checked = (v === '1' || v === true);
                else if (el.length && el[0]?.type === 'hidden') {
                    const cb = Array.from(el).find(x => x.type === 'checkbox');
                    if (cb) cb.checked = (v === '1' || v === true);
                } else el.value = v;
            });
        }
        function edChanged() {
            edHistory.push(readFormObj());
            if (edHistory.length > 30) edHistory.shift();
            edFuture = [];
            document.getElementById('ed-status').textContent = 'Unsaved changes…';
            clearTimeout(edTimer);
            edTimer = setTimeout(edSaveDraft, 1000);
        }
        async function edSaveDraft() {
            clearTimeout(edTimer);
            document.getElementById('ed-status').textContent = 'Saving draft…';
            try {
                const res = await fetch(AUTOSAVE_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': ED_CSRF, 'Accept': 'application/json' },
                    body: JSON.stringify({ config: readFormObj() }),
                });
                const data = await res.json();
                if (res.ok && data.ok) {
                    document.getElementById('ed-status').textContent = 'Saved ✓ · Preview updated';
                    reloadPreview();
                } else {
                    document.getElementById('ed-status').textContent = 'Save error';
                }
            } catch {
                document.getElementById('ed-status').textContent = 'Offline — will retry';
            }
        }
        function reloadPreview() {
            const f = document.getElementById('ed-iframe');
            if (f) f.src = f.src.split('&t=')[0] + (f.src.includes('?') ? '&' : '?') + 't=' + Date.now();
        }
        function edUndo() { if (!edHistory.length) return; edFuture.push(readFormObj()); applyFormObj(edHistory.pop()); edSaveDraft(); }
        function edRedo() { if (!edFuture.length) return; edHistory.push(readFormObj()); applyFormObj(edFuture.pop()); edSaveDraft(); }
        function showSec(key) {
            document.querySelectorAll('.ed-sec').forEach(s => s.classList.toggle('lg:hidden', s.dataset.secPanel !== key));
            document.querySelectorAll('.ed-nav').forEach(b => {
                b.className = 'ed-nav text-left px-3 py-2 rounded-xl text-xs font-bold ' + (b.dataset.sec === key ? 'bg-white text-black' : 'text-stone-300 hover:bg-white/10');
            });
        }
        function setEdVp(w, btn) {
            document.getElementById('ed-iframe').style.width = w;
            document.querySelectorAll('.ed-vp').forEach(b => b.className = 'ed-vp px-3 py-1 rounded-full text-[11px] font-bold text-stone-300');
            btn.className = 'ed-vp px-3 py-1 rounded-full text-[11px] font-bold bg-white text-black';
        }
        function toggleMobEd(open) {
            const p = document.getElementById('ed-panel');
            p.classList.toggle('hidden', !open);
            p.classList.toggle('fixed', open);
            p.classList.toggle('inset-x-0', open);
            p.classList.toggle('bottom-14', open);
            p.classList.toggle('max-h-[75vh]', open);
            p.classList.toggle('z-40', open);
            p.classList.toggle('rounded-t-3xl', open);
            p.classList.toggle('w-full', open);
        }
        document.querySelectorAll('.ed-inp').forEach(el => {
            el.addEventListener('change', edChanged);
            el.addEventListener('input', () => { if (el.type === 'text' || el.tagName === 'TEXTAREA') { clearTimeout(edTimer); edTimer = setTimeout(edChanged, 600); } });
        });
        document.getElementById('ed-prod-filter')?.addEventListener('input', renderTaggedUI);
        renderTaggedUI();
        renderSwapsUI();
    </script>
</body>
</html>
