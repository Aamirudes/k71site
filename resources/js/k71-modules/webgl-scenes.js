import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';

function parseHexColor(cssVarName, fallbackHex) {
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

export function mountThreeStages() {
    const stages = Array.from(document.querySelectorAll('[data-k71-3d-stage]'));
    if (!stages.length) return;

    stages.forEach((container) => {
        if (container.dataset.k713dMounted === '1') return;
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
            renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true, powerPreference: 'high-performance' });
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

        const accentColor = parseHexColor('--t-accent', '#c9a96e');
        const textColor = parseHexColor('--t-text', '#141414');
        const bgColor = parseHexColor('--t-bg', '#ffffff');

        const keyLight = new THREE.DirectionalLight(0xffffff, 2.4);
        keyLight.position.set(4, 5, 6);
        scene.add(keyLight);

        const rimLight = new THREE.PointLight(accentColor, 3.6, 22);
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
        } else if (mode === 'chrome-ribbons' || mode === 'aural-sculpture') {
            const metalPrimary = new THREE.MeshStandardMaterial({
                color: mode === 'chrome-ribbons' ? 0xd4d8de : accentColor,
                metalness: 0.95,
                roughness: 0.14,
            });
            const metalDark = new THREE.MeshStandardMaterial({ color: textColor, metalness: 0.85, roughness: 0.25 });
            if (mode === 'aural-sculpture') {
                const arcL = new THREE.Mesh(new THREE.TorusGeometry(1.38, 0.08, 22, 90, Math.PI * 1.25), metalPrimary);
                arcL.rotation.z = Math.PI * 0.38;
                const cupL = new THREE.Mesh(new THREE.CylinderGeometry(0.46, 0.52, 0.34, 36), metalDark);
                cupL.rotation.z = Math.PI / 2;
                cupL.position.set(-1.35, -0.15, 0);
                const cupR = cupL.clone();
                cupR.position.set(1.35, -0.15, 0);
                const innerHalo = new THREE.Mesh(new THREE.TorusGeometry(0.95, 0.025, 16, 72), metalPrimary);
                innerHalo.userData.spin = 0.008;
                group.add(arcL, cupL, cupR, innerHalo);
            } else {
                const r1 = new THREE.Mesh(new THREE.TorusGeometry(1.52, 0.075, 24, 100), metalPrimary);
                const r2 = new THREE.Mesh(new THREE.TorusGeometry(1.14, 0.05, 20, 84), metalDark);
                const r3 = new THREE.Mesh(new THREE.TorusGeometry(0.74, 0.035, 16, 64), metalPrimary);
                const core = new THREE.Mesh(new THREE.TorusKnotGeometry(0.36, 0.11, 80, 16), metalPrimary);
                r1.userData.spin = 0.004;
                r2.userData.spin = -0.007;
                r3.userData.spin = 0.011;
                core.userData.spin = 0.014;
                group.add(r1, r2, r3, core);
            }
            heroMesh = group;
        } else if (mode === 'noir-bottle-silhouette') {
            // ThreeUI NOIR-inspired abstract faceted parfum monolith (never fakes real SKU geometry)
            const glassMat = new THREE.MeshPhysicalMaterial({
                color: accentColor,
                metalness: 0.18,
                roughness: 0.1,
                transmission: 0.65,
                thickness: 1.6,
                clearcoat: 1.0,
            });
            const body = new THREE.Mesh(new THREE.BoxGeometry(1.35, 1.85, 0.68), glassMat);
            const collar = new THREE.Mesh(new THREE.CylinderGeometry(0.24, 0.28, 0.35, 24), new THREE.MeshStandardMaterial({ color: 0x18181b, metalness: 0.9, roughness: 0.2 }));
            collar.position.y = 1.1;
            const cap = new THREE.Mesh(new THREE.CylinderGeometry(0.34, 0.34, 0.55, 28), new THREE.MeshStandardMaterial({ color: accentColor, metalness: 0.85, roughness: 0.22 }));
            cap.position.y = 1.54;
            group.add(body, collar, cap);
            heroMesh = group;
        } else if (mode === 'dayward-lamp-beam') {
            // ThreeUI Dayward-inspired suspended diffuser cone + warm architectural light wash
            const brass = new THREE.MeshStandardMaterial({ color: accentColor, metalness: 0.88, roughness: 0.24 });
            const shade = new THREE.Mesh(new THREE.ConeGeometry(1.25, 0.9, 48, 1, true), brass);
            shade.material.side = THREE.DoubleSide;
            shade.position.y = 0.7;
            const coreGlow = new THREE.Mesh(
                new THREE.SphereGeometry(0.32, 24, 24),
                new THREE.MeshBasicMaterial({ color: 0xfdf2d0, transparent: true, opacity: 0.92 })
            );
            coreGlow.position.y = 0.45;
            const plinth = new THREE.Mesh(
                new THREE.CylinderGeometry(1.4, 1.4, 0.14, 48),
                new THREE.MeshStandardMaterial({ color: textColor, roughness: 0.65 })
            );
            plinth.position.y = -1.15;
            group.add(shade, coreGlow, plinth);
            heroMesh = group;
        } else if (mode === 'obsidian-gem') {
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
                new THREE.MeshBasicMaterial({ color: accentColor, wireframe: true, transparent: true, opacity: 0.22 })
            );
            group.add(heroMesh, cage);
        } else if (mode === 'future-lattice') {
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
        } else if (mode === 'orbital-rings' || mode === 'meridian-orbit-rig') {
            const ringMat = new THREE.MeshBasicMaterial({ color: accentColor, transparent: true, opacity: 0.58 });
            [0, Math.PI / 3, -Math.PI / 4].forEach((tilt, idx) => {
                const ring = new THREE.Mesh(new THREE.TorusGeometry(1.35 + idx * 0.24, 0.016, 12, 96), ringMat);
                ring.rotation.x = Math.PI / 2.6 + tilt;
                ring.rotation.y = tilt;
                ring.userData.spin = 0.005 * (idx + 1);
                group.add(ring);
            });
            if (mode === 'meridian-orbit-rig') {
                const globeWire = new THREE.Mesh(
                    new THREE.SphereGeometry(0.88, 22, 18),
                    new THREE.MeshBasicMaterial({ color: accentColor, wireframe: true, transparent: true, opacity: 0.34 })
                );
                globeWire.userData.spin = 0.003;
                group.add(globeWire);
            }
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
            const pts = new THREE.Points(pGeo, new THREE.PointsMaterial({ color: accentColor, size: 0.055, transparent: true, opacity: 0.78 }));
            group.add(pts);
            heroMesh = pts;
        } else {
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
                            float mixAmt = clamp(0.15 + 0.15 * wave + ripple * 0.42, 0.0, 0.40);
                            vec3 col = mix(uColorA, uColorB, mixAmt);
                            gl_FragColor = vec4(col, 0.36);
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
        const io = new IntersectionObserver((entries) => {
            isVisible = entries[0]?.isIntersecting ?? true;
        }, { threshold: 0.02 });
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
            } else if (mode === 'chrome-ribbons' || mode === 'aural-sculpture') {
                group.children.forEach((child, idx) => {
                    if (child.userData.spin) {
                        child.rotation.x += child.userData.spin * (idx % 2 === 0 ? 1 : -1);
                        child.rotation.y += child.userData.spin;
                    }
                });
                group.rotation.y = t * 0.16 + pointer.x * 0.45 + scrollNorm * 0.6;
                group.rotation.x = pointer.y * 0.35;
            } else if (mode === 'orbital-rings' || mode === 'meridian-orbit-rig') {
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
                group.rotation.y = t * 0.28 + pointer.x * 0.55 + scrollNorm * 0.8;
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
