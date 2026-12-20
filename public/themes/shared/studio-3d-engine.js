/* K71 Studio 3D Engine — 19 Distinct Procedural Three.js Scenes
 * Single unified WebGL renderer per page, GPU-safe disposal, visibility pause,
 * mobile scaling, reduced-motion & WebGL-unavailable fallback.
 */
(function () {
    'use strict';

    var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var root = document.querySelector('[data-k71-3d-scene]');
    if (!root) return;

    var sceneType = root.getAttribute('data-k71-3d-scene') || 'torus';
    var accentHex = root.getAttribute('data-k71-3d-accent') || '#d4af37';
    var bgMode = root.getAttribute('data-k71-3d-mode') || 'dark';
    var intensity = root.getAttribute('data-k71-3d-intensity') || 'cinematic';
    var accentColor = parseInt(accentHex.replace('#', ''), 16) || 0xd4af37;

    function toast(msg) {
        var el = document.getElementById('k71-3d-toast');
        if (!el) return;
        el.textContent = msg;
        el.classList.add('is-show');
        clearTimeout(el._t);
        el._t = setTimeout(function () { el.classList.remove('is-show'); }, 2400);
    }

    function initCommerce() {
        var csrf = root.dataset.csrf || '';
        var cartUrl = root.dataset.cartUrl || '';
        var checkoutUrl = root.dataset.checkoutUrl || '';

        // Header scroll state
        var hdr = document.querySelector('.k3d-header');
        if (hdr) {
            var syncH = function () { hdr.classList.toggle('is-scrolled', window.scrollY > 24); };
            syncH();
            window.addEventListener('scroll', syncH, { passive: true });
        }

        // Gallery thumbs
        var mainImg = document.getElementById('k3d-pdp-main');
        document.querySelectorAll('[data-k3d-thumb]').forEach(function (t) {
            t.addEventListener('click', function () {
                document.querySelectorAll('[data-k3d-thumb]').forEach(function (x) { x.classList.remove('is-on'); });
                t.classList.add('is-on');
                if (mainImg && t.dataset.k3dThumb) mainImg.src = t.dataset.k3dThumb;
            });
        });

        // Variant pills
        var priceEl = document.getElementById('k3d-pdp-price');
        document.querySelectorAll('[data-k3d-variant]').forEach(function (b) {
            b.addEventListener('click', function () {
                if (b.disabled) return;
                document.querySelectorAll('[data-k3d-variant]').forEach(function (x) { x.classList.remove('is-on'); });
                b.classList.add('is-on');
                document.querySelectorAll('[data-k3d-pdp-btn]').forEach(function (a) { a.dataset.variantId = b.dataset.k3dVariant || ''; });
                if (priceEl && b.dataset.price) priceEl.textContent = b.dataset.price;
            });
        });

        // Category/search filter
        var qEl = document.getElementById('k3d-search');
        var cards = document.querySelectorAll('[data-k3d-card]');
        if (qEl && cards.length) {
            qEl.addEventListener('input', function () {
                var q = qEl.value.trim().toLowerCase();
                cards.forEach(function (c) {
                    c.style.display = (!q || (c.dataset.title || '').toLowerCase().indexOf(q) !== -1) ? '' : 'none';
                });
            });
        }

        // Cart add / Buy Now
        document.querySelectorAll('[data-k3d-atc]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (btn.dataset.demo === '1' || !cartUrl || !btn.dataset.productId) {
                    toast('Added to bag (demo preview)');
                    return;
                }
                if (btn.dataset.requireVariant === '1' && !btn.dataset.variantId) {
                    toast('Please select an option first');
                    return;
                }
                var orig = btn.textContent;
                btn.disabled = true;
                btn.textContent = 'ADDING…';
                fetch(cartUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({
                        product_id: Number(btn.dataset.productId),
                        variant_id: btn.dataset.variantId ? Number(btn.dataset.variantId) : null,
                        quantity: 1
                    })
                }).then(function (r) { return r.json().catch(function () { return {}; }); })
                  .then(function (d) {
                      if (d && typeof d.cart_count !== 'undefined') {
                          document.querySelectorAll('[data-k3d-bag]').forEach(function (el) { el.textContent = String(d.cart_count); });
                      }
                      if (btn.dataset.buyNow === '1' && checkoutUrl) {
                          window.location.href = checkoutUrl;
                          return;
                      }
                      toast((d && d.message) || 'Added to bag');
                  }).finally(function () { btn.disabled = false; btn.textContent = orig; });
            });
        });
    }

    function init3D() {
        var mount = document.getElementById('k3d-webgl');
        if (!mount || prefersReduced || intensity === 'minimal' || typeof window.THREE === 'undefined') return;

        try {
            var isMob = window.innerWidth < 768;
            var renderer = new THREE.WebGLRenderer({ alpha: true, antialias: !isMob, powerPreference: 'low-power' });
            renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, isMob ? 1.5 : 2));
            renderer.setSize(window.innerWidth, window.innerHeight);
            mount.appendChild(renderer.domElement);

            var scene = new THREE.Scene();
            var camera = new THREE.PerspectiveCamera(44, window.innerWidth / window.innerHeight, 0.1, 100);
            camera.position.set(0, 0.6, isMob ? 9.2 : 7.4);

            scene.add(new THREE.AmbientLight(bgMode === 'light' ? 0xffffff : 0xcccccc, bgMode === 'light' ? 0.95 : 0.65));
            var key = new THREE.DirectionalLight(0xffffff, 1.15);
            key.position.set(6, 7, 6);
            scene.add(key);
            var rim = new THREE.DirectionalLight(accentColor, 1.35);
            rim.position.set(-6, -3, 4);
            scene.add(rim);

            var group = new THREE.Group();
            group.position.set(isMob ? 0 : 1.9, isMob ? -0.6 : 0, -0.8);
            scene.add(group);

            var matAccent = new THREE.MeshStandardMaterial({ color: accentColor, roughness: 0.28, metalness: 0.65, transparent: true, opacity: bgMode === 'light' ? 0.55 : 0.72 });
            var matWire = new THREE.MeshBasicMaterial({ color: accentColor, wireframe: true, transparent: true, opacity: 0.28 });
            var matGlass = new THREE.MeshPhysicalMaterial({ color: accentColor, roughness: 0.12, metalness: 0.1, transparent: true, opacity: 0.42 });
            var matSolid = new THREE.MeshStandardMaterial({ color: bgMode === 'light' ? 0x262626 : 0x222226, roughness: 0.55, metalness: 0.45, transparent: true, opacity: 0.78 });

            var extraTick = null;

            switch (sceneType) {
                case 'ember': // kairo-ember
                    var ring = new THREE.Mesh(new THREE.TorusKnotGeometry(1.5, 0.28, 72, 12), matAccent);
                    group.add(ring);
                    var pc = isMob ? 50 : 110;
                    var pg = new THREE.BufferGeometry(), pp = new Float32Array(pc * 3);
                    for (var i = 0; i < pc; i++) { pp[i*3]=(Math.random()-0.5)*7; pp[i*3+1]=(Math.random()-0.5)*7; pp[i*3+2]=(Math.random()-0.5)*5; }
                    pg.setAttribute('position', new THREE.BufferAttribute(pp, 3));
                    var pts = new THREE.Points(pg, new THREE.PointsMaterial({ color: accentColor, size: 0.08, transparent: true, opacity: 0.85 }));
                    group.add(pts);
                    extraTick = function (t) { ring.rotation.x = t * 0.25; ring.rotation.y = t * 0.35; pts.position.y = Math.sin(t) * 0.3; };
                    break;
                case 'turntable': // saffron-table
                    var base = new THREE.Mesh(new THREE.CylinderGeometry(2.1, 2.3, 0.22, 48), matSolid);
                    base.position.y = -0.8;
                    var bowl = new THREE.Mesh(new THREE.TorusGeometry(1.4, 0.34, 18, 48), matAccent);
                    bowl.rotation.x = Math.PI / 2;
                    group.add(base, bowl);
                    for (var s = 0; s < 6; s++) {
                        var sp = new THREE.Mesh(new THREE.SphereGeometry(0.24, 18, 18), matAccent);
                        sp.position.set(Math.cos(s * Math.PI / 3) * 1.35, -0.35, Math.sin(s * Math.PI / 3) * 1.35);
                        group.add(sp);
                    }
                    extraTick = function (t) { group.rotation.y = t * 0.3; group.rotation.x = 0.28; };
                    break;
                case 'zenrings': // matcha-atelier
                    for (var z = 0; z < 4; z++) {
                        var zr = new THREE.Mesh(new THREE.TorusGeometry(1.0 + z * 0.45, 0.045, 16, 64), z % 2 === 0 ? matAccent : matSolid);
                        zr.rotation.set(z * 0.45, z * 0.3, 0);
                        group.add(zr);
                    }
                    extraTick = function (t) { group.children.forEach(function (c, idx) { c.rotation.x = t * (0.14 + idx * 0.04); c.rotation.y = t * 0.2; }); };
                    break;
                case 'windtunnel': // apex-turbo
                    for (var w = 0; w < 10; w++) {
                        var curve = new THREE.Mesh(new THREE.BoxGeometry(6.5, 0.05, 0.08), w % 3 === 0 ? matAccent : matWire);
                        curve.position.set(0, (w - 4.5) * 0.42, (Math.random() - 0.5) * 1.5);
                        group.add(curve);
                    }
                    var wing = new THREE.Mesh(new THREE.OctahedronGeometry(1.4, 0), matSolid);
                    wing.scale.set(1.6, 0.4, 0.8);
                    group.add(wing);
                    extraTick = function (t) { group.rotation.y = t * 0.25; wing.rotation.z = Math.sin(t) * 0.15; };
                    break;
                case 'rotor': // aero-foundry
                    var disc = new THREE.Mesh(new THREE.CylinderGeometry(2.0, 2.0, 0.2, 40), matSolid);
                    disc.rotation.x = Math.PI / 2;
                    var outer = new THREE.Mesh(new THREE.TorusGeometry(2.05, 0.08, 12, 48), matAccent);
                    group.add(disc, outer);
                    for (var k = 0; k < 12; k++) {
                        var fin = new THREE.Mesh(new THREE.BoxGeometry(0.14, 1.3, 0.34), matAccent);
                        var a = (k / 12) * Math.PI * 2;
                        fin.position.set(Math.cos(a) * 1.15, Math.sin(a) * 1.15, 0);
                        fin.rotation.z = a;
                        group.add(fin);
                    }
                    extraTick = function (t) { group.rotation.z = t * 0.55; group.rotation.y = Math.sin(t * 0.4) * 0.35; };
                    break;
                case 'chromehorizon': // chrome-garage
                    var gHelper = new THREE.GridHelper(10, 14, accentColor, accentColor);
                    gHelper.position.y = -1.2;
                    gHelper.material.transparent = true;
                    gHelper.material.opacity = 0.38;
                    var sun = new THREE.Mesh(new THREE.TorusGeometry(1.45, 0.18, 18, 48), matAccent);
                    sun.position.y = 0.4;
                    group.add(gHelper, sun);
                    extraTick = function (t) { sun.rotation.y = t * 0.35; gHelper.position.z = (t * 0.4) % 0.7; };
                    break;
                case 'waveform': // monolith-audio
                    for (var b = 0; b < 13; b++) {
                        var bar = new THREE.Mesh(new THREE.BoxGeometry(0.24, 1.6, 0.24), b % 2 === 0 ? matAccent : matSolid);
                        bar.position.x = (b - 6) * 0.36;
                        group.add(bar);
                    }
                    extraTick = function (t) {
                        group.children.forEach(function (c, idx) { c.scale.y = 0.35 + Math.abs(Math.sin(t * 2.1 + idx * 0.45)) * 1.55; });
                        group.rotation.y = Math.sin(t * 0.28) * 0.35;
                    };
                    break;
                case 'prism': // prism-optics
                    var oct = new THREE.Mesh(new THREE.OctahedronGeometry(1.75, 0), matGlass);
                    var wf = new THREE.Mesh(new THREE.OctahedronGeometry(1.82, 0), matWire);
                    group.add(oct, wf);
                    extraTick = function (t) { oct.rotation.y = t * 0.35; oct.rotation.x = t * 0.2; wf.rotation.y = -t * 0.25; };
                    break;
                case 'ribbonbox': // velvet-ribbon
                    var cube = new THREE.Mesh(new THREE.BoxGeometry(2.1, 2.1, 2.1), matSolid);
                    var r1 = new THREE.Mesh(new THREE.TorusGeometry(1.65, 0.08, 12, 64), matAccent);
                    var r2 = new THREE.Mesh(new THREE.TorusGeometry(1.65, 0.08, 12, 64), matAccent);
                    r2.rotation.y = Math.PI / 2;
                    group.add(cube, r1, r2);
                    extraTick = function (t) { cube.rotation.y = t * 0.22; r1.rotation.x = t * 0.3; r2.rotation.z = -t * 0.3; };
                    break;
                case 'lantern': // starlight-keepsake
                    var core = new THREE.Mesh(new THREE.IcosahedronGeometry(1.3, 0), matAccent);
                    var halo = new THREE.Mesh(new THREE.TorusGeometry(2.0, 0.04, 12, 64), matAccent);
                    halo.rotation.x = 0.9;
                    group.add(core, halo);
                    extraTick = function (t) { core.rotation.y = t * 0.28; halo.rotation.z = t * 0.38; };
                    break;
                case 'flacon': // obsidian-scent
                    var body = new THREE.Mesh(new THREE.CylinderGeometry(0.95, 1.05, 2.3, 8), matGlass);
                    var cap = new THREE.Mesh(new THREE.CylinderGeometry(0.45, 0.45, 0.7, 24), matAccent);
                    cap.position.y = 1.5;
                    group.add(body, cap);
                    extraTick = function (t) { group.rotation.y = t * 0.3; group.position.y = Math.sin(t * 0.9) * 0.16; };
                    break;
                case 'droplets': // petal-serum
                    for (var d = 0; d < 7; d++) {
                        var dr = new THREE.Mesh(new THREE.SphereGeometry(0.32 + (d % 3) * 0.18, 24, 24), d % 2 === 0 ? matGlass : matAccent);
                        dr.position.set(Math.cos(d * 1.1) * 1.5, Math.sin(d * 1.3) * 1.2, (d - 3) * 0.25);
                        group.add(dr);
                    }
                    extraTick = function (t) { group.rotation.y = t * 0.22; group.rotation.z = Math.sin(t * 0.4) * 0.18; };
                    break;
                case 'apothecary': // amber-apothecary
                    for (var ap = 0; ap < 3; ap++) {
                        var cyl = new THREE.Mesh(new THREE.CylinderGeometry(0.52, 0.52, 1.9 + ap * 0.45, 24), ap === 1 ? matAccent : matGlass);
                        cyl.position.set((ap - 1) * 1.35, ap * 0.1 - 0.1, 0);
                        group.add(cyl);
                    }
                    extraTick = function (t) { group.rotation.y = Math.sin(t * 0.35) * 0.45; };
                    break;
                case 'monoliths': // brutalist-loft
                    var m1 = new THREE.Mesh(new THREE.BoxGeometry(1.1, 2.8, 1.1), matSolid); m1.position.x = -0.9;
                    var m2 = new THREE.Mesh(new THREE.BoxGeometry(1.3, 1.6, 1.3), matAccent); m2.position.set(0.6, -0.5, 0.5);
                    var m3 = new THREE.Mesh(new THREE.BoxGeometry(0.8, 2.1, 0.8), matWire); m3.position.set(0.9, 0.8, -0.5);
                    group.add(m1, m2, m3);
                    extraTick = function (t) { group.rotation.y = t * 0.2; };
                    break;
                case 'slats': // nordic-timber
                    for (var sl = 0; sl < 9; sl++) {
                        var slat = new THREE.Mesh(new THREE.BoxGeometry(0.18, 2.8, 0.65), sl % 3 === 0 ? matAccent : matSolid);
                        slat.position.x = (sl - 4) * 0.42;
                        group.add(slat);
                    }
                    extraTick = function (t) { group.rotation.y = Math.sin(t * 0.3) * 0.55; };
                    break;
                case 'museumtorus': // sculpt-form
                    var tor = new THREE.Mesh(new THREE.TorusGeometry(1.45, 0.52, 28, 64), matAccent);
                    var ped = new THREE.Mesh(new THREE.CylinderGeometry(1.1, 1.1, 0.4, 32), matSolid);
                    ped.position.y = -1.9;
                    group.add(tor, ped);
                    extraTick = function (t) { tor.rotation.y = t * 0.32; tor.rotation.x = 0.25 + Math.sin(t * 0.5) * 0.2; };
                    break;
                case 'tourbillon': // chronos-tourbillon
                    var g1 = new THREE.Mesh(new THREE.TorusGeometry(1.9, 0.08, 12, 64), matAccent);
                    var g2 = new THREE.Mesh(new THREE.TorusGeometry(1.3, 0.06, 12, 48), matSolid);
                    var g3 = new THREE.Mesh(new THREE.TorusGeometry(0.75, 0.05, 12, 32), matAccent);
                    var hand = new THREE.Mesh(new THREE.BoxGeometry(0.06, 1.8, 0.06), matAccent);
                    hand.position.y = 0.5;
                    group.add(g1, g2, g3, hand);
                    extraTick = function (t) { g1.rotation.z = t * 0.12; g2.rotation.y = t * 0.38; g3.rotation.x = -t * 0.55; hand.rotation.z = -t * 0.45; };
                    break;
                case 'diamond': // lumiere-facets
                    var dm = new THREE.Mesh(new THREE.OctahedronGeometry(1.85, 0), matGlass);
                    var dmW = new THREE.Mesh(new THREE.OctahedronGeometry(1.9, 0), matWire);
                    group.add(dm, dmW);
                    extraTick = function (t) { dm.rotation.y = t * 0.42; dm.rotation.x = 0.32; dmW.rotation.y = -t * 0.2; };
                    break;
                default: // solstice-gold & fallback
                    var h1 = new THREE.Mesh(new THREE.TorusGeometry(1.65, 0.12, 20, 64), matAccent);
                    var h2 = new THREE.Mesh(new THREE.TorusGeometry(1.15, 0.08, 16, 48), matSolid);
                    h2.rotation.x = Math.PI / 3;
                    var spCore = new THREE.Mesh(new THREE.SphereGeometry(0.45, 24, 24), matAccent);
                    group.add(h1, h2, spCore);
                    extraTick = function (t) { h1.rotation.y = t * 0.28; h2.rotation.z = -t * 0.34; h2.rotation.x = Math.PI / 3 + Math.sin(t * 0.4) * 0.25; };
                    break;
            }

            var clock = new THREE.Clock();
            var raf = 0, paused = false, scrollP = 0;
            function frame() {
                if (paused) return;
                raf = requestAnimationFrame(frame);
                var t = clock.getElapsedTime();
                if (extraTick) extraTick(t);
                camera.position.y = 0.6 - scrollP * 1.1;
                renderer.render(scene, camera);
            }
            frame();

            window.addEventListener('scroll', function () {
                scrollP = Math.min(1, Math.max(0, window.scrollY / Math.max(1, document.body.scrollHeight - window.innerHeight)));
            }, { passive: true });
            window.addEventListener('resize', function () {
                camera.aspect = window.innerWidth / window.innerHeight;
                camera.updateProjectionMatrix();
                renderer.setSize(window.innerWidth, window.innerHeight);
            });
            document.addEventListener('visibilitychange', function () {
                paused = document.hidden;
                if (!paused) frame();
            });
            window.addEventListener('beforeunload', function () {
                cancelAnimationFrame(raf);
                renderer.dispose();
            });
        } catch (e) {}
    }

    document.addEventListener('DOMContentLoaded', function () {
        initCommerce();
        init3D();
    });
})();
