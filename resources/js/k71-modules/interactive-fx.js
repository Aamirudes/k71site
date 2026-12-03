const prefersReducedMotion = () =>
    typeof window !== 'undefined' &&
    window.matchMedia &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const isTouchPrimary = () =>
    typeof window !== 'undefined' &&
    window.matchMedia &&
    window.matchMedia('(hover: none), (pointer: coarse)').matches;

export function mountInteractiveFx() {
    // 1. Accessible UI Switchers (works on ALL screen sizes & reduced-motion too!)
    document.querySelectorAll('[data-k71-view-toggle]').forEach((btn) => {
        if (btn.dataset.k71ToggleBound === '1') return;
        btn.dataset.k71ToggleBound = '1';
        btn.addEventListener('click', () => {
            const targetSel = btn.getAttribute('data-k71-view-toggle');
            const mode = btn.getAttribute('data-mode') || 'grid';
            const group = btn.getAttribute('data-group') || 'default';
            document.querySelectorAll(`[data-k71-view-toggle][data-group="${group}"]`).forEach((b) => {
                b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
                b.dataset.active = b === btn ? 'true' : 'false';
            });
            const container = targetSel ? document.querySelector(targetSel) : null;
            if (container) {
                container.dataset.viewMode = mode;
            }
        });
    });

    // Interactive Spec / Material Tabs (AURAL / Chrome Atelier / Future Objects)
    document.querySelectorAll('[data-k71-tab-btn]').forEach((tab) => {
        if (tab.dataset.k71TabBound === '1') return;
        tab.dataset.k71TabBound = '1';
        tab.addEventListener('click', () => {
            const group = tab.getAttribute('data-k71-tab-btn');
            const panelId = tab.getAttribute('data-panel');
            document.querySelectorAll(`[data-k71-tab-btn="${group}"]`).forEach((b) => {
                const active = b === tab;
                b.setAttribute('aria-selected', active ? 'true' : 'false');
                b.dataset.active = active ? 'true' : 'false';
            });
            document.querySelectorAll(`[data-k71-tab-panel="${group}"]`).forEach((p) => {
                p.classList.toggle('hidden', p.id !== panelId);
            });
        });
    });

    // Interactive Light-Temperature Wash Switcher (Dayward / Gallery 01)
    document.querySelectorAll('[data-k71-wash-btn]').forEach((btn) => {
        if (btn.dataset.k71WashBound === '1') return;
        btn.dataset.k71WashBound = '1';
        btn.addEventListener('click', () => {
            const target = document.querySelector(btn.getAttribute('data-target') || '[data-k71-gallery-stage]');
            const tone = btn.getAttribute('data-k71-wash-btn') || 'daylight';
            document.querySelectorAll('[data-k71-wash-btn]').forEach((b) => b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'));
            if (target) target.dataset.lightTone = tone;
        });
    });

    if (prefersReducedMotion() || isTouchPrimary()) return;

    // 2. Specular Sheen Coordinates (ThreeUI Liquid-Metal / Glass Follow)
    document.querySelectorAll('[data-k71-sheen]').forEach((el) => {
        if (el.dataset.k71SheenBound === '1') return;
        el.dataset.k71SheenBound = '1';
        el.addEventListener('pointermove', (e) => {
            const r = el.getBoundingClientRect();
            if (!r.width || !r.height) return;
            el.style.setProperty('--k71-mx', `${Math.round(((e.clientX - r.left) / r.width) * 100)}%`);
            el.style.setProperty('--k71-my', `${Math.round(((e.clientY - r.top) / r.height) * 100)}%`);
        }, { passive: true });
    });

    // 3. Tactile Pointer-Pull Magnet Buttons
    document.querySelectorAll('[data-k71-magnet]').forEach((btn) => {
        if (btn.dataset.k71MagnetBound === '1') return;
        btn.dataset.k71MagnetBound = '1';
        btn.style.transition = 'transform 220ms cubic-bezier(0.22, 1, 0.36, 1)';
        btn.addEventListener('mousemove', (e) => {
            const r = btn.getBoundingClientRect();
            const dx = ((e.clientX - r.left) / r.width - 0.5) * 14;
            const dy = ((e.clientY - r.top) / r.height - 0.5) * 10;
            btn.style.transform = `translate3d(${dx.toFixed(1)}px, ${dy.toFixed(1)}px, 0)`;
        });
        btn.addEventListener('mouseleave', () => {
            btn.style.transform = 'translate3d(0,0,0)';
        });
    });

    // 4. Proximity Dock Scale (CSS transition driven cleanly — zero GSAP dependency)
    document.querySelectorAll('[data-k71-dock]').forEach((dock) => {
        if (dock.dataset.k71DockBound === '1') return;
        dock.dataset.k71DockBound = '1';
        const items = Array.from(dock.querySelectorAll('[data-k71-dock-item]'));
        items.forEach((i) => (i.style.transition = 'transform 180ms ease-out'));
        dock.addEventListener('mousemove', (e) => {
            items.forEach((item) => {
                const r = item.getBoundingClientRect();
                const dist = Math.abs(e.clientX - (r.left + r.width / 2));
                const s = Math.max(1, 1.16 - Math.min(dist, 120) / 720);
                item.style.transform = `scale(${s.toFixed(3)})`;
            });
        });
        dock.addEventListener('mouseleave', () => {
            items.forEach((item) => (item.style.transform = 'scale(1)'));
        });
    });

    // 5. Sketchbook-Inspired Optical Magnifier Lens ([data-k71-magnifier])
    document.querySelectorAll('[data-k71-magnifier]').forEach((frame) => {
        if (frame.dataset.k71MagGlassBound === '1') return;
        frame.dataset.k71MagGlassBound = '1';
        const img = frame.querySelector('img');
        if (!img) return;
        const lens = document.createElement('div');
        lens.setAttribute('aria-hidden', 'true');
        lens.style.cssText = 'position:absolute;width:118px;height:118px;border-radius:9999px;pointer-events:none;opacity:0;border:2px solid rgba(255,255,255,0.8);box-shadow:0 12px 30px rgba(0,0,0,0.28);background-repeat:no-repeat;transition:opacity 140ms ease;z-index:20;';
        frame.style.position = 'relative';
        frame.appendChild(lens);

        frame.addEventListener('mousemove', (e) => {
            const r = frame.getBoundingClientRect();
            const px = Math.max(0, Math.min(1, (e.clientX - r.left) / r.width));
            const py = Math.max(0, Math.min(1, (e.clientY - r.top) / r.height));
            lens.style.backgroundImage = `url("${img.currentSrc || img.src}")`;
            lens.style.backgroundSize = `${Math.round(r.width * 2)}px ${Math.round(r.height * 2)}px`;
            lens.style.backgroundPosition = `${Math.round(px * 100)}% ${Math.round(py * 100)}%`;
            lens.style.left = `${Math.round(e.clientX - r.left - 59)}px`;
            lens.style.top = `${Math.round(e.clientY - r.top - 59)}px`;
            lens.style.opacity = '1';
        });
        frame.addEventListener('mouseleave', () => {
            lens.style.opacity = '0';
        });
    });

    // 6. Desktop Cursor Label Pill (RenderLab-inspired)
    const labelTargets = document.querySelectorAll('[data-k71-cursor-label]');
    if (labelTargets.length && !document.getElementById('k71-editorial-cursor')) {
        const pill = document.createElement('div');
        pill.id = 'k71-editorial-cursor';
        pill.setAttribute('aria-hidden', 'true');
        pill.style.cssText = 'position:fixed;top:0;left:0;z-index:90;pointer-events:none;opacity:0;transform:translate(-50%,-50%) scale(0.85);padding:6px 14px;border-radius:9999px;font-size:10px;font-family:ui-monospace,monospace;letter-spacing:0.16em;text-transform:uppercase;background:#111;color:#fff;border:1px solid rgba(255,255,255,0.28);transition:opacity 180ms ease,transform 180ms ease;white-space:nowrap;';
        document.body.appendChild(pill);
        window.addEventListener('mousemove', (e) => {
            pill.style.left = `${e.clientX}px`;
            pill.style.top = `${e.clientY - 22}px`;
        }, { passive: true });
        labelTargets.forEach((el) => {
            el.addEventListener('mouseenter', () => {
                pill.textContent = el.getAttribute('data-k71-cursor-label') || 'VIEW';
                pill.style.opacity = '1';
                pill.style.transform = 'translate(-50%,-50%) scale(1)';
            });
            el.addEventListener('mouseleave', () => {
                pill.style.opacity = '0';
                pill.style.transform = 'translate(-50%,-50%) scale(0.85)';
            });
        });
    }

    // 7. Lightweight 3D Pointer Tilt
    document.querySelectorAll('[data-k71-tilt]').forEach((card) => {
        if (card.dataset.k71TiltBound === '1') return;
        card.dataset.k71TiltBound = '1';
        card.style.transition = 'transform 260ms cubic-bezier(0.22, 1, 0.36, 1)';
        card.addEventListener('mousemove', (e) => {
            const rect = card.getBoundingClientRect();
            if (!rect.width || !rect.height) return;
            const rx = -((e.clientY - rect.top) / rect.height - 0.5) * 8;
            const ry = ((e.clientX - rect.left) / rect.width - 0.5) * 8;
            card.style.transform = `perspective(950px) rotateX(${rx.toFixed(2)}deg) rotateY(${ry.toFixed(2)}deg)`;
        });
        card.addEventListener('mouseleave', () => {
            card.style.transform = 'perspective(950px) rotateX(0deg) rotateY(0deg)';
        });
    });
}
