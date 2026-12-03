/**
 * K71 Bespoke Stage Engine (Isolated from layout.blade.php & k71-theme-motion.js)
 * Powers real Three.js WebGL scenes, GLSL shader backdrops, GSAP ScrollTrigger horizontal
 * tracks, clip-path wipes, differential parallax, 3D card tilt, and reduced-motion safety
 * exclusively for the 49 rebuilt bespoke themes. Protected Earth & Grain NEVER loads this file.
 */
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

const prefersReducedMotion = () =>
    typeof window !== 'undefined' &&
    window.matchMedia &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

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
        container.dataset.k713dMounted = '1';

        const mode = container.getAttribute('data-k71-3d-stage') || 'transmission-knot';
        let width = Math.max(container.clientWidth || 320, 240);
        let height = Math.max(container.clientHeight || 260, 200);

        let renderer;
        try {
            renderer = new THREE.WebGLRenderer({
                alpha: true,
                antialias: true,
                powerPreference: 'high-performance',
            });
        } catch {
            // Graceful WebGL unavailable fallback (e.g. headless CPU without GPU)
            container.dataset.k713dFallback = 'no-webgl';
            return;
        }

        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.75));
        renderer.setSize(width, height);
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1.08;
        renderer.domElement.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;pointer-events:none;display:block;';
        container.appendChild(renderer.domElement);

        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(42, width / height, 0.1, 100);
        camera.position.set(0, 0, 5.2);

        // Procedural studio IBL softbox reflections (threejs.org RoomEnvironment)
        let pmremGenerator = null;
        let envRT = null;
        try {
            pmremGenerator = new THREE.PMREMGenerator(renderer);
            envRT = pmremGenerator.fromScene(new RoomEnvironment(), 0.04);
            scene.environment = envRT.texture;
        } catch {
            // Fallback key + rim lights if PMREM unavailable
        }

        const accentColor = parseHexColor(THREE, '--t-accent', '#c9a96e');
        const textColor = parseHexColor(THREE, '--t-text', '#141414');
        const bgColor = parseHexColor(THREE, '--t-bg', '#ffffff');

        const keyLight = new THREE.DirectionalLight(0xffffff, 2.2);
        keyLight.position.set(4, 5, 6);
        scene.add(keyLight);

        const rimLight = new THREE.PointLight(accentColor, 3.2, 20);
        rimLight.position.set(-4, -2, 4);
        scene.add(rimLight);

        const group = new THREE.Group();
        scene.add(group);

        const pointer = { x: 0, y: 0, tx: 0, ty: 0 };
        let heroMesh = null;
        let shaderUniforms = null;

        if (mode === 'transmission-knot') {
            const mat = new THREE.MeshPhysicalMaterial({
                color: accentColor,
                metalness: 0.06,
                roughness: 0.1,
                transmission: 0.88,
                thickness: 1.35,
                ior: 1.52,
                clearcoat: 1.0,
                clearcoatRoughness: 0.08,
            });
            heroMesh = new THREE.Mesh(new THREE.TorusKnotGeometry(1.1, 0.34, 140, 24), mat);
            group.add(heroMesh);
        } else if (mode === 'horology-tourbillon') {
            const goldMat = new THREE.MeshStandardMaterial({
                color: accentColor,
                metalness: 0.92,
                roughness: 0.22,
            });
            const darkMat = new THREE.MeshStandardMaterial({
                color: textColor,
                metalness: 0.78,
                roughness: 0.32,
            });
            const outerRing = new THREE.Mesh(new THREE.TorusGeometry(1.48, 0.07, 24, 96), goldMat);
            const midRing = new THREE.Mesh(new THREE.TorusGeometry(1.12, 0.045, 20, 80), darkMat);
            const innerRing = new THREE.Mesh(new THREE.TorusGeometry(0.72, 0.035, 16, 64), goldMat);
            const core = new THREE.Mesh(new THREE.OctahedronGeometry(0.36, 0), goldMat);
            outerRing.userData.spin = 0.004;
            midRing.userData.spin = -0.007;
            innerRing.userData.spin = 0.011;
            core.userData.spin = 0.014;
            group.add(outerRing, midRing, innerRing, core);
            heroMesh = group;
        } else if (mode === 'obsidian-gem') {
            const gemMat = new THREE.MeshPhysicalMaterial({
                color: accentColor,
                metalness: 0.28,
                roughness: 0.08,
                ior: 2.1,
                clearcoat: 1.0,
                flatShading: true,
            });
            heroMesh = new THREE.Mesh(new THREE.OctahedronGeometry(1.38, 1), gemMat);
            const cage = new THREE.Mesh(
                new THREE.IcosahedronGeometry(1.75, 0),
                new THREE.MeshBasicMaterial({ color: accentColor, wireframe: true, transparent: true, opacity: 0.22 })
            );
            group.add(heroMesh, cage);
        } else if (mode === 'acoustic-wave') {
            const geo = new THREE.IcosahedronGeometry(1.3, 4);
            const basePos = Float32Array.from(geo.attributes.position.array);
            const mat = new THREE.MeshStandardMaterial({
                color: accentColor,
                metalness: 0.65,
                roughness: 0.28,
                wireframe: true,
            });
            heroMesh = new THREE.Mesh(geo, mat);
            heroMesh.userData.basePos = basePos;
            group.add(heroMesh);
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
        } else if (mode === 'circuit-lattice') {
            const box = new THREE.Mesh(
                new THREE.BoxGeometry(1.75, 1.75, 1.75, 3, 3, 3),
                new THREE.MeshBasicMaterial({ color: accentColor, wireframe: true, transparent: true, opacity: 0.5 })
            );
            const inner = new THREE.Mesh(
                new THREE.BoxGeometry(0.92, 0.92, 0.92),
                new THREE.MeshStandardMaterial({ color: accentColor, metalness: 0.85, roughness: 0.25 })
            );
            group.add(box, inner);
            heroMesh = group;
        } else {
            // liquid-shader backdrop (botanical/beauty silk caustics)
            shaderUniforms = {
                uTime: { value: 0 },
                uMouse: { value: new THREE.Vector2(0.5, 0.5) },
                uColorA: { value: bgColor },
                uColorB: { value: accentColor },
            };
            const plane = new THREE.Mesh(
                new THREE.PlaneGeometry(11, 7),
                new THREE.ShaderMaterial({
                    uniforms: shaderUniforms,
                    transparent: true,
                    vertexShader: `varying vec2 vUv; void main(){ vUv=uv; gl_Position=projectionMatrix*modelViewMatrix*vec4(position,1.0); }`,
                    fragmentShader: `
                        uniform float uTime;
                        uniform vec2 uMouse;
                        uniform vec3 uColorA;
                        uniform vec3 uColorB;
                        varying vec2 vUv;
                        void main(){
                            float d = distance(vUv, uMouse);
                            float wave = sin(vUv.x * 5.0 + uTime * 0.7) * cos(vUv.y * 4.0 - uTime * 0.5);
                            float ripple = sin(d * 14.0 - uTime * 1.4) * 0.18;
                            float mixAmt = clamp(0.18 + 0.14 * wave + ripple * 0.5, 0.0, 0.42);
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
            pointer.x += (pointer.tx - pointer.x) * 0.06;
            pointer.y += (pointer.ty - pointer.y) * 0.06;

            if (shaderUniforms) {
                shaderUniforms.uTime.value = t;
            } else if (mode === 'horology-tourbillon') {
                group.children.forEach((child, idx) => {
                    child.rotation.x += (child.userData.spin || 0.005) * (idx % 2 === 0 ? 1 : -1);
                    child.rotation.y += (child.userData.spin || 0.007);
                });
                group.rotation.y = pointer.x * 0.45;
                group.rotation.x = pointer.y * 0.35;
            } else if (mode === 'acoustic-wave' && heroMesh?.userData?.basePos) {
                const pos = heroMesh.geometry.attributes.position;
                const base = heroMesh.userData.basePos;
                for (let i = 0; i < pos.count; i++) {
                    const ix = i * 3;
                    const wave = 1 + 0.08 * Math.sin(base[ix] * 3.2 + t * 2.1) * Math.cos(base[ix + 1] * 3.0 + t * 1.6);
                    pos.array[ix] = base[ix] * wave;
                    pos.array[ix + 1] = base[ix + 1] * wave;
                    pos.array[ix + 2] = base[ix + 2] * wave;
                }
                pos.needsUpdate = true;
                heroMesh.rotation.y = t * 0.28 + pointer.x * 0.5;
                heroMesh.rotation.x = pointer.y * 0.35;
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
                group.rotation.y = t * 0.32 + pointer.x * 0.55;
                group.rotation.x = Math.sin(t * 0.4) * 0.18 + pointer.y * 0.4;
            }

            renderer.render(scene, camera);
        };
        tick();

        // Clean resource disposal hook if view changes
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

function initBespokeGsap() {
    const mm = gsap.matchMedia();

    // Respect prefers-reduced-motion cleanly
    mm.add('(prefers-reduced-motion: reduce)', () => {
        document.querySelectorAll('[data-k71-wipe], [data-k71-stagger-reveal]').forEach((el) => {
            el.style.clipPath = 'none';
            el.style.opacity = '1';
            el.style.transform = 'none';
        });
    });

    // Desktop advanced choreographies (horizontal pinned tracks, parallax scrub, 3D tilt)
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

        // Clip-path editorial image wipes
        document.querySelectorAll('[data-k71-wipe]').forEach((el) => {
            gsap.fromTo(
                el,
                { clipPath: 'inset(0% 100% 0% 0%)' },
                {
                    clipPath: 'inset(0% 0% 0% 0%)',
                    duration: 0.9,
                    ease: 'power3.out',
                    scrollTrigger: {
                        trigger: el,
                        start: 'top 86%',
                        once: true,
                    },
                }
            );
        });

        // Scrubbed Y parallax
        document.querySelectorAll('[data-k71-parallax-y]').forEach((el) => {
            const amt = parseFloat(el.getAttribute('data-k71-parallax-y') || '-28');
            gsap.to(el, {
                y: amt,
                ease: 'none',
                scrollTrigger: {
                    trigger: el,
                    start: 'top bottom',
                    end: 'bottom top',
                    scrub: 0.7,
                },
            });
        });

        // Pointer 3D perspective card tilt
        document.querySelectorAll('[data-k71-tilt]').forEach((card) => {
            if (card.dataset.k71TiltBound === '1') return;
            card.dataset.k71TiltBound = '1';
            card.addEventListener('mousemove', (e) => {
                const rect = card.getBoundingClientRect();
                if (!rect.width || !rect.height) return;
                const rx = -((e.clientY - rect.top) / rect.height - 0.5) * 9;
                const ry = ((e.clientX - rect.left) / rect.width - 0.5) * 9;
                gsap.to(card, {
                    rotateX: rx,
                    rotateY: ry,
                    transformPerspective: 950,
                    duration: 0.35,
                    ease: 'power2.out',
                });
            });
            card.addEventListener('mouseleave', () => {
                gsap.to(card, {
                    rotateX: 0,
                    rotateY: 0,
                    duration: 0.55,
                    ease: 'power3.out',
                });
            });
        });
    });

    // Subtle universal viewport reveal (non-blocking transform without trapping opacity at 0)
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
                scrollTrigger: {
                    trigger: container,
                    start: 'top 90%',
                    once: true,
                },
            });
        });
    });
}

function bootBespokeStage() {
    initThreeStages();
    initBespokeGsap();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootBespokeStage, { once: true });
} else {
    bootBespokeStage();
}
