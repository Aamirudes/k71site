@php
    $previewBaseUrl = route('vendor.themes.preview_frame', ['themeId' => $themeId, 'editor' => 1]);
    $liveStoreUrl = route('storefront.show', $vendor->slug);
    $autosaveUrl = route('vendor.themes.draft.autosave', $themeId);
    $saveFormUrl = route('vendor.themes.draft.save', $themeId);
    $publishUrl = route('vendor.themes.publish', $themeId);
    $resetUrl = route('vendor.themes.draft.reset', $themeId);
    $uploadUrl = route('vendor.themes.upload_media', $themeId);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>K71 Studio — {{ $theme->name }}</title>
    <style>
        :root {
            --st-bg: #0f1014;
            --st-panel: #17181f;
            --st-card: #1f212b;
            --st-border: rgba(255, 255, 255, .1);
            --st-ink: #f4f4f6;
            --st-muted: #989ab0;
            --st-accent: #6366f1;
            --st-accent-h: #4f46e5;
            --st-green: #10b981;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { height: 100%; background: var(--st-bg); color: var(--st-ink); font-family: Inter, system-ui, -apple-system, sans-serif; font-size: 13px; overflow: hidden; }
        button, input, select, textarea { font: inherit; color: inherit; }
        button { cursor: pointer; background: none; border: 0; }

        .studio-root { display: flex; flex-direction: column; height: 100vh; }
        .topbar { height: 56px; flex: none; background: var(--st-panel); border-bottom: 1px solid var(--st-border); display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 0 16px; }
        .topbar-group { display: flex; align-items: center; gap: 8px; }
        .btn-pill { display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 999px; font-size: 12px; font-weight: 600; border: 1px solid var(--st-border); background: var(--st-card); color: var(--st-ink); text-decoration: none; white-space: nowrap; transition: all .15s; }
        .btn-pill:hover { border-color: rgba(255,255,255,.3); }
        .btn-pill.active { background: var(--st-ink); color: #0f1014; border-color: var(--st-ink); }
        .btn-accent { background: var(--st-accent); border-color: var(--st-accent); color: #fff; }
        .btn-accent:hover { background: var(--st-accent-h); }
        .btn-live { background: var(--st-green); border-color: var(--st-green); color: #052e16; font-weight: 700; }

        .workspace { flex: 1; display: grid; grid-template-columns: 280px 1fr 340px; min-height: 0; overflow: hidden; }
        .pane { background: var(--st-panel); display: flex; flex-direction: column; min-height: 0; overflow: hidden; }
        .pane-left { border-right: 1px solid var(--st-border); }
        .pane-right { border-left: 1px solid var(--st-border); }
        .pane-head { padding: 12px 14px; border-bottom: 1px solid var(--st-border); display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .pane-body { flex: 1; overflow-y: auto; padding: 12px; scrollbar-width: thin; scrollbar-color: rgba(255,255,255,.15) transparent; }

        .stage-wrap { background: #1e2028; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 16px; position: relative; min-width: 0; overflow: hidden; }
        .iframe-shell { width: 100%; height: 100%; background: #fff; border-radius: 10px; box-shadow: 0 24px 64px rgba(0,0,0,.55); overflow: hidden; transition: width .25s ease; }
        .iframe-shell.vp-tablet { width: 768px; max-width: 100%; }
        .iframe-shell.vp-mobile { width: 390px; max-width: 100%; border-radius: 26px; border: 6px solid #2b2d38; }
        iframe { width: 100%; height: 100%; border: 0; display: block; background: #fff; }

        .layer-card { padding: 10px; border-radius: 8px; border: 1px solid var(--st-border); background: var(--st-card); margin-bottom: 8px; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .layer-card.selected { border-color: var(--st-accent); background: rgba(99,102,241,.16); }
        .layer-card.disabled { opacity: .48; }
        .layer-acts { display: flex; align-items: center; gap: 4px; }
        .icon-btn { width: 24px; height: 24px; border-radius: 5px; display: grid; place-items: center; font-size: 11px; color: var(--st-muted); background: rgba(255,255,255,.05); }
        .icon-btn:hover { background: rgba(255,255,255,.14); color: #fff; }

        .field-group { margin-bottom: 14px; }
        .field-label { display: block; font-size: 11px; font-weight: 600; color: var(--st-muted); margin-bottom: 5px; letter-spacing: .02em; }
        .field-input, .field-select, .field-textarea { width: 100%; background: var(--st-bg); border: 1px solid var(--st-border); border-radius: 7px; padding: 8px 10px; font-size: 12px; color: var(--st-ink); }
        .field-input:focus, .field-select:focus, .field-textarea:focus { outline: 1px solid var(--st-accent); border-color: var(--st-accent); }
        .color-row { display: flex; gap: 8px; align-items: center; }
        .color-swatch { width: 34px; height: 32px; border-radius: 6px; border: 1px solid var(--st-border); padding: 2px; background: var(--st-bg); cursor: pointer; }
        .upload-row { display: flex; gap: 6px; align-items: center; }
        .upload-btn { flex: none; padding: 8px 10px; border-radius: 7px; background: var(--st-card); border: 1px solid var(--st-border); font-size: 11px; font-weight: 600; white-space: nowrap; }
        .upload-btn:hover { border-color: rgba(255,255,255,.35); }

        .list-item-box { background: var(--st-bg); border: 1px solid var(--st-border); border-radius: 8px; padding: 10px; margin-bottom: 8px; display: grid; gap: 6px; }
        .section-subhead { font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: .12em; color: var(--st-muted); margin: 16px 0 8px; padding-top: 12px; border-top: 1px solid var(--st-border); }

        .modal-backdrop { position: fixed; inset: 0; background: rgba(0,0,0,.72); backdrop-filter: blur(4px); z-index: 90; display: none; align-items: center; justify-content: center; padding: 16px; }
        .modal-card { width: min(560px, 100%); max-height: 82vh; background: var(--st-panel); border: 1px solid var(--st-border); border-radius: 12px; display: flex; flex-direction: column; overflow: hidden; }

        .mobile-dock { display: none; }
        @media (max-width: 980px) {
            .workspace { grid-template-columns: 1fr; }
            .pane-left, .pane-right { position: fixed; inset: auto 0 54px 0; height: 64vh; z-index: 70; border: 0; border-top: 1px solid var(--st-border); border-radius: 16px 16px 0 0; display: none; box-shadow: 0 -20px 50px rgba(0,0,0,.6); }
            .pane-left.mob-open, .pane-right.mob-open { display: flex; }
            .mobile-dock { display: flex; height: 54px; flex: none; background: var(--st-panel); border-top: 1px solid var(--st-border); align-items: center; justify-content: space-around; z-index: 75; }
            .vp-hide-mob { display: none; }
        }
    </style>
</head>
<body>
<div class="studio-root">
    {{-- TOP STUDIO TOOLBAR --}}
    <header class="topbar">
        <div class="topbar-group">
            <a href="{{ route('vendor.themes.index') }}" class="btn-pill">← Themes</a>
            <div class="vp-hide-mob" style="padding-left:4px;">
                <div style="font-weight:700;font-size:13px;">{{ $theme->name }}</div>
                <div style="font-size:11px;color:var(--st-muted);" id="save-status">Draft Ready</div>
            </div>
        </div>

        <div class="topbar-group vp-hide-mob">
            <button type="button" class="btn-pill active" id="vp-desktop" onclick="setViewport('desktop')">Desktop</button>
            <button type="button" class="btn-pill" id="vp-tablet" onclick="setViewport('tablet')">Tablet</button>
            <button type="button" class="btn-pill" id="vp-mobile" onclick="setViewport('mobile')">Mobile</button>
        </div>

        <div class="topbar-group">
            <button type="button" class="btn-pill" id="btn-undo" onclick="undo()" title="Undo (Ctrl+Z)">↶ Undo</button>
            <button type="button" class="btn-pill" id="btn-redo" onclick="redo()" title="Redo (Ctrl+Y)">↷ Redo</button>
            <button type="button" class="btn-pill vp-hide-mob" onclick="openRevisions()">Revisions ({{ $revisions->count() }})</button>
            <button type="button" class="btn-pill btn-accent" onclick="saveExplicit(false)">Save Draft</button>
            <button type="button" class="btn-pill btn-live" onclick="publishThemeLive()">{{ $isActive ? 'Republish Live' : 'Publish Live' }}</button>
        </div>
    </header>

    @if(session('success'))
        <div style="background:#065f46;color:#ecfdf5;padding:8px 16px;font-size:12px;font-weight:600;display:flex;justify-content:space-between;align-items:center;">
            <span>{{ session('success') }}</span>
            <a href="{{ $liveStoreUrl }}" target="_blank" style="color:#a7f3d0;text-decoration:underline;">Open Live Storefront ↗</a>
        </div>
    @endif

    <div class="workspace">
        {{-- LEFT PANE: LAYERS & STRUCTURE --}}
        <aside class="pane pane-left" id="pane-left">
            <div class="pane-head">
                <div style="display:flex;gap:6px;">
                    <button type="button" class="btn-pill" id="tab-global-btn" onclick="switchMode('global')">Global Style</button>
                    <button type="button" class="btn-pill active" id="tab-sections-btn" onclick="switchMode('sections')">Sections</button>
                </div>
                <button type="button" class="btn-pill btn-accent" onclick="openAddSection()">+ Add</button>
            </div>
            <div class="pane-body">
                <div id="sections-list"></div>

                <div class="section-subhead">Connected Store Data</div>
                <div style="display:grid;gap:6px;">
                    <a href="{{ route('vendor.products.index') }}" target="_blank" class="btn-pill" style="justify-content:space-between;"><span>Products & Variants</span><span>↗</span></a>
                    <a href="{{ route('vendor.themes.cms.portfolio') }}" target="_blank" class="btn-pill" style="justify-content:space-between;"><span>Portfolio Projects</span><span>↗</span></a>
                    <a href="{{ route('vendor.themes.cms.business') }}" target="_blank" class="btn-pill" style="justify-content:space-between;"><span>Services & Team</span><span>↗</span></a>
                    <form method="POST" action="{{ $resetUrl }}" onsubmit="return confirm('Reset draft back to original theme defaults?');" style="margin-top:6px;">
                        @csrf
                        <button type="submit" class="btn-pill" style="width:100%;justify-content:center;color:#fca5a5;">Reset to Theme Defaults</button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- CENTER WORKSPACE: REAL-TIME RESPONSIVE PREVIEW --}}
        <main class="stage-wrap">
            <div class="iframe-shell" id="iframe-shell">
                <iframe id="preview-frame" src="{{ $previewBaseUrl }}" title="K71 Live Storefront Preview"></iframe>
            </div>
        </main>

        {{-- RIGHT PANE: GLOBAL STYLE / SECTION INSPECTOR --}}
        <aside class="pane pane-right" id="pane-right">
            <div class="pane-head">
                <strong id="inspector-title" style="font-size:13px;">Inspector</strong>
                <span style="font-size:11px;color:var(--st-muted);" id="inspector-sub">Click any preview element</span>
            </div>
            <div class="pane-body" id="inspector-body"></div>
        </aside>
    </div>

    {{-- MOBILE BOTTOM BAR --}}
    <div class="mobile-dock">
        <button type="button" class="btn-pill" onclick="toggleMobPane('left'); switchMode('sections');">Sections</button>
        <button type="button" class="btn-pill" onclick="toggleMobPane('right'); switchMode('global');">Global Style</button>
        <button type="button" class="btn-pill" onclick="toggleMobPane('right'); switchMode('section');">Edit Block</button>
        <button type="button" class="btn-pill btn-accent" onclick="openAddSection()">+ Add</button>
    </div>
</div>

{{-- HIDDEN FORMS FOR EXPLICIT SAVE & PUBLISH --}}
<form id="explicit-save-form" method="POST" action="{{ $saveFormUrl }}" style="display:none;">
    @csrf
    <input type="hidden" name="config_json" id="explicit-config-json">
    <input type="hidden" name="publish_now" id="explicit-publish-now" value="0">
</form>

{{-- ADD COMPATIBLE SECTION MODAL --}}
<div class="modal-backdrop" id="add-modal" onclick="if(event.target===this)this.style.display='none'">
    <div class="modal-card">
        <div class="pane-head">
            <strong>Add Compatible Section</strong>
            <button type="button" class="btn-pill" onclick="document.getElementById('add-modal').style.display='none'">Close</button>
        </div>
        <div class="pane-body" id="add-section-list" style="display:grid;grid-template-columns:1fr 1fr;gap:8px;"></div>
    </div>
</div>

{{-- REVISIONS MODAL --}}
<div class="modal-backdrop" id="rev-modal" onclick="if(event.target===this)this.style.display='none'">
    <div class="modal-card">
        <div class="pane-head">
            <strong>Saved Revisions</strong>
            <button type="button" class="btn-pill" onclick="document.getElementById('rev-modal').style.display='none'">Close</button>
        </div>
        <div class="pane-body">
            @forelse($revisions as $rev)
                <div class="layer-card" style="cursor:default;">
                    <div>
                        <div style="font-weight:700;">{{ $rev->summary ?: 'Snapshot' }}</div>
                        <div style="font-size:11px;color:var(--st-muted);">{{ $rev->created_at?->format('d M Y, H:i') }}</div>
                    </div>
                    <form method="POST" action="{{ route('vendor.themes.revisions.restore', [$themeId, $rev->id]) }}">
                        @csrf
                        <button type="submit" class="btn-pill btn-accent">Restore</button>
                    </form>
                </div>
            @empty
                <p style="color:var(--st-muted);padding:12px;">Revisions appear here when you Save or Publish.</p>
            @endforelse
        </div>
    </div>
</div>

<input type="file" id="studio-file-picker" accept="image/*" style="display:none;">

<script>
(() => {
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const SCHEMA = @json($schema);
    const INITIAL_CONFIG = @json($configData);
    const AUTOSAVE_URL = @json($autosaveUrl);
    const UPLOAD_URL = @json($uploadUrl);
    const PREVIEW_URL = @json($previewBaseUrl);

    let config = structuredClone(INITIAL_CONFIG);
    let selectedSectionId = config.sections?.[1]?.id || config.sections?.[0]?.id || null;
    let inspectorMode = 'section'; // 'global' | 'section'
    let undoStack = [];
    let redoStack = [];
    let autosaveTimer = null;
    let isDirty = false;
    let dragSrcIndex = null;
    let activeUploadCallback = null;

    const frame = document.getElementById('preview-frame');
    const sectionsList = document.getElementById('sections-list');
    const inspectorBody = document.getElementById('inspector-body');
    const inspectorTitle = document.getElementById('inspector-title');
    const inspectorSub = document.getElementById('inspector-sub');
    const saveStatus = document.getElementById('save-status');

    function pushHistory() {
        undoStack.push(structuredClone(config));
        if (undoStack.length > 40) undoStack.shift();
        redoStack = [];
        updateUndoButtons();
    }

    function updateUndoButtons() {
        document.getElementById('btn-undo').disabled = undoStack.length === 0;
        document.getElementById('btn-redo').disabled = redoStack.length === 0;
    }

    window.undo = function() {
        if (!undoStack.length) return;
        redoStack.push(structuredClone(config));
        config = undoStack.pop();
        commitChange({ reloadFrame: true, skipHistory: true });
    };

    window.redo = function() {
        if (!redoStack.length) return;
        undoStack.push(structuredClone(config));
        config = redoStack.pop();
        commitChange({ reloadFrame: true, skipHistory: true });
    };

    function markDirty(text = 'Unsaved changes...') {
        isDirty = true;
        saveStatus.textContent = text;
        saveStatus.style.color = '#fbbf24';
    }

    async function persistDraft(reloadFrame = false, createSnapshot = false) {
        saveStatus.textContent = 'Saving...';
        try {
            const res = await fetch(AUTOSAVE_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF,
                },
                body: JSON.stringify({
                    config,
                    snapshot: createSnapshot ? 1 : 0,
                    summary: createSnapshot ? 'Manual Studio Snapshot' : '',
                }),
            });
            const data = await res.json();
            if (res.ok && data.ok) {
                isDirty = false;
                saveStatus.textContent = 'Saved ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                saveStatus.style.color = '#34d399';
                if (reloadFrame) {
                    const y = frame.contentWindow?.scrollY || 0;
                    frame.onload = () => {
                        try { frame.contentWindow.scrollTo(0, y); } catch {}
                    };
                    frame.src = PREVIEW_URL + '&t=' + Date.now();
                }
            } else {
                saveStatus.textContent = 'Save error';
                saveStatus.style.color = '#f87171';
            }
        } catch {
            saveStatus.textContent = 'Network retry needed';
            saveStatus.style.color = '#f87171';
        }
    }

    function sendLivePatch() {
        frame.contentWindow?.postMessage({ type: 'k71:patchConfig', config }, window.location.origin);
    }

    function commitChange({ reloadFrame = false, skipHistory = false, reRenderInspector = false } = {}) {
        if (!skipHistory) pushHistory();
        updateUndoButtons();
        renderSectionsList();
        if (reRenderInspector) renderInspector();
        sendLivePatch();
        markDirty();

        clearTimeout(autosaveTimer);
        autosaveTimer = setTimeout(() => persistDraft(reloadFrame, false), reloadFrame ? 120 : 650);
    }

    window.setViewport = function(vp) {
        const shell = document.getElementById('iframe-shell');
        shell.className = 'iframe-shell' + (vp === 'tablet' ? ' vp-tablet' : (vp === 'mobile' ? ' vp-mobile' : ''));
        ['desktop', 'tablet', 'mobile'].forEach(k => {
            document.getElementById('vp-' + k).classList.toggle('active', k === vp);
        });
    };

    window.switchMode = function(mode) {
        inspectorMode = mode === 'global' ? 'global' : 'section';
        document.getElementById('tab-global-btn').classList.toggle('active', inspectorMode === 'global');
        document.getElementById('tab-sections-btn').classList.toggle('active', inspectorMode !== 'global');
        renderInspector();
    };

    window.toggleMobPane = function(which) {
        const l = document.getElementById('pane-left');
        const r = document.getElementById('pane-right');
        if (which === 'left') { l.classList.toggle('mob-open'); r.classList.remove('mob-open'); }
        else { r.classList.toggle('mob-open'); l.classList.remove('mob-open'); }
    };

    window.saveExplicit = async function(publishAfter) {
        if (publishAfter && !confirm('Publish your current design live to your storefront?')) return;
        document.getElementById('explicit-config-json').value = JSON.stringify(config);
        document.getElementById('explicit-publish-now').value = publishAfter ? '1' : '0';
        document.getElementById('explicit-save-form').submit();
    };

    window.publishThemeLive = function() {
        window.saveExplicit(true);
    };

    window.openRevisions = function() {
        document.getElementById('rev-modal').style.display = 'flex';
    };

    window.openAddSection = function() {
        const host = document.getElementById('add-section-list');
        host.innerHTML = '';
        (SCHEMA.compatible_sections || []).forEach(cs => {
            const exists = (config.sections || []).some(s => s.type === cs.type);
            if (exists && !cs.allow_duplicate) return;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'layer-card';
            btn.style.flexDirection = 'column';
            btn.style.alignItems = 'flex-start';
            btn.innerHTML = `<strong>${cs.label}</strong><span style="font-size:11px;color:var(--st-muted);">Insert component</span>`;
            btn.onclick = () => {
                pushHistory();
                const newId = cs.type + '_' + Math.random().toString(36).slice(2, 7);
                const newSec = {
                    id: newId,
                    type: cs.type,
                    label: cs.label,
                    enabled: true,
                    locked: !cs.allow_delete,
                    variant: (cs.variants && cs.variants[0]) || 'default',
                    style: { bg: '', text: '', align: 'left', padding: 'inherit' },
                    settings: structuredClone(cs.defaults || {}),
                };
                // Insert before footer if footer is last
                const idx = config.sections.findIndex(s => s.type === 'site_footer');
                if (idx > -1) config.sections.splice(idx, 0, newSec);
                else config.sections.push(newSec);
                selectedSectionId = newId;
                inspectorMode = 'section';
                document.getElementById('add-modal').style.display = 'none';
                commitChange({ reloadFrame: true, skipHistory: true, reRenderInspector: true });
            };
            host.appendChild(btn);
        });
        document.getElementById('add-modal').style.display = 'flex';
    };

    function moveSection(index, dir) {
        const to = index + dir;
        if (to < 0 || to >= config.sections.length) return;
        pushHistory();
        const [item] = config.sections.splice(index, 1);
        config.sections.splice(to, 0, item);
        commitChange({ reloadFrame: false, skipHistory: true });
    }

    function duplicateSection(index) {
        const orig = config.sections[index];
        if (!orig) return;
        pushHistory();
        const clone = structuredClone(orig);
        clone.id = orig.type + '_' + Math.random().toString(36).slice(2, 7);
        clone.label = orig.label + ' Copy';
        clone.locked = false;
        config.sections.splice(index + 1, 0, clone);
        selectedSectionId = clone.id;
        commitChange({ reloadFrame: true, skipHistory: true, reRenderInspector: true });
    }

    function deleteSection(index) {
        const sec = config.sections[index];
        if (!sec || sec.locked) return;
        pushHistory();
        config.sections.splice(index, 1);
        if (selectedSectionId === sec.id) {
            selectedSectionId = config.sections[0]?.id || null;
        }
        commitChange({ reloadFrame: true, skipHistory: true, reRenderInspector: true });
    }

    function renderSectionsList() {
        sectionsList.innerHTML = '';
        (config.sections || []).forEach((sec, idx) => {
            const schema = SCHEMA.section_schemas?.[sec.type] || {};
            const card = document.createElement('div');
            card.className = 'layer-card' + (sec.id === selectedSectionId && inspectorMode === 'section' ? ' selected' : '') + (sec.enabled === false ? ' disabled' : '');
            card.draggable = true;

            card.ondragstart = () => { dragSrcIndex = idx; };
            card.ondragover = (e) => { e.preventDefault(); card.style.borderColor = '#6366f1'; };
            card.ondragleave = () => { card.style.borderColor = ''; };
            card.ondrop = (e) => {
                e.preventDefault();
                card.style.borderColor = '';
                if (dragSrcIndex !== null && dragSrcIndex !== idx) {
                    pushHistory();
                    const [moved] = config.sections.splice(dragSrcIndex, 1);
                    config.sections.splice(idx, 0, moved);
                    commitChange({ reloadFrame: false, skipHistory: true });
                }
                dragSrcIndex = null;
            };

            card.onclick = (e) => {
                if (e.target.closest('.layer-acts')) return;
                selectedSectionId = sec.id;
                switchMode('section');
                renderSectionsList();
                frame.contentWindow?.postMessage({ type: 'k71:highlightSection', sectionId: sec.id }, window.location.origin);
            };

            const title = document.createElement('div');
            title.style.minWidth = '0';
            title.style.flex = '1';
            title.innerHTML = `<div style="font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${sec.label}</div><div style="font-size:10px;color:var(--st-muted);">${sec.type}</div>`;

            const acts = document.createElement('div');
            acts.className = 'layer-acts';

            const mkBtn = (txt, titleAttr, fn) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'icon-btn';
                b.textContent = txt;
                b.title = titleAttr;
                b.onclick = (ev) => { ev.stopPropagation(); fn(); };
                return b;
            };

            acts.appendChild(mkBtn(sec.enabled !== false ? '👁' : '🚫', 'Toggle visibility', () => {
                pushHistory();
                sec.enabled = !(sec.enabled !== false);
                commitChange({ reloadFrame: false, skipHistory: true });
            }));
            acts.appendChild(mkBtn('↑', 'Move Up', () => moveSection(idx, -1)));
            acts.appendChild(mkBtn('↓', 'Move Down', () => moveSection(idx, 1)));
            if (schema.allow_duplicate) {
                acts.appendChild(mkBtn('⧉', 'Duplicate Section', () => duplicateSection(idx)));
            }
            if (!sec.locked) {
                acts.appendChild(mkBtn('✕', 'Remove Section', () => deleteSection(idx)));
            }

            card.appendChild(title);
            card.appendChild(acts);
            sectionsList.appendChild(card);
        });
    }

    function createFieldControl(field, currentVal, onChange, fieldKeyPrefix = '') {
        const wrap = document.createElement('div');
        wrap.className = 'field-group';
        const lbl = document.createElement('label');
        lbl.className = 'field-label';
        lbl.textContent = field.label;
        wrap.appendChild(lbl);

        const attrKey = fieldKeyPrefix ? `${fieldKeyPrefix}:${field.key}` : field.key;

        if (field.type === 'text' || field.type === 'url') {
            const inp = document.createElement('input');
            inp.type = 'text';
            inp.className = 'field-input';
            inp.dataset.inspectorField = attrKey;
            inp.value = currentVal ?? '';
            inp.oninput = () => onChange(inp.value);
            wrap.appendChild(inp);
        } else if (field.type === 'textarea') {
            const ta = document.createElement('textarea');
            ta.rows = 3;
            ta.className = 'field-textarea';
            ta.dataset.inspectorField = attrKey;
            ta.value = currentVal ?? '';
            ta.oninput = () => onChange(ta.value);
            wrap.appendChild(ta);
        } else if (field.type === 'color') {
            const row = document.createElement('div');
            row.className = 'color-row';
            const pick = document.createElement('input');
            pick.type = 'color';
            pick.className = 'color-swatch';
            pick.value = /^#[0-9a-fA-F]{6}$/.test(currentVal || '') ? currentVal : '#111111';
            const txt = document.createElement('input');
            txt.type = 'text';
            txt.className = 'field-input';
            txt.value = currentVal ?? '';
            pick.oninput = () => { txt.value = pick.value.toUpperCase(); onChange(txt.value); };
            txt.oninput = () => { if (/^#[0-9a-fA-F]{6}$/.test(txt.value)) pick.value = txt.value; onChange(txt.value); };
            row.appendChild(pick);
            row.appendChild(txt);
            wrap.appendChild(row);
        } else if (field.type === 'select') {
            const sel = document.createElement('select');
            sel.className = 'field-select';
            (field.options || []).forEach(opt => {
                const o = document.createElement('option');
                o.value = opt;
                o.textContent = opt;
                if (String(opt) === String(currentVal)) o.selected = true;
                sel.appendChild(o);
            });
            sel.onchange = () => onChange(sel.value);
            wrap.appendChild(sel);
        } else if (field.type === 'range') {
            const row = document.createElement('div');
            row.className = 'color-row';
            const rng = document.createElement('input');
            rng.type = 'range';
            rng.min = field.min ?? 0;
            rng.max = field.max ?? 100;
            rng.value = currentVal ?? (field.min ?? 0);
            rng.style.flex = '1';
            const num = document.createElement('span');
            num.style.minWidth = '38px';
            num.style.textAlign = 'right';
            num.textContent = rng.value;
            rng.oninput = () => { num.textContent = rng.value; onChange(Number(rng.value)); };
            row.appendChild(rng);
            row.appendChild(num);
            wrap.appendChild(row);
        } else if (field.type === 'toggle') {
            const row = document.createElement('label');
            row.style.display = 'flex';
            row.style.alignItems = 'center';
            row.style.gap = '8px';
            row.style.cursor = 'pointer';
            const cb = document.createElement('input');
            cb.type = 'checkbox';
            cb.checked = Boolean(currentVal);
            cb.onchange = () => onChange(cb.checked);
            const sp = document.createElement('span');
            sp.textContent = cb.checked ? 'Enabled' : 'Hidden';
            cb.addEventListener('change', () => { sp.textContent = cb.checked ? 'Enabled' : 'Hidden'; });
            row.appendChild(cb);
            row.appendChild(sp);
            wrap.appendChild(row);
        } else if (field.type === 'image') {
            const row = document.createElement('div');
            row.className = 'upload-row';
            const inp = document.createElement('input');
            inp.type = 'text';
            inp.className = 'field-input';
            inp.placeholder = 'https://... or upload';
            inp.dataset.inspectorField = attrKey;
            inp.value = currentVal ?? '';
            inp.oninput = () => onChange(inp.value);
            const upBtn = document.createElement('button');
            upBtn.type = 'button';
            upBtn.className = 'upload-btn';
            upBtn.textContent = 'Upload';
            upBtn.onclick = () => {
                activeUploadCallback = (url) => { inp.value = url; onChange(url); };
                document.getElementById('studio-file-picker').click();
            };
            row.appendChild(inp);
            row.appendChild(upBtn);
            wrap.appendChild(row);
        } else if (field.type === 'items_list' || field.type === 'links_list' || field.type === 'colourways_list') {
            const arr = Array.isArray(currentVal) ? currentVal : [];
            const listHost = document.createElement('div');
            const redraw = () => {
                listHost.innerHTML = '';
                arr.forEach((rowObj, rIdx) => {
                    const box = document.createElement('div');
                    box.className = 'list-item-box';
                    Object.keys(rowObj).forEach(prop => {
                        const rInp = document.createElement('input');
                        rInp.type = 'text';
                        rInp.className = 'field-input';
                        rInp.placeholder = prop;
                        rInp.value = rowObj[prop] ?? '';
                        rInp.oninput = () => { rowObj[prop] = rInp.value; onChange(arr, true); };
                        box.appendChild(rInp);
                    });
                    const del = document.createElement('button');
                    del.type = 'button';
                    del.className = 'btn-pill';
                    del.style.color = '#fca5a5';
                    del.textContent = 'Remove Item';
                    del.onclick = () => { arr.splice(rIdx, 1); redraw(); onChange(arr, true); };
                    box.appendChild(del);
                    listHost.appendChild(box);
                });
                const addBtn = document.createElement('button');
                addBtn.type = 'button';
                addBtn.className = 'btn-pill';
                addBtn.textContent = '+ Add Item';
                addBtn.onclick = () => {
                    const sample = field.type === 'links_list'
                        ? { label: 'New Link', url: '#' }
                        : (field.type === 'colourways_list'
                            ? { name: 'Slate', hex: '#475569', bg_to: '#CBD5E1', tag: 'New Edition', price: '4999', image_url: '' }
                            : { title: 'New Entry', subtitle: 'Supporting detail' });
                    arr.push(sample);
                    redraw();
                    onChange(arr, true);
                };
                listHost.appendChild(addBtn);
            };
            redraw();
            wrap.appendChild(listHost);
        }

        return wrap;
    }

    function renderInspector() {
        inspectorBody.innerHTML = '';

        if (inspectorMode === 'global') {
            inspectorTitle.textContent = 'Global Theme Style';
            inspectorSub.textContent = 'Applies across entire site';
            (SCHEMA.global_fields || []).forEach(field => {
                const ctrl = createFieldControl(field, config.tokens?.[field.key], (val) => {
                    config.tokens[field.key] = val;
                    commitChange({ reloadFrame: field.key === 'appearance_mode' || field.key === 'disable_3d_mobile' });
                });
                inspectorBody.appendChild(ctrl);
            });
            return;
        }

        const sec = (config.sections || []).find(s => s.id === selectedSectionId) || config.sections?.[0];
        if (!sec) {
            inspectorTitle.textContent = 'No section selected';
            return;
        }

        const schema = SCHEMA.section_schemas?.[sec.type] || { fields: [], variants: [] };
        inspectorTitle.textContent = sec.label;
        inspectorSub.textContent = sec.type;

        if ((schema.variants || []).length > 1) {
            inspectorBody.appendChild(createFieldControl(
                { key: 'variant', label: 'Section Layout Variant', type: 'select', options: schema.variants },
                sec.variant,
                (val) => { sec.variant = val; commitChange({ reloadFrame: true }); }
            ));
        }

        (schema.fields || []).forEach(field => {
            const ctrl = createFieldControl(field, sec.settings?.[field.key], (val, forceReload = false) => {
                sec.settings[field.key] = val;
                const structural = forceReload || ['columns', 'card_ratio', 'aspect_ratio', 'enable_webgl', 'sticky', 'transparent', 'logo_position'].includes(field.key);
                commitChange({ reloadFrame: structural });
            }, sec.id);
            inspectorBody.appendChild(ctrl);
        });

        const styleHead = document.createElement('div');
        styleHead.className = 'section-subhead';
        styleHead.textContent = 'Section Appearance Override';
        inspectorBody.appendChild(styleHead);

        inspectorBody.appendChild(createFieldControl({ key: 'bg', label: 'Section Background Color', type: 'color' }, sec.style?.bg || '', (v) => { sec.style.bg = v; commitChange(); }));
        inspectorBody.appendChild(createFieldControl({ key: 'text', label: 'Section Text Color', type: 'color' }, sec.style?.text || '', (v) => { sec.style.text = v; commitChange(); }));
        inspectorBody.appendChild(createFieldControl({ key: 'align', label: 'Content Alignment', type: 'select', options: ['left', 'center', 'right'] }, sec.style?.align || 'left', (v) => { sec.style.align = v; commitChange(); }));
        inspectorBody.appendChild(createFieldControl({ key: 'padding', label: 'Vertical Padding', type: 'select', options: ['inherit', 'compact', 'balanced', 'spacious'] }, sec.style?.padding || 'inherit', (v) => { sec.style.padding = v; commitChange(); }));
    }

    // Image file uploader handler
    document.getElementById('studio-file-picker').addEventListener('change', async (e) => {
        const file = e.target.files?.[0];
        if (!file || !activeUploadCallback) return;
        const fd = new FormData();
        fd.append('image', file);
        saveStatus.textContent = 'Uploading image...';
        try {
            const res = await fetch(UPLOAD_URL, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                body: fd,
            });
            const out = await res.json();
            if (res.ok && out.url) {
                activeUploadCallback(out.url);
                saveStatus.textContent = 'Image uploaded';
            } else {
                alert(out.message || 'Image upload failed.');
            }
        } catch {
            alert('Network error uploading image.');
        } finally {
            e.target.value = '';
            activeUploadCallback = null;
        }
    });

    // Listen for Click-to-Edit events coming from preview iframe
    window.addEventListener('message', (e) => {
        if (e.origin !== window.location.origin || !e.data) return;
        if (e.data.type === 'k71:select' && e.data.sectionId) {
            selectedSectionId = e.data.sectionId;
            switchMode('section');
            renderSectionsList();
            if (e.data.field) {
                setTimeout(() => {
                    const el = inspectorBody.querySelector(`[data-inspector-field="${selectedSectionId}:${e.data.field}"]`);
                    if (el) { el.focus(); el.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
                }, 40);
            }
        }
    });

    // Keyboard shortcuts Ctrl+Z / Ctrl+Y / Ctrl+S
    window.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z' && !e.shiftKey) {
            e.preventDefault(); window.undo();
        } else if ((e.ctrlKey || e.metaKey) && (e.key.toLowerCase() === 'y' || (e.shiftKey && e.key.toLowerCase() === 'z'))) {
            e.preventDefault(); window.redo();
        } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            e.preventDefault(); persistDraft(false, true);
        }
    });

    renderSectionsList();
    renderInspector();
    updateUndoButtons();
})();
</script>
</body>
</html>
