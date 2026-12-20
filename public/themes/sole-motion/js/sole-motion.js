/* K71 Theme 03: SOLE MOTION
 * Single reusable Three.js sculptural plinth & chevron outsole tread geometry
 * + GSAP ScrollTrigger choreography + real size filter & cart integration.
 */
(function () {
    'use strict';

    var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var root = document.querySelector('.sm-root');
    if (!root) return;

    var intensity = root.dataset.animation || 'cinematic';
    var state = { rafId: 0, renderer: null, scrollProgress: 0, paused: false };

    function showToast(msg) {
        var el = document.getElementById('sm-toast');
        if (!el) return;
        el.textContent = msg;
        el.classList.add('is-show');
        clearTimeout(el._t);
        el._t = setTimeout(function () { el.classList.remove('is-show'); }, 2500);
    }

    function initSoleLabScene() {
        var mount = document.getElementById('sm-webgl-mount');
        if (!mount || prefersReduced || intensity === 'minimal' || typeof window.THREE === 'undefined') {
            return;
        }
        try {
            var isMobile = window.innerWidth < 768;
            var renderer = new THREE.WebGLRenderer({ alpha: true, antialias: !isMobile, powerPreference: 'low-power' });
            renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, isMobile ? 1.5 : 2));
            renderer.setSize(window.innerWidth, window.innerHeight);
            mount.appendChild(renderer.domElement);
            state.renderer = renderer;

            var scene = new THREE.Scene();
            var camera = new THREE.PerspectiveCamera(44, window.innerWidth / window.innerHeight, 0.1, 100);
            camera.position.set(0, 2.2, 8.2);

            scene.add(new THREE.AmbientLight(0xffffff, 0.45));
            var spot = new THREE.DirectionalLight(0xd4ff2b, 0.9);
            spot.position.set(6, 8, 5);
            scene.add(spot);
            var rim = new THREE.DirectionalLight(0xa6acb4, 0.85);
            rim.position.set(-6, 4, -4);
            scene.add(rim);

            // Sculptural circular concrete plinth
            var plinth = new THREE.Mesh(
                new THREE.CylinderGeometry(2.4, 2.65, 0.28, isMobile ? 28 : 48),
                new THREE.MeshStandardMaterial({ color: 0x1a1d21, roughness: 0.72, metalness: 0.24, transparent: true, opacity: 0.78 })
            );
            plinth.position.set(isMobile ? 0 : 1.7, -1.65, -1.5);
            scene.add(plinth);

            // Procedural Outsole Chevron Tread Ribs
            var treadGroup = new THREE.Group();
            var ribGeo = new THREE.BoxGeometry(0.65, 0.06, 0.16);
            var ribMat = new THREE.MeshStandardMaterial({ color: 0xd4ff2b, roughness: 0.35, metalness: 0.35, transparent: true, opacity: 0.45 });
            var rows = isMobile ? 6 : 9;
            for (var r = 0; r < rows; r++) {
                for (var side = -1; side <= 1; side += 2) {
                    var rib = new THREE.Mesh(ribGeo, ribMat);
                    rib.position.set(side * 0.42, 0, (r - rows / 2) * 0.48);
                    rib.rotation.y = side * 0.52;
                    treadGroup.add(rib);
                }
            }
            treadGroup.position.set(isMobile ? 0 : 1.7, -1.42, -1.5);
            scene.add(treadGroup);

            // Speed motion lines (titanium geometric vectors)
            var lineMat = new THREE.LineBasicMaterial({ color: 0xa6acb4, transparent: true, opacity: 0.18 });
            var linesGroup = new THREE.Group();
            var lCount = isMobile ? 8 : 16;
            for (var i = 0; i < lCount; i++) {
                var pts = [
                    new THREE.Vector3(-8 + Math.random() * 4, (Math.random() - 0.5) * 6, -3 - Math.random() * 3),
                    new THREE.Vector3(6 + Math.random() * 4, (Math.random() - 0.5) * 6, -3 - Math.random() * 3)
                ];
                var lGeo = new THREE.BufferGeometry().setFromPoints(pts);
                linesGroup.add(new THREE.Line(lGeo, lineMat));
            }
            scene.add(linesGroup);

            var clock = new THREE.Clock();
            function loop() {
                if (state.paused) return;
                state.rafId = requestAnimationFrame(loop);
                var t = clock.getElapsedTime();
                var sp = state.scrollProgress;

                plinth.rotation.y = t * 0.12 + sp * 2.2;
                treadGroup.rotation.y = -t * 0.08 + sp * 1.6;
                var spread = 1 + sp * 0.55;
                treadGroup.scale.set(spread, 1, spread);
                linesGroup.position.x = Math.sin(t * 0.25) * 0.6 - sp * 1.5;

                camera.position.y = 2.2 - sp * 0.9;
                camera.lookAt(isMobile ? 0 : 0.8, -0.8, -1.5);
                renderer.render(scene, camera);
            }
            loop();

            window.addEventListener('resize', function () {
                if (!state.renderer) return;
                camera.aspect = window.innerWidth / window.innerHeight;
                camera.updateProjectionMatrix();
                state.renderer.setSize(window.innerWidth, window.innerHeight);
            });
            window.addEventListener('scroll', function () {
                var max = Math.max(1, document.body.scrollHeight - window.innerHeight);
                state.scrollProgress = Math.min(1, Math.max(0, window.scrollY / max));
            }, { passive: true });
            document.addEventListener('visibilitychange', function () {
                state.paused = document.hidden;
                if (!state.paused) loop();
            });
            window.addEventListener('beforeunload', function () {
                cancelAnimationFrame(state.rafId);
                plinth.geometry.dispose(); plinth.material.dispose();
                ribGeo.dispose(); ribMat.dispose(); lineMat.dispose();
                renderer.dispose();
            });
        } catch (e) {}
    }

    function initGsap() {
        if (prefersReduced || intensity === 'minimal' || typeof window.gsap === 'undefined') return;
        try {
            if (typeof window.ScrollTrigger !== 'undefined') gsap.registerPlugin(ScrollTrigger);
            gsap.from('.sm-hero-title', { y: 30, opacity: 0.25, duration: 0.85, ease: 'power3.out', clearProps: 'transform,opacity' });
            gsap.from('.sm-hero-stage', { scale: 0.95, duration: 0.95, ease: 'power3.out', clearProps: 'transform' });
            if (typeof window.ScrollTrigger !== 'undefined') {
                gsap.utils.toArray('.sm-reveal').forEach(function (el) {
                    gsap.from(el, {
                        y: 22, duration: 0.65, ease: 'power2.out', clearProps: 'transform',
                        scrollTrigger: { trigger: el, start: 'top 88%', once: true }
                    });
                });
            }
        } catch (e) {}
    }

    function initChromeAndFilters() {
        var header = document.querySelector('.sm-header');
        if (header) {
            var sync = function () { header.classList.toggle('is-scrolled', window.scrollY > 24); };
            sync();
            window.addEventListener('scroll', sync, { passive: true });
        }

        var drawer = document.getElementById('sm-drawer');
        document.querySelectorAll('[data-sm-menu-open]').forEach(function (b) {
            b.addEventListener('click', function () { if (drawer) { drawer.classList.add('is-open'); document.body.style.overflow = 'hidden'; } });
        });
        document.querySelectorAll('[data-sm-menu-close]').forEach(function (b) {
            b.addEventListener('click', function () { if (drawer) { drawer.classList.remove('is-open'); document.body.style.overflow = ''; } });
        });

        var qInput = document.getElementById('sm-filter-q');
        var sizeBtns = document.querySelectorAll('[data-sm-size-filter]');
        var cards = document.querySelectorAll('[data-sm-card]');
        var activeSize = '';

        function filter() {
            var q = ((qInput && qInput.value) || '').trim().toLowerCase();
            cards.forEach(function (c) {
                var title = (c.dataset.title || '').toLowerCase();
                var sizes = (c.dataset.sizes || '').toLowerCase();
                var ok = (!q || title.indexOf(q) !== -1) && (!activeSize || sizes.indexOf(activeSize) !== -1);
                c.style.display = ok ? '' : 'none';
            });
        }

        if (qInput) qInput.addEventListener('input', filter);
        sizeBtns.forEach(function (b) {
            b.addEventListener('click', function () {
                var sz = (b.dataset.smSizeFilter || '').toLowerCase();
                activeSize = activeSize === sz ? '' : sz;
                sizeBtns.forEach(function (x) { x.classList.toggle('is-on', (x.dataset.smSizeFilter || '').toLowerCase() === activeSize && activeSize !== ''); });
                filter();
            });
        });
    }

    function initCommerce() {
        var csrf = root.dataset.csrf || '';
        var cartUrl = root.dataset.cartUrl || '';
        var checkoutUrl = root.dataset.checkoutUrl || '';

        var mainImg = document.getElementById('sm-pdp-main-img');
        document.querySelectorAll('[data-sm-thumb]').forEach(function (t) {
            t.addEventListener('click', function () {
                document.querySelectorAll('[data-sm-thumb]').forEach(function (x) { x.classList.remove('is-on'); });
                t.classList.add('is-on');
                if (mainImg && t.dataset.smThumb) mainImg.src = t.dataset.smThumb;
            });
        });

        var priceEl = document.getElementById('sm-pdp-price');
        document.querySelectorAll('[data-sm-variant]').forEach(function (b) {
            b.addEventListener('click', function () {
                if (b.disabled) return;
                document.querySelectorAll('[data-sm-variant]').forEach(function (x) { x.classList.remove('is-on'); });
                b.classList.add('is-on');
                document.querySelectorAll('[data-sm-pdp-action]').forEach(function (a) { a.dataset.variantId = b.dataset.smVariant || ''; });
                if (priceEl && b.dataset.price) priceEl.textContent = b.dataset.price;
            });
        });

        document.querySelectorAll('[data-sm-atc]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (btn.dataset.demo === '1' || !cartUrl || !btn.dataset.productId) {
                    showToast('Added to bag (demo preview)');
                    return;
                }
                if (btn.dataset.requireVariant === '1' && !btn.dataset.variantId) {
                    showToast('Select your shoe size first');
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
                          document.querySelectorAll('[data-sm-bag]').forEach(function (el) { el.textContent = String(d.cart_count); });
                      }
                      if (btn.dataset.buyNow === '1' && checkoutUrl) {
                          window.location.href = checkoutUrl;
                          return;
                      }
                      showToast((d && d.message) || 'ADDED TO BAG');
                  }).finally(function () { btn.disabled = false; btn.textContent = orig; });
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initChromeAndFilters();
        initCommerce();
        initSoleLabScene();
        initGsap();
    });
})();
