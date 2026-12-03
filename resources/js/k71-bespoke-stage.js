/**
 * K71 Elite 20 Bespoke Stage Engine
 * Completely isolated from layout.blade.php & k71-theme-motion.js (Earth & Grain NEVER loads this).
 * Adapts patterns from ThreeUI, AnimMasterLib, Codrops, Three.js examples & GSAP v3:
 * - Lazy dynamic-import Three.js PBR stages + custom GLSL shaders synced to scroll & pointer
 * - Magnetic proximity docks ([data-k71-dock]) & CTA buttons ([data-k71-magnetic])
 * - Pointer specular metallic/glass sheen ([data-k71-sheen])
 * - Desktop editorial cursor follower pill ([data-k71-cursor-label])
 * - Velocity-reactive kinetic marquees ([data-k71-kinetic-marquee])
 * - GSAP ScrollTrigger pinned horizontal journeys ([data-k71-hscroll]), clip-path wipes, parallax, 3D card tilt
 */
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

const prefersReducedMotion = () =>
    typeof window !== 'undefined' &&
    window.matchMedia &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const isTouchPrimary = () =>
    typeof window !== 'undefined' &&
    window.matchMedia &&
    window.matchMedia('(hover: none), (pointer: coarse)').matches;

function parseHexColor(THREE, cssVarName, fallbackHex) {
    try {
        const root = document.querySelector('.k71-sf-theme');
        if (!root) return new THREE.Color(fallbackHex);
        const val = getComputedStyle(root).getPropertyValue(cssVarName).trim();
        if (val && /^#[0-9a-fA-F]{3,8}$/.test(val)) {
            return new THREE.Color(val);
        }
        return new THREE.Color(fallbackHex);
    } catch {
        return new THREE.Color(fallbackHex);
    }
}

