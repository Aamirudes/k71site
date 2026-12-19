/**
 * Tech Galaxy — Unified Three.js Orbital Universe + GSAP ScrollTrigger Engine
 * Single WebGL renderer, mobile-first particle budget, visibility pause,
 * clean disposal, prefers-reduced-motion, and WebGL-less CSS fallback.
 */
(function () {
    'use strict';

    const root = document.querySelector('.tg-root');
    const canvas = document.getElementById('tg-universe-canvas');
    if (!root || !canvas) return;

    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const isMobile = window.innerWidth < 768;
    const intensity = root.dataset.intensity || 'cinematic';
    const accentHex = root.dataset.accent || '#8B5CF6';

    let rafId = null;
    let renderer = null;
    let scene = null;
    let camera = null;
    let scrollProgress = 0;
    let targetProgress = 0;
    let pointerX = 0;
    let pointerY = 0;
    let isHidden = document.hidden;
    let disposed = false;

    const cleanups = [];

    function on(target, event, handler, opts) {
        if (!target) return;
        target.addEventListener(event, handler, opts);
        cleanups.push(() => target.removeEventListener(event, handler, opts));
    }

    function initGSAP() {
        if (prefersReduced || typeof window.gsap === 'undefined') return;

        const gsap = window.gsap;
        const ST = window.ScrollTrigger;
        if (ST) gsap.registerPlugin(ST);

        // Scene 01 — Hero entrance choreography
        const heroLines = root.querySelectorAll('.tg-hero-animate');
        if (heroLines.length) {
            gsap.fromTo(
                heroLines,
                { y: 28, opacity: 0 },
                {
                    y: 0,
                    opacity: 1,
                    duration: intensity === 'subtle' ? 0.65 : 0.9,
                    stagger: 0.08,
                    ease: 'power3.out',
                    clearProps: 'transform',
                }
            );
        }

        if (!ST) return;

        // Global scroll progress driver synced to the single Three.js camera
        ST.create({
            trigger: root,
            start: 'top top',
            end: 'bottom bottom',
            scrub: 0.6,
            onUpdate: (self) => {
                targetProgress = self.progress || 0;
            },
        });

        // Subtle scene-by-scene entrance reveals
        const revealNodes = root.querySelectorAll('[data-tg-reveal]');
        revealNodes.forEach((node) => {
            gsap.fromTo(
                node,
                { y: intensity === 'minimal' ? 12 : 28, opacity: 0 },
                {
                    y: 0,
                    opacity: 1,
                    duration: intensity === 'subtle' ? 0.55 : 0.8,
                    ease: 'power2.out',
                    clearProps: 'transform',
                    scrollTrigger: {
                        trigger: node,
                        start: 'top 86%',
                        once: true,
                    },
                }
            );
        });

        // Hero product stage subtle parallax depth on scroll
        const heroStage = root.querySelector('.tg-hero-frame');
        if (heroStage && intensity !== 'minimal') {
            gsap.to(heroStage, {
                y: isMobile ? -20 : -44,
                scale: 0.95,
                ease: 'none',
                scrollTrigger: {
                    trigger: '#tg-hero',
                    start: 'top top',
                    end: 'bottom top',
                    scrub: true,
                },
            });
        }
    }

    function createParticleTexture() {
        const c = document.createElement('canvas');
        c.width = 64;
        c.height = 64;
        const ctx = c.getContext('2d');
        const g = ctx.createRadialGradient(32, 32, 2, 32, 32, 30);
        g.addColorStop(0, 'rgba(255,255,255,1)');
        g.addColorStop(0.45, 'rgba(220,225,255,0.55)');
        g.addColorStop(1, 'rgba(255,255,255,0)');
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, 64, 64);
        return new window.THREE.CanvasTexture(c);
    }

    function initThree() {
        if (typeof window.THREE === 'undefined') {
            root.classList.add('tg-webgl-fallback');
            return;
        }

        const THREE = window.THREE;
        try {
            renderer = new THREE.WebGLRenderer({
                canvas,
                antialias: !isMobile,
                alpha: true,
                powerPreference: isMobile ? 'default' : 'high-performance',
            });
        } catch (err) {
            root.classList.add('tg-webgl-fallback');
            return;
        }

        const width = window.innerWidth;
        const height = window.innerHeight;
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, isMobile ? 1.5 : 2));
        renderer.setSize(width, height, false);

        scene = new THREE.Scene();
        camera = new THREE.PerspectiveCamera(isMobile ? 48 : 42, Math.max(width, 1) / Math.max(height, 1), 0.1, 100);
        camera.position.set(0, 0.25, isMobile ? 8.2 : 6.8);

        const accentColor = new THREE.Color(accentHex);

        // Restrained studio lighting
        const ambient = new THREE.AmbientLight(0xffffff, 0.48);
        scene.add(ambient);

        const keyLight = new THREE.DirectionalLight(0xffffff, 1.35);
        keyLight.position.set(4, 5, 6);
        scene.add(keyLight);

        const rimLight = new THREE.PointLight(accentColor, 2.2, 18);
        rimLight.position.set(-4.5, 1.5, 2.8);
        scene.add(rimLight);

        const coolFill = new THREE.PointLight(0x94a3b8, 1.1, 16);
        coolFill.position.set(4.5, -2.5, 3);
        scene.add(coolFill);

        // Central Orbital Universe Group
        const universe = new THREE.Group();
        scene.add(universe);

        // Faceted metallic prism core
        const coreGeo = new THREE.IcosahedronGeometry(isMobile ? 0.92 : 1.05, 1);
        const coreMat = new THREE.MeshStandardMaterial({
            color: 0x161926,
            metalness: 0.85,
            roughness: 0.24,
            emissive: accentColor,
            emissiveIntensity: 0.12,
        });
        const coreMesh = new THREE.Mesh(coreGeo, coreMat);
        universe.add(coreMesh);

        // Geodesic outer wireframe shell
        const wireGeo = new THREE.IcosahedronGeometry(isMobile ? 1.18 : 1.34, 1);
        const wireMat = new THREE.MeshBasicMaterial({
            color: 0xc9d1e0,
            wireframe: true,
            transparent: true,
            opacity: 0.16,
        });
        const wireMesh = new THREE.Mesh(wireGeo, wireMat);
        universe.add(wireMesh);

        // 3 Tilted Concentric Metallic Orbital Rings
        const ringMatSilver = new THREE.MeshStandardMaterial({
            color: 0xcfd6e6,
            metalness: 0.9,
            roughness: 0.22,
            transparent: true,
            opacity: 0.52,
        });
        const ringMatAccent = new THREE.MeshStandardMaterial({
            color: accentColor,
            emissive: accentColor,
            emissiveIntensity: 0.55,
            metalness: 0.7,
            roughness: 0.2,
            transparent: true,
            opacity: 0.65,
        });

        const ring1 = new THREE.Mesh(new THREE.TorusGeometry(2.15, 0.014, 14, 96), ringMatSilver);
        ring1.rotation.x = Math.PI * 0.42;
        ring1.rotation.y = 0.22;
        universe.add(ring1);

        const ring2 = new THREE.Mesh(new THREE.TorusGeometry(2.82, 0.016, 14, 110), ringMatAccent);
        ring2.rotation.x = Math.PI * 0.36;
        ring2.rotation.y = -0.38;
        universe.add(ring2);

        const ring3 = new THREE.Mesh(new THREE.TorusGeometry(3.6, 0.01, 10, 110), ringMatSilver);
        ring3.rotation.x = Math.PI * 0.48;
        ring3.rotation.z = 0.25;
        universe.add(ring3);

        // Orbiting telemetry node spheres
        const nodeGeo = new THREE.SphereGeometry(0.055, 16, 16);
        const nodeMat = new THREE.MeshBasicMaterial({ color: 0xffffff });
        const node1 = new THREE.Mesh(nodeGeo, nodeMat);
        node1.position.set(2.15, 0, 0);
        ring1.add(node1);

        const node2 = new THREE.Mesh(nodeGeo, new THREE.MeshBasicMaterial({ color: accentColor }));
        node2.position.set(-2.82, 0, 0);
        ring2.add(node2);

        // Lightweight depth starfield
        const starCount = isMobile ? 260 : 680;
        const positions = new Float32Array(starCount * 3);
        for (let i = 0; i < starCount; i++) {
            positions[i * 3] = (Math.random() - 0.5) * 26;
            positions[i * 3 + 1] = (Math.random() - 0.5) * 20;
            positions[i * 3 + 2] = (Math.random() - 0.5) * 18 - 4;
        }
        const starGeo = new THREE.BufferGeometry();
        starGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
        const starMat = new THREE.PointsMaterial({
            size: isMobile ? 0.09 : 0.075,
            map: createParticleTexture(),
            transparent: true,
            opacity: 0.55,
            depthWrite: false,
            blending: THREE.AdditiveBlending,
        });
        const stars = new THREE.Points(starGeo, starMat);
        scene.add(stars);

        // Sync color mood when vendor/shopper toggles Dark <-> Light
        function syncMode() {
            const isLight = root.classList.contains('tg-light');
            coreMat.color.setHex(isLight ? 0xe5e9f2 : 0x161926);
            coreMat.emissiveIntensity = isLight ? 0.08 : 0.14;
            wireMat.color.setHex(isLight ? 0x1e2433 : 0xc9d1e0);
            wireMat.opacity = isLight ? 0.12 : 0.16;
            ringMatSilver.color.setHex(isLight ? 0x4b5563 : 0xcfd6e6);
            ringMatSilver.opacity = isLight ? 0.34 : 0.52;
            starMat.opacity = isLight ? 0.22 : 0.55;
            starMat.blending = isLight ? THREE.NormalBlending : THREE.AdditiveBlending;
        }
        syncMode();
        window.tgSyncUniverseMode = syncMode;

        // Subtle pointer parallax (desktop only)
        if (!isMobile) {
            on(window, 'pointermove', (e) => {
                pointerX = (e.clientX / Math.max(window.innerWidth, 1) - 0.5) * 2;
                pointerY = (e.clientY / Math.max(window.innerHeight, 1) - 0.5) * 2;
            }, { passive: true });
        }

        // Fallback scroll listener in case ScrollTrigger isn't loaded
        on(window, 'scroll', () => {
            const max = Math.max(document.documentElement.scrollHeight - window.innerHeight, 1);
            targetProgress = Math.min(1, Math.max(0, window.scrollY / max));
        }, { passive: true });

        on(window, 'resize', () => {
            if (!renderer || !camera) return;
            const w = window.innerWidth;
            const h = window.innerHeight;
            camera.aspect = Math.max(w, 1) / Math.max(h, 1);
            camera.updateProjectionMatrix();
            renderer.setSize(w, h, false);
        }, { passive: true });

        on(document, 'visibilitychange', () => {
            isHidden = document.hidden;
            if (!isHidden && !disposed && !rafId) {
                rafId = requestAnimationFrame(render);
            }
        });

        let lastTime = performance.now();
        let elapsed = 0;

        function render(now) {
            if (disposed || isHidden) {
                rafId = null;
                return;
            }

            const dt = Math.min((now - lastTime) * 0.001, 0.05);
            lastTime = now;
            if (!prefersReduced) elapsed += dt;

            scrollProgress += (targetProgress - scrollProgress) * 0.075;

            // Choreographed orbital drift responding to scroll scenes
            coreMesh.rotation.y = elapsed * 0.16 + scrollProgress * Math.PI * 1.4;
            coreMesh.rotation.x = Math.sin(elapsed * 0.25) * 0.18 + scrollProgress * 0.6;
            wireMesh.rotation.y = -elapsed * 0.1 - scrollProgress * Math.PI;

            ring1.rotation.z = elapsed * 0.18 + scrollProgress * 2.1;
            ring2.rotation.z = -elapsed * 0.12 + scrollProgress * 3.0;
            ring3.rotation.z = elapsed * 0.06 - scrollProgress * 1.5;

            // Scene camera arc: close at hero -> tilt pedestal -> wide galaxy -> restrained catalog -> converge finale
            const camZ = (isMobile ? 8.2 : 6.8)
                - Math.sin(Math.min(scrollProgress, 0.4) * Math.PI * 2.2) * 1.4
                + Math.sin(Math.max(0, scrollProgress - 0.45) * Math.PI) * 1.8;
            const camY = 0.25 - scrollProgress * 0.55 + pointerY * -0.25;
            const camX = Math.sin(scrollProgress * Math.PI * 2) * 0.65 + pointerX * 0.35;

            camera.position.x += (camX - camera.position.x) * 0.06;
            camera.position.y += (camY - camera.position.y) * 0.06;
            camera.position.z += (camZ - camera.position.z) * 0.06;
            camera.lookAt(0, 0, 0);

            // Soften universe slightly in the dense shopping discovery band so legibility dominates
            const focusWave = (scrollProgress > 0.56 && scrollProgress < 0.86) ? 0.42 : 0.92;
            canvas.style.opacity = String(focusWave);

            stars.rotation.y = elapsed * 0.015 + scrollProgress * 0.35;

            renderer.render(scene, camera);

            if (!prefersReduced) {
                rafId = requestAnimationFrame(render);
            } else {
                rafId = null;
            }
        }

        // Initial frame
        render(performance.now());
    }

    initGSAP();
    initThree();

    on(window, 'beforeunload', () => {
        disposed = true;
        if (rafId) cancelAnimationFrame(rafId);
        if (window.ScrollTrigger) {
            window.ScrollTrigger.getAll().forEach((t) => t.kill());
        }
        if (renderer) {
            renderer.dispose();
            renderer = null;
        }
        cleanups.forEach((fn) => fn());
    });
})();
