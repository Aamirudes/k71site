/**
 * K71 Bespoke Storefront Feature Router (< 2 KB)
 * Dynamically code-splits WebGL/Three.js scenes, GSAP motion choreography, and
 * interactive UI modules ONLY when the active theme template uses them.
 * Earth & Grain (layout.blade.php) NEVER loads this entrypoint.
 */

const prefersReduced = () =>
    typeof window !== 'undefined' &&
    window.matchMedia &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

async function bootBespokeStage() {
    if (document.querySelector('[data-k71-theme="oscuro-atelier"]')) {
        import('./k71-modules/oscuro-atelier-fx.js').then((m) => m.mountOscuroAtelier()).catch(() => {});
    }

    const has3D = Boolean(document.querySelector('[data-k71-3d-stage]'));
    const hasMotion = Boolean(
        document.querySelector('[data-k71-hscroll], [data-k71-kinetic-marquee], [data-k71-wipe], [data-k71-parallax-y], [data-k71-stagger-reveal]')
    );
    const hasInteractive = Boolean(
        document.querySelector('[data-k71-magnet], [data-k71-sheen], [data-k71-dock], [data-k71-cursor-label], [data-k71-magnifier], [data-k71-tilt], [data-k71-view-toggle], [data-k71-tab-btn], [data-k71-wash-btn]')
    );

    if (hasInteractive) {
        import('./k71-modules/interactive-fx.js').then((m) => m.mountInteractiveFx()).catch(() => {});
    }

    if (hasMotion) {
        import('./k71-modules/motion-stage.js').then((m) => m.mountMotionStage()).catch(() => {});
    }

    if (has3D && !prefersReduced()) {
        import('./k71-modules/webgl-scenes.js').then((m) => m.mountThreeStages()).catch(() => {});
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootBespokeStage, { once: true });
} else {
    bootBespokeStage();
}