async function initThreeStages() {
    const stages = Array.from(document.querySelectorAll('[data-k71-3d-stage]'));
    if (!stages.length || prefersReducedMotion()) return;

    let THREE, RoomEnvironment;
    try {
        [THREE, { RoomEnvironment }] = await Promise.all([
            import('three'),
            import('three/examples/jsm/environments/RoomEnvironment.js'),
        ]);
    } catch {
        return;
    }

    stages.forEach((container) => {
        if (container.dataset.k713dMounted === '1') return;
        // Optional lightweight skip on small phones if stage declares mobile-skip
        if (container.hasAttribute('data-k71-3d-desktop-only') && window.innerWidth < 768) {
            container.dataset.k713dFallback = 'mobile-static';
            return;
        }
        container.dataset.k713dMounted = '1';

        const mode = container.getAttribute('data-k71-3d-stage') || 'transmission-knot';
        const width = Math.max(container.clientWidth || 320, 220);
        const height = Math.max(container.clientHeight || 260, 180);

        let renderer;
        try {
            renderer = new THREE.WebGLRenderer({
                alpha: true,
                antialias: true,
                powerPreference: 'high-performance',
            });
        } catch {
            container.dataset.k713dFallback = 'no-webgl';
            return;
        }

        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.75));
        renderer.setSize(width, height);
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1.1;
        renderer.domElement.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;pointer-events:none;display:block;';
        container.appendChild(renderer.domElement);

        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(42, width / height, 0.1, 100);
        camera.position.set(0, 0, 5.2);

        let pmremGenerator = null;
        let envRT = null;
        try {
            pmremGenerator = new THREE.PMREMGenerator(renderer);
            envRT = pmremGenerator.fromScene(new RoomEnvironment(), 0.04);
            scene.environment = envRT.texture;
        } catch {}

        const accentColor = parseHexColor(THREE, '--t-accent', '#c9a96e');
        const textColor = parseHexColor(THREE, '--t-text', '#141414');
        const bgColor = parseHexColor(THREE, '--t-bg', '#ffffff');

        const keyLight = new THREE.DirectionalLight(0xffffff, 2.3);
        keyLight.position.set(4, 5, 6);
        scene.add(keyLight);

        const rimLight = new THREE.PointLight(accentColor, 3.4, 22);
        rimLight.position.set(-4, -2, 4);
        scene.add(rimLight);

        const group = new THREE.Group();
        scene.add(group);

        const pointer = { x: 0, y: 0, tx: 0, ty: 0 };
        let heroMesh = null;
        let shaderUniforms = null;

        if (mode === 'transmission-knot') {
            // Prism Studio: Three.js MeshPhysicalMaterial clear transmission refraction
            const mat = new THREE.MeshPhysicalMaterial({
                color: accentColor,
                metalness: 0.05,
                roughness: 0.08,
                transmission: 0.9,
                thickness: 1.45,
                ior: 1.54,
                clearcoat: 1.0,
                clearcoatRoughness: 0.06,
            });
            heroMesh = new THREE.Mesh(new THREE.TorusKnotGeometry(1.12, 0.34, 150, 24), mat);
            group.add(heroMesh);
        } else if (mode === 'horology-tourbillon' || mode === 'chrome-ribbons') {
            // Chrome Atelier: High-metalness brushed steel & gold kinetic gimbal / ribbon
            const metalPrimary = new THREE.MeshStandardMaterial({
                color: mode === 'chrome-ribbons' ? 0xd4d8de : accentColor,
                metalness: 0.95,
                roughness: 0.16,
            });
            const metalDark = new THREE.MeshStandardMaterial({
                color: textColor,
                metalness: 0.85,
                roughness: 0.28,
            });
            const r1 = new THREE.Mesh(new THREE.TorusGeometry(1.52, 0.075, 24, 100), metalPrimary);
            const r2 = new THREE.Mesh(new THREE.TorusGeometry(1.14, 0.05, 20, 84), metalDark);
            const r3 = new THREE.Mesh(new THREE.TorusGeometry(0.74, 0.035, 16, 64), metalPrimary);
            const core = new THREE.Mesh(
                mode === 'chrome-ribbons' ? new THREE.TorusKnotGeometry(0.36, 0.11, 80, 16) : new THREE.OctahedronGeometry(0.36, 0),
                metalPrimary
            );
            r1.userData.spin = 0.004;
            r2.userData.spin = -0.007;
            r3.userData.spin = 0.011;
            core.userData.spin = 0.014;
            group.add(r1, r2, r3, core);
            heroMesh = group;
        } else if (mode === 'atelier-prism-veil' || mode === 'obsidian-gem') {
            // Signature House: Nocturnal faceted prism monolith
            const gemMat = new THREE.MeshPhysicalMaterial({
                color: accentColor,
                metalness: 0.32,
                roughness: 0.07,
                ior: 2.15,
                clearcoat: 1.0,
                flatShading: true,
            });
            heroMesh = new THREE.Mesh(new THREE.OctahedronGeometry(1.42, 1), gemMat);
            const cage = new THREE.Mesh(
                new THREE.IcosahedronGeometry(1.8, 0),
                new THREE.MeshBasicMaterial({ color: accentColor, wireframe: true, transparent: true, opacity: 0.2 })
            );
            group.add(heroMesh, cage);
        } else if (mode === 'future-lattice' || mode === 'circuit-lattice') {
            // Future Objects: Precision geometric wireframe lattice + polished core
            const box = new THREE.Mesh(
                new THREE.BoxGeometry(1.75, 1.75, 1.75, 4, 4, 4),
                new THREE.MeshBasicMaterial({ color: accentColor, wireframe: true, transparent: true, opacity: 0.45 })
            );
            const inner = new THREE.Mesh(
                new THREE.IcosahedronGeometry(0.82, 0),
                new THREE.MeshStandardMaterial({ color: accentColor, metalness: 0.88, roughness: 0.22 })
            );
            group.add(box, inner);
            heroMesh = group;
        } else if (mode === 'orbital-rings') {
            // Orbital Commerce: Three angled telemetry orbital ellipses + starfield
            const ringMat = new THREE.MeshBasicMaterial({ color: accentColor, transparent: true, opacity: 0.55 });
            [0, Math.PI / 3, -Math.PI / 4].forEach((tilt, idx) => {
                const ring = new THREE.Mesh(new THREE.TorusGeometry(1.35 + idx * 0.22, 0.015, 12, 96), ringMat);
                ring.rotation.x = Math.PI / 2.6 + tilt;
                ring.rotation.y = tilt;
                ring.userData.spin = 0.005 * (idx + 1);
                group.add(ring);
            });
            const count = 260;
            const pos = new Float32Array(count * 3);
            for (let i = 0; i < count; i++) {
                const theta = Math.random() * Math.PI * 2;
                const rad = 1.1 + Math.random() * 2.2;
                pos[i * 3] = Math.cos(theta) * rad;
                pos[i * 3 + 1] = (Math.random() - 0.5) * 1.4;
                pos[i * 3 + 2] = Math.sin(theta) * rad;
            }
            const ptsGeo = new THREE.BufferGeometry();
            ptsGeo.setAttribute('position', new THREE.BufferAttribute(pos, 3));
            group.add(new THREE.Points(ptsGeo, new THREE.PointsMaterial({ color: accentColor, size: 0.045, transparent: true, opacity: 0.85 })));
            heroMesh = group;
        } else if (mode === 'wind-tunnel-particles') {
            const count = 420;
            const positions = new Float32Array(count * 3);
            for (let i = 0; i < count; i++) {
                positions[i * 3] = (Math.random() - 0.5) * 9;
                positions[i * 3 + 1] = Math.sin(i * 0.15) * 1.4 + (Math.random() - 0.5) * 0.6;
                positions[i * 3 + 2] = (Math.random() - 0.5) * 3;
            }
            const pGeo = new THREE.BufferGeometry();
            pGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
            const pts = new THREE.Points(
                pGeo,
                new THREE.PointsMaterial({ color: accentColor, size: 0.055, transparent: true, opacity: 0.78 })
            );
            group.add(pts);
            heroMesh = pts;
        } else {
            // botanica-caustics / ink-fluid-wave / liquid-shader: GLSL silky procedural shader wave
            shaderUniforms = {
                uTime: { value: 0 },
                uMouse: { value: new THREE.Vector2(0.5, 0.5) },
                uScroll: { value: 0 },
                uColorA: { value: bgColor },
                uColorB: { value: accentColor },
            };
            const plane = new THREE.Mesh(
                new THREE.PlaneGeometry(12, 8),
                new THREE.ShaderMaterial({
                    uniforms: shaderUniforms,
                    transparent: true,
                    vertexShader: `varying vec2 vUv; void main(){ vUv=uv; gl_Position=projectionMatrix*modelViewMatrix*vec4(position,1.0); }`,
                    fragmentShader: `
                        uniform float uTime;
                        uniform float uScroll;
                        uniform vec2 uMouse;
                        uniform vec3 uColorA;
                        uniform vec3 uColorB;
                        varying vec2 vUv;
                        void main(){
                            float d = distance(vUv, uMouse);
                            float wave = sin(vUv.x * 4.5 + uTime * 0.55 + uScroll * 2.0) * cos(vUv.y * 3.8 - uTime * 0.45);
                            float ripple = sin(d * 12.0 - uTime * 1.2) * 0.16;
                            float mixAmt = clamp(0.15 + 0.14 * wave + ripple * 0.45, 0.0, 0.36);
                            vec3 col = mix(uColorA, uColorB, mixAmt);
                            gl_FragColor = vec4(col, 0.34);
                        }
                    `,
                })
            );
            group.add(plane);
        }

        const host = container.closest('section, header, div') || window;
        const onMove = (e) => {
            const rect = container.getBoundingClientRect();
            if (!rect.width || !rect.height) return;
            pointer.tx = ((e.clientX - rect.left) / rect.width - 0.5) * 2;
            pointer.ty = ((e.clientY - rect.top) / rect.height - 0.5) * 2;
            if (shaderUniforms) {
                shaderUniforms.uMouse.value.set(
                    Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width)),
                    Math.max(0, Math.min(1, 1 - (e.clientY - rect.top) / rect.height))
                );
            }
        };
        host.addEventListener('pointermove', onMove, { passive: true });

        let isVisible = true;
        const io = new IntersectionObserver(
            (entries) => {
                isVisible = entries[0]?.isIntersecting ?? true;
            },
            { threshold: 0.02 }
        );
        io.observe(container);

        const onResize = () => {
            const w = Math.max(container.clientWidth || 320, 200);
            const h = Math.max(container.clientHeight || 260, 180);
            camera.aspect = w / h;
            camera.updateProjectionMatrix();
            renderer.setSize(w, h);
        };
        window.addEventListener('resize', onResize, { passive: true });

        let rafId = 0;
        let t = 0;
        const tick = () => {
            rafId = requestAnimationFrame(tick);
            if (!isVisible) return;

            t += 0.016;
            const scrollNorm = Math.min(1, window.scrollY / Math.max(1, document.documentElement.scrollHeight - window.innerHeight));
            pointer.x += (pointer.tx - pointer.x) * 0.06;
            pointer.y += (pointer.ty - pointer.y) * 0.06;

            if (shaderUniforms) {
                shaderUniforms.uTime.value = t;
                shaderUniforms.uScroll.value = scrollNorm;
            } else if (mode === 'horology-tourbillon' || mode === 'chrome-ribbons') {
                group.children.forEach((child, idx) => {
                    child.rotation.x += (child.userData.spin || 0.005) * (idx % 2 === 0 ? 1 : -1);
                    child.rotation.y += (child.userData.spin || 0.007);
                });
                group.rotation.y = pointer.x * 0.45 + scrollNorm * 0.6;
                group.rotation.x = pointer.y * 0.35;
            } else if (mode === 'orbital-rings') {
                group.children.forEach((child) => {
                    if (child.userData.spin) child.rotation.z += child.userData.spin;
                });
                group.rotation.y = t * 0.14 + pointer.x * 0.4;
                group.rotation.x = scrollNorm * 0.45 + pointer.y * 0.25;
            } else if (mode === 'wind-tunnel-particles' && heroMesh) {
                const pos = heroMesh.geometry.attributes.position;
                for (let i = 0; i < pos.count; i++) {
                    let x = pos.array[i * 3] + 0.045;
                    if (x > 4.5) x = -4.5;
                    pos.array[i * 3] = x;
                }
                pos.needsUpdate = true;
                group.rotation.x = pointer.y * 0.18;
            } else if (heroMesh) {
                group.rotation.y = t * 0.3 + pointer.x * 0.55 + scrollNorm * 0.8;
                group.rotation.x = Math.sin(t * 0.4) * 0.16 + pointer.y * 0.38;
            }

            renderer.render(scene, camera);
        };
        tick();

        container._k71Cleanup = () => {
            cancelAnimationFrame(rafId);
            io.disconnect();
            host.removeEventListener('pointermove', onMove);
            window.removeEventListener('resize', onResize);
            envRT?.dispose?.();
            pmremGenerator?.dispose?.();
            renderer.dispose();
        };
    });
}

