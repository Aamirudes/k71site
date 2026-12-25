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
                <div id="ed-status" class="text-[10px] text-emerald-400 font-semibold">Draft ready · Autosave active</div>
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

    {{-- 3-Pane Desktop Studio / Fullscreen Mobile Preview + Slide-Up Controls --}}
    <div class="flex-1 min-h-0 flex relative">
        {{-- Left Sidebar: Sections & CMS Links --}}
        <aside class="hidden lg:flex w-60 shrink-0 flex-col bg-[#141418] border-r border-white/10 p-3 space-y-1 overflow-y-auto">
            <div class="text-[10px] font-bold uppercase tracking-widest text-stone-500 px-2 pb-1">Theme Sections</div>
            @foreach($schema['sections'] ?? [] as $idx => $sec)
                <button type="button" onclick="showSec('{{ $sec['key'] }}')"
                        class="ed-nav text-left px-3 py-2 rounded-xl text-xs font-bold {{ $idx === 0 ? 'bg-white text-black' : 'text-stone-300 hover:bg-white/10' }}"
                        data-sec="{{ $sec['key'] }}">
                    {{ $sec['label'] }}
                </button>
            @endforeach

            <div class="pt-4 mt-4 border-t border-white/10 space-y-1">
                <div class="text-[10px] font-bold uppercase tracking-widest text-stone-500 px-2 pb-1">Store Content</div>
                <a href="{{ route('vendor.themes.cms.portfolio') }}" target="_blank" class="block px-3 py-2 rounded-xl text-xs font-bold text-stone-300 hover:bg-white/10">Portfolio Projects ↗</a>
                <a href="{{ route('vendor.themes.cms.business') }}" target="_blank" class="block px-3 py-2 rounded-xl text-xs font-bold text-stone-300 hover:bg-white/10">Services & Team ↗</a>
                <a href="{{ route('vendor.themes.preview_frame', $themeId) }}" target="_blank" class="block px-3 py-2 rounded-xl text-xs font-bold text-stone-300 hover:bg-white/10">Open Full Preview ↗</a>
            </div>

            @if($revisions->isNotEmpty())
                <div class="pt-4 mt-4 border-t border-white/10 space-y-1.5">
                    <div class="text-[10px] font-bold uppercase tracking-widest text-stone-500 px-2">Revisions</div>
                    @foreach($revisions->take(6) as $rev)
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

        {{-- Center Live Preview Stage --}}
        <main class="flex-1 min-w-0 bg-[#1b1b20] flex justify-center overflow-auto p-2 sm:p-4 pb-16 lg:pb-4">
            <iframe id="ed-iframe"
                    src="{{ route('vendor.themes.preview_frame', ['themeId' => $themeId, 'mode' => 'live']) }}"
                    title="Live Theme Preview"
                    sandbox="allow-scripts allow-forms"
                    style="width:100%;height:100%;border:0;background:#fff;border-radius:14px;transition:width .25s ease;"></iframe>
        </main>

        {{-- Right Inspector Panel (Desktop + Mobile Slide-Up Drawer) --}}
        <aside id="ed-panel" class="hidden lg:block w-80 shrink-0 bg-[#141418] border-l border-white/10 p-4 overflow-y-auto">
            <div class="flex items-center justify-between lg:hidden mb-3">
                <span class="text-xs font-extrabold uppercase tracking-wider">Customize Theme</span>
                <button type="button" onclick="toggleMobEd(false)" class="px-2.5 py-1 rounded-lg bg-white/10 text-xs">Close</button>
            </div>

            <form id="ed-form" method="POST" action="{{ route('vendor.themes.draft.save', $themeId) }}" class="space-y-5">
                @csrf
                @foreach($schema['sections'] ?? [] as $idx => $sec)
                    <div class="ed-sec space-y-3 {{ $idx === 0 ? '' : 'lg:hidden' }}" data-sec-panel="{{ $sec['key'] }}">
                        <h2 class="text-xs font-extrabold uppercase tracking-widest text-stone-400">{{ $sec['label'] }}</h2>
                        @foreach($sec['fields'] as $f)
                            @php
                                $fk = $f['key'];
                                $fv = $configData[$fk] ?? '';
                            @endphp
                            <div>
                                <label class="block text-[11px] font-bold text-stone-300 mb-1">{{ $f['label'] }}</label>
                                @if($f['type'] === 'textarea')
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
                                    <input type="range" name="{{ $fk }}" min="{{ $f['min'] ?? 0 }}" max="{{ $f['max'] ?? 32 }}" value="{{ $fv ?: 0 }}" class="ed-inp w-full">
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
        let edHistory = [], edFuture = [], edTimer = null;

        function readFormObj() {
            const fd = new FormData(document.getElementById('ed-form'));
            const o = {};
            fd.forEach((v, k) => { if (k !== '_token') o[k] = v; });
            return o;
        }
        function applyFormObj(o) {
            const form = document.getElementById('ed-form');
            Object.entries(o).forEach(([k, v]) => {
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
            edTimer = setTimeout(edSaveDraft, 1200);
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
        function edUndo() {
            if (!edHistory.length) return;
            edFuture.push(readFormObj());
            applyFormObj(edHistory.pop());
            edSaveDraft();
        }
        function edRedo() {
            if (!edFuture.length) return;
            edHistory.push(readFormObj());
            applyFormObj(edFuture.pop());
            edSaveDraft();
        }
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
            p.classList.toggle('max-h-[70vh]', open);
            p.classList.toggle('z-40', open);
            p.classList.toggle('rounded-t-3xl', open);
            p.classList.toggle('w-full', open);
        }
        document.querySelectorAll('.ed-inp').forEach(el => {
            el.addEventListener('change', edChanged);
            el.addEventListener('input', () => { if (el.type === 'text' || el.tagName === 'TEXTAREA') { clearTimeout(edTimer); edTimer = setTimeout(edChanged, 600); } });
        });
    </script>
</body>
</html>
