/* K71 Theme 02: ATELIER MOTION
 * Unified Three.js sculptural cloth-ribbon renderer + GSAP ScrollTrigger choreography.
 * Modular controllers with full disposal, reduced-motion, and WebGL fallback safety.
 */
(function () {
    'use strict';

    var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var root = document.querySelector('.am-root');
    if (!root) return;

    var intensity = root.dataset.animation || 'cinematic';
    var state = {
        rafId: 0,
        renderer: null,
        scrollProgress: 0,
        pointerX: 0,
        pointerY: 0,
        gsapCtx: null,
        paused: false
    };

    function showToast(msg) {
        var el = document.getElementById('am-toast');
        if (!el) return;
        el.textContent = msg;
        el.classList.add('is-show');
        clearTimeout(el._t);
        el._t = setTimeout(function () { el.classList.remove('is-show'); }, 2600);
    }

    /* ── Module 1: fashionSceneManager + fabricMotionController (Single WebGL Renderer) ── */
    function initFashionScene() {
        var mount = document.getElementById('am-webgl-mount');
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
            var camera = new THREE.PerspectiveCamera(42, window.innerWidth / window.innerHeight, 0.1, 100);
            camera.position.set(0, 0, 7.5);

            // Studio fashion lighting (warm ivory key + oxblood rim)
            var ambient = new THREE.AmbientLight(0xf7f3ed, 0.9);
            scene.add(ambient);

            var keyLight = new THREE.DirectionalLight(0xfffdf9, 1.15);
            keyLight.position.set(5, 6, 5);
            scene.add(keyLight);

            var rimLight = new THREE.DirectionalLight(0x6e1f2a, 0.85);
            rimLight.position.set(-5, -3, 3);
            scene.add(rimLight);

            // Sculptural Silk Ribbon Mesh 1 (undulating cloth plane)
            var segX = isMobile ? 30 : 56;
            var segY = isMobile ? 10 : 18;
            var geo1 = new THREE.PlaneGeometry(11.5, 2.35, segX, segY);
            var basePos1 = Float32Array.from(geo1.attributes.position.array);
            var mat1 = new THREE.MeshStandardMaterial({
                color: 0xd8cfc4,
                roughness: 0.42,
                metalness: 0.08,
                side: THREE.DoubleSide,
                transparent: true,
                opacity: root.dataset.amMode === 'dark' ? 0.32 : 0.42
            });
            var ribbon1 = new THREE.Mesh(geo1, mat1);
            ribbon1.rotation.set(0.38, -0.25, -0.24);
            ribbon1.position.set(1.2, 0.7, -0.8);
            scene.add(ribbon1);

            // Sculptural Oxblood Accent Ribbon Mesh 2
            var geo2 = new THREE.PlaneGeometry(9.5, 1.15, segX, segY);
            var basePos2 = Float32Array.from(geo2.attributes.position.array);
            var mat2 = new THREE.MeshStandardMaterial({
                color: 0x6e1f2a,
                roughness: 0.48,
                metalness: 0.14,
                side: THREE.DoubleSide,
                transparent: true,
                opacity: root.dataset.amMode === 'dark' ? 0.38 : 0.24
            });
            var ribbon2 = new THREE.Mesh(geo2, mat2);
            ribbon2.rotation.set(-0.28, 0.35, 0.32);
            ribbon2.position.set(-1.5, -1.2, -1.8);
            scene.add(ribbon2);

            // Subtle studio dust motes
            var pCount = isMobile ? 28 : 64;
            var pGeo = new THREE.BufferGeometry();
            var pPos = new Float32Array(pCount * 3);
            for (var i = 0; i < pCount; i++) {
                pPos[i * 3] = (Math.random() - 0.5) * 14;
                pPos[i * 3 + 1] = (Math.random() - 0.5) * 9;
                pPos[i * 3 + 2] = (Math.random() - 0.5) * 6;
            }
            pGeo.setAttribute('position', new THREE.BufferAttribute(pPos, 3));
            var pMat = new THREE.PointsMaterial({ color: 0xb9aea2, size: 0.045, transparent: true, opacity: 0.55 });
            var dust = new THREE.Points(pGeo, pMat);
            scene.add(dust);

            var speedMul = intensity === 'subtle' ? 0.5 : 1.0;

            function displaceCloth(geometry, baseArr, time, amp, phase) {
                var pos = geometry.attributes.position;
                for (var k = 0; k < pos.count; k++) {
                    var bx = baseArr[k * 3];
                    var by = baseArr[k * 3 + 1];
                    var wave = Math.sin(bx * 0.62 + time * 1.15 + phase) * amp
                        + Math.cos(by * 1.4 + time * 0.85 + phase) * (amp * 0.45);
                    pos.setZ(k, wave);
                }
                pos.needsUpdate = true;
            }

            var clock = new THREE.Clock();
            function renderLoop() {
                if (state.paused) return;
                state.rafId = requestAnimationFrame(renderLoop);
                var t = clock.getElapsedTime() * speedMul;
                var sp = state.scrollProgress;

                displaceCloth(geo1, basePos1, t, 0.46, sp * 4.2);
                displaceCloth(geo2, basePos2, t * 0.82, 0.34, -sp * 3.5 + 1.8);

                ribbon1.rotation.z = -0.24 + sp * 0.42 + state.pointerX * 0.06;
                ribbon1.position.y = 0.7 - sp * 1.6 + state.pointerY * 0.25;
                ribbon2.rotation.z = 0.32 - sp * 0.38;
                ribbon2.position.y = -1.2 + sp * 1.9;
                dust.rotation.y = t * 0.02 + sp * 0.25;

                camera.position.x += (state.pointerX * 0.35 - camera.position.x) * 0.04;
                camera.position.y += (-state.pointerY * 0.22 - camera.position.y) * 0.04;
                camera.lookAt(0, 0, -1);

                renderer.render(scene, camera);
            }
            renderLoop();

            window.addEventListener('resize', function () {
                if (!state.renderer) return;
                camera.aspect = window.innerWidth / window.innerHeight;
                camera.updateProjectionMatrix();
                state.renderer.setSize(window.innerWidth, window.innerHeight);
            });

            document.addEventListener('visibilitychange', function () {
                state.paused = document.hidden;
                if (!state.paused) renderLoop();
            });

            window.addEventListener('pointermove', function (e) {
                state.pointerX = (e.clientX / window.innerWidth - 0.5) * 2;
                state.pointerY = (e.clientY / window.innerHeight - 0.5) * 2;
            }, { passive: true });

            window.addEventListener('scroll', function () {
                var max = Math.max(1, document.body.scrollHeight - window.innerHeight);
                state.scrollProgress = Math.min(1, Math.max(0, window.scrollY / max));
            }, { passive: true });

            window.addEventListener('beforeunload', function () {
                cancelAnimationFrame(state.rafId);
                geo1.dispose(); geo2.dispose(); pGeo.dispose();
                mat1.dispose(); mat2.dispose(); pMat.dispose();
                renderer.dispose();
            });
        } catch (err) {
            // Graceful CSS fallback already visible underneath
        }
    }

    /* ── Module 2: GSAP ScrollTrigger Choreography ── */
    function initGsapChoreography() {
        if (prefersReduced || intensity === 'minimal' || typeof window.gsap === 'undefined') {
            return;
        }
        try {
            if (typeof window.ScrollTrigger !== 'undefined') {
                gsap.registerPlugin(ScrollTrigger);
            }
            state.gsapCtx = gsap.context(function () {
                // fashionHeroTimeline
                gsap.from('.am-hero-title', { y: 28, opacity: 0.25, duration: 0.9, ease: 'power3.out', clearProps: 'transform,opacity' });
                gsap.from('.am-hero-frame', { scale: 0.96, duration: 1.0, ease: 'power3.out', clearProps: 'transform' });

                if (typeof window.ScrollTrigger !== 'undefined') {
                    // runwaySceneTimeline
                    gsap.fromTo('.am-runway-frame',
                        { scale: 0.9 },
                        {
                            scale: 1,
                            ease: 'none',
                            scrollTrigger: { trigger: '.am-runway', start: 'top 85%', end: 'center center', scrub: 0.6 }
                        }
                    );
                    // campaignRevealTimeline
                    gsap.utils.toArray('.am-reveal').forEach(function (el) {
                        gsap.from(el, {
                            y: 26,
                            duration: 0.75,
                            ease: 'power2.out',
                            clearProps: 'transform',
                            scrollTrigger: { trigger: el, start: 'top 88%', once: true }
                        });
                    });
                }
            }, root);
        } catch (e) {}
    }

    /* ── Module 3: Header Scroll State, Drawer & Light/Dark Toggle ── */
    function initChrome() {
        var header = document.querySelector('.am-header');
        if (header) {
            var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 30); };
            onScroll();
            window.addEventListener('scroll', onScroll, { passive: true });
        }

        var drawer = document.getElementById('am-drawer');
        document.querySelectorAll('[data-am-menu-open]').forEach(function (b) {
            b.addEventListener('click', function () {
                if (drawer) { drawer.classList.add('is-open'); document.body.style.overflow = 'hidden'; }
            });
        });
        document.querySelectorAll('[data-am-menu-close]').forEach(function (b) {
            b.addEventListener('click', function () {
                if (drawer) { drawer.classList.remove('is-open'); document.body.style.overflow = ''; }
            });
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && drawer) { drawer.classList.remove('is-open'); document.body.style.overflow = ''; }
        });

        var modeBtn = document.querySelector('[data-am-mode-toggle]');
        if (modeBtn) {
            modeBtn.addEventListener('click', function () {
                var next = root.getAttribute('data-am-mode') === 'dark' ? 'light' : 'dark';
                root.setAttribute('data-am-mode', next);
                modeBtn.textContent = next === 'dark' ? 'IVORY' : 'ESPRESSO';
            });
        }
    }

    /* ── Module 4: Real Shop Filters (Search / Category / Size) ── */
    function initShopFilters() {
        var qInput = document.getElementById('am-filter-q');
        var catSel = document.getElementById('am-filter-cat');
        var sizeSel = document.getElementById('am-filter-size');
        var cards = document.querySelectorAll('[data-am-shop-card]');
        if (!cards.length) return;

        function apply() {
            var q = ((qInput && qInput.value) || '').trim().toLowerCase();
            var cat = ((catSel && catSel.value) || '').trim().toLowerCase();
            var sz = ((sizeSel && sizeSel.value) || '').trim().toLowerCase();
            var visible = 0;

            cards.forEach(function (c) {
                var title = (c.dataset.title || '').toLowerCase();
                var cCat = (c.dataset.cat || '').toLowerCase();
                var cSizes = (c.dataset.sizes || '').toLowerCase();
                var ok = (!q || title.indexOf(q) !== -1)
                    && (!cat || cCat === cat)
                    && (!sz || cSizes.indexOf(sz) !== -1);
                c.style.display = ok ? '' : 'none';
                if (ok) visible++;
            });

            var countEl = document.getElementById('am-filter-count');
            if (countEl) countEl.textContent = visible + ' PIECES';
        }

        [qInput, catSel, sizeSel].forEach(function (el) {
            if (el) el.addEventListener('input', apply);
            if (el) el.addEventListener('change', apply);
        });
    }

    /* ── Module 5: Cart Add & Explicit PDP Variant Validation ── */
    function initCommerce() {
        var csrf = root.dataset.csrf || '';
        var cartUrl = root.dataset.cartUrl || '';
        var checkoutUrl = root.dataset.checkoutUrl || '';

        // PDP Gallery
        var mainImg = document.getElementById('am-pdp-main-img');
        document.querySelectorAll('[data-am-thumb]').forEach(function (t) {
            t.addEventListener('click', function () {
                document.querySelectorAll('[data-am-thumb]').forEach(function (x) { x.classList.remove('is-on'); });
                t.classList.add('is-on');
                if (mainImg && t.dataset.amThumb) mainImg.src = t.dataset.amThumb;
            });
        });

        // PDP Explicit Variant Selection
        var priceEl = document.getElementById('am-pdp-price-val');
        document.querySelectorAll('[data-am-variant]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (btn.disabled) return;
                document.querySelectorAll('[data-am-variant]').forEach(function (x) { x.classList.remove('is-on'); });
                btn.classList.add('is-on');
                document.querySelectorAll('[data-am-pdp-action]').forEach(function (a) {
                    a.dataset.variantId = btn.dataset.amVariant || '';
                });
                if (priceEl && btn.dataset.price) priceEl.textContent = btn.dataset.price;
            });
        });

        // Add to Bag / Buy Now
        document.querySelectorAll('[data-am-atc]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (btn.dataset.demo === '1' || !cartUrl || !btn.dataset.productId) {
                    showToast('Added to bag (demo preview)');
                    return;
                }
                if (btn.dataset.requireVariant === '1' && !btn.dataset.variantId) {
                    showToast('Please select a size or variant first');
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
                        quantity: Number(btn.dataset.qty || 1)
                    })
                })
                .then(function (r) { return r.json().catch(function () { return {}; }); })
                .then(function (d) {
                    if (d && typeof d.cart_count !== 'undefined') {
                        document.querySelectorAll('[data-am-bag]').forEach(function (el) { el.textContent = String(d.cart_count); });
                    }
                    if (btn.dataset.buyNow === '1' && checkoutUrl) {
                        window.location.href = checkoutUrl;
                        return;
                    }
                    showToast((d && d.message) || 'Added to your bag');
                })
                .catch(function () { showToast('Could not add item. Try again.'); })
                .finally(function () { btn.disabled = false; btn.textContent = orig; });
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initChrome();
        initShopFilters();
        initCommerce();
        initFashionScene();
        initGsapChoreography();
    });
})();