function initThreeUIAndAnimMasterInteractions() {
    if (prefersReducedMotion() || isTouchPrimary()) return;

    // 1. Magnetic buttons (AnimMasterLib pull physics)
    document.querySelectorAll('[data-k71-magnetic]').forEach((btn) => {
        if (btn.dataset.k71MagBound === '1') return;
        btn.dataset.k71MagBound = '1';
        btn.addEventListener('mousemove', (e) => {
            const r = btn.getBoundingClientRect();
            const dx = ((e.clientX - r.left) / r.width - 0.5) * 14;
            const dy = ((e.clientY - r.top) / r.height - 0.5) * 10;
            gsap.to(btn, { x: dx, y: dy, duration: 0.28, ease: 'power2.out' });
        });
        btn.addEventListener('mouseleave', () => {
            gsap.to(btn, { x: 0, y: 0, duration: 0.55, ease: 'elastic.out(1, 0.5)' });
        });
    });

    // 2. ThreeUI Specular Metallic / Liquid Sheen pointer coordinates
    document.querySelectorAll('[data-k71-sheen]').forEach((el) => {
        if (el.dataset.k71SheenBound === '1') return;
        el.dataset.k71SheenBound = '1';
        el.addEventListener('pointermove', (e) => {
            const r = el.getBoundingClientRect();
            if (!r.width || !r.height) return;
            const px = Math.round(((e.clientX - r.left) / r.width) * 100);
            const py = Math.round(((e.clientY - r.top) / r.height) * 100);
            el.style.setProperty('--k71-mx', `${px}%`);
            el.style.setProperty('--k71-my', `${py}%`);
        }, { passive: true });
    });

    // 3. ThreeUI Animated Proximity Dock Magnification
    document.querySelectorAll('[data-k71-dock]').forEach((dock) => {
        if (dock.dataset.k71DockBound === '1') return;
        dock.dataset.k71DockBound = '1';
        const items = Array.from(dock.querySelectorAll('[data-k71-dock-item]'));
        if (!items.length) return;
        dock.addEventListener('mousemove', (e) => {
            items.forEach((item) => {
                const r = item.getBoundingClientRect();
                const cx = r.left + r.width / 2;
                const dist = Math.abs(e.clientX - cx);
                const scale = Math.max(1, 1.18 - Math.min(dist, 120) / 650);
                gsap.to(item, { scale, duration: 0.22, ease: 'power2.out', overwrite: 'auto' });
            });
        });
        dock.addEventListener('mouseleave', () => {
            items.forEach((item) => gsap.to(item, { scale: 1, duration: 0.35, ease: 'power3.out' }));
        });
    });

    // 4. Desktop Editorial Lens Cursor Pill ([data-k71-cursor-label])
    const targets = document.querySelectorAll('[data-k71-cursor-label]');
    if (targets.length && !document.getElementById('k71-editorial-cursor')) {
        const pill = document.createElement('div');
        pill.id = 'k71-editorial-cursor';
        pill.setAttribute('aria-hidden', 'true');
        pill.style.cssText = 'position:fixed;top:0;left:0;z-index:90;pointer-events:none;opacity:0;transform:translate(-50%,-50%) scale(0.85);padding:6px 14px;border-radius:9999px;font-size:10px;font-family:ui-monospace,monospace;letter-spacing:0.16em;text-transform:uppercase;background:#111;color:#fff;border:1px solid rgba(255,255,255,0.28);transition:opacity 180ms ease, transform 180ms ease;white-space:nowrap;';
        document.body.appendChild(pill);

        window.addEventListener('mousemove', (e) => {
            pill.style.left = `${e.clientX}px`;
            pill.style.top = `${e.clientY - 22}px`;
        }, { passive: true });

        targets.forEach((el) => {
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
}

function initBespokeGsap() {
    const mm = gsap.matchMedia();

    mm.add('(prefers-reduced-motion: reduce)', () => {
        document.querySelectorAll('[data-k71-wipe], [data-k71-stagger-reveal], [data-k71-line-reveal]').forEach((el) => {
            el.style.clipPath = 'none';
            el.style.opacity = '1';
            el.style.transform = 'none';
        });
    });

    mm.add('(min-width: 768px) and (prefers-reduced-motion: no-preference)', () => {
        // Horizontal lookbook rail scrubbed smoothly by scroll
        document.querySelectorAll('[data-k71-hscroll]').forEach((wrap) => {
            const track = wrap.querySelector('[data-k71-hscroll-track]');
            if (!track) return;
            const getDist = () => Math.max(0, track.scrollWidth - wrap.clientWidth);
            if (getDist() < 40) return;

            gsap.to(track, {
                x: () => -getDist(),
                ease: 'none',
                scrollTrigger: {
                    trigger: wrap,
                    start: 'top 14%',
                    end: () => `+=${Math.min(getDist() + 260, 1400)}`,
                    pin: true,
                    scrub: 0.9,
                    invalidateOnRefresh: true,
                },
            });
        });

        // Velocity-reactive marquee ticker
        document.querySelectorAll('[data-k71-kinetic-marquee]').forEach((marquee) => {
            const inner = marquee.querySelector('[data-k71-marquee-inner]');
            if (!inner) return;
            const tween = gsap.to(inner, { xPercent: -50, duration: 22, ease: 'none', repeat: -1 });
            ScrollTrigger.create({
                onUpdate: (self) => {
                    const vel = Math.min(3.5, Math.abs(self.getVelocity()) / 450);
                    gsap.to(tween, { timeScale: 1 + vel, duration: 0.3, overwrite: 'auto' });
                },
            });
        });

        // Clip-path editorial wipes
        document.querySelectorAll('[data-k71-wipe]').forEach((el) => {
            gsap.fromTo(
                el,
                { clipPath: 'inset(0% 100% 0% 0%)' },
                {
                    clipPath: 'inset(0% 0% 0% 0%)',
                    duration: 0.9,
                    ease: 'power3.out',
                    scrollTrigger: { trigger: el, start: 'top 86%', once: true },
                }
            );
        });

        // Masked upward line typography reveals
        document.querySelectorAll('[data-k71-line-reveal]').forEach((el) => {
            gsap.from(el, {
                yPercent: 60,
                duration: 0.72,
                ease: 'power3.out',
                clearProps: 'transform',
                scrollTrigger: { trigger: el, start: 'top 92%', once: true },
            });
        });

        // Differential parallax
        document.querySelectorAll('[data-k71-parallax-y]').forEach((el) => {
            const amt = parseFloat(el.getAttribute('data-k71-parallax-y') || '-28');
            gsap.to(el, {
                y: amt,
                ease: 'none',
                scrollTrigger: { trigger: el, start: 'top bottom', end: 'bottom top', scrub: 0.7 },
            });
        });

        // Pointer 3D card tilt
        document.querySelectorAll('[data-k71-tilt]').forEach((card) => {
            if (card.dataset.k71TiltBound === '1') return;
            card.dataset.k71TiltBound = '1';
            card.addEventListener('mousemove', (e) => {
                const rect = card.getBoundingClientRect();
                if (!rect.width || !rect.height) return;
                const rx = -((e.clientY - rect.top) / rect.height - 0.5) * 9;
                const ry = ((e.clientX - rect.left) / rect.width - 0.5) * 9;
                gsap.to(card, { rotateX: rx, rotateY: ry, transformPerspective: 950, duration: 0.35, ease: 'power2.out' });
            });
            card.addEventListener('mouseleave', () => {
                gsap.to(card, { rotateX: 0, rotateY: 0, duration: 0.55, ease: 'power3.out' });
            });
        });
    });

    mm.add('(prefers-reduced-motion: no-preference)', () => {
        document.querySelectorAll('[data-k71-stagger-reveal]').forEach((container) => {
            const kids = container.querySelectorAll(':scope > *');
            if (!kids.length) return;
            gsap.from(kids, {
                y: 16,
                duration: 0.55,
                stagger: 0.05,
                ease: 'power2.out',
                clearProps: 'transform',
                scrollTrigger: { trigger: container, start: 'top 90%', once: true },
            });
        });
    });
}

function bootBespokeStage() {
    initThreeStages();
    initThreeUIAndAnimMasterInteractions();
    initBespokeGsap();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootBespokeStage, { once: true });
} else {
    bootBespokeStage();
}
