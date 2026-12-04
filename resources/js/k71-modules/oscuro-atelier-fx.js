/**
 * K71 Theme 01 — OSCURO ATELIER Scoped Interaction, Motion & Atmospheric Light Stage
 * Dynamically loaded ONLY when [data-k71-theme="oscuro-atelier"] is active.
 */
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

export function mountOscuroAtelier() {
    const root = document.querySelector('.k71-sf-theme[data-k71-theme="oscuro-atelier"]');
    if (!root || root.dataset.oaBound === '1') return;
    root.dataset.oaBound = '1';

    const prefersReduced = Boolean(
        window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
    const cleanups = [];

    // ── 1. Accessible Custom Navigation Drawer & Hover Preview ────────────────
    const drawer = document.getElementById('oa-nav-drawer');
    const openBtns = Array.from(document.querySelectorAll('[data-oa-menu-open]'));
    const closeBtns = Array.from(document.querySelectorAll('[data-oa-menu-close]'));
    const previewImg = document.getElementById('oa-nav-preview-img');
    let lastTrigger = null;

    const openDrawer = (trigger) => {
        if (!drawer) return;
        lastTrigger = trigger || document.activeElement;
        drawer.classList.remove('hidden');
        drawer.setAttribute('aria-hidden', 'false');
        openBtns.forEach((b) => b.setAttribute('aria-expanded', 'true'));
        document.body.style.overflow = 'hidden';

        if (!prefersReduced) {
            const items = drawer.querySelectorAll('[data-oa-nav-item]');
            gsap.fromTo(items, { x: -16, opacity: 0 }, {
                x: 0,
                opacity: 1,
                duration: 0.36,
                stagger: 0.04,
                ease: 'power3.out',
                clearProps: 'transform,opacity',
            });
        }
        const firstClose = drawer.querySelector('[data-oa-menu-close]');
        if (firstClose) firstClose.focus();
    };

    const closeDrawer = () => {
        if (!drawer || drawer.classList.contains('hidden')) return;
        drawer.classList.add('hidden');
        drawer.setAttribute('aria-hidden', 'true');
        openBtns.forEach((b) => b.setAttribute('aria-expanded', 'false'));
        document.body.style.overflow = '';
        if (lastTrigger && typeof lastTrigger.focus === 'function') {
            lastTrigger.focus();
        }
    };

    openBtns.forEach((btn) => {
        const handler = (e) => {
            e.preventDefault();
            openDrawer(btn);
        };
        btn.addEventListener('click', handler);
        cleanups.push(() => btn.removeEventListener('click', handler));
    });

    closeBtns.forEach((btn) => {
        const handler = (e) => {
            e.preventDefault();
            closeDrawer();
        };
        btn.addEventListener('click', handler);
        cleanups.push(() => btn.removeEventListener('click', handler));
    });

    const onKeydown = (e) => {
        if (e.key === 'Escape') {
            closeDrawer();
        }
    };
    document.addEventListener('keydown', onKeydown);
    cleanups.push(() => document.removeEventListener('keydown', onKeydown));

    if (previewImg) {
        drawer?.querySelectorAll('[data-oa-nav-item]').forEach((item) => {
            const swapPreview = () => {
                const src = item.getAttribute('data-oa-nav-img');
                if (src && previewImg.src !== src) {
                    previewImg.src = src;
                }
            };
            item.addEventListener('mouseenter', swapPreview);
            item.addEventListener('focus', swapPreview);
            cleanups.push(() => {
                item.removeEventListener('mouseenter', swapPreview);
                item.removeEventListener('focus', swapPreview);
            });
        });
    }

    // ── 2. Product Gallery Next / Prev Stepper & Active Thumbnail Outline ────
    const thumbs = Array.from(root.querySelectorAll('.k71-pdp-thumb[data-k71-thumb-src]'));
    const mainImg = document.getElementById('k71-pdp-main-img');
    const mainTrigger = document.getElementById('k71-pdp-main-trigger');
    if (thumbs.length && mainImg) {
        let activeIdx = 0;
        const activateThumb = (idx) => {
            activeIdx = ((idx % thumbs.length) + thumbs.length) % thumbs.length;
            const target = thumbs[activeIdx];
            const src = target.getAttribute('data-k71-thumb-src');
            if (!src) return;
            mainImg.src = src;
            if (mainTrigger) {
                mainTrigger.setAttribute('data-k71-lightbox-src', src);
            }
            thumbs.forEach((t, i) => {
                t.style.borderColor = i === activeIdx ? 'var(--oa-cyan)' : 'rgba(243, 239, 230, 0.14)';
            });
        };

        thumbs.forEach((t, idx) => {
            const h = () => activateThumb(idx);
            t.addEventListener('click', h);
            cleanups.push(() => t.removeEventListener('click', h));
        });

        root.querySelectorAll('[data-oa-gallery-step]').forEach((stepBtn) => {
            const h = (e) => {
                e.preventDefault();
                const delta = parseInt(stepBtn.getAttribute('data-oa-gallery-step') || '1', 10);
                activateThumb(activeIdx + delta);
            };
            stepBtn.addEventListener('click', h);
            cleanups.push(() => stepBtn.removeEventListener('click', h));
        });
    }

    // ── 3. Scoped GSAP MatchMedia Motion Choreography ─────────────────────────
    let gsapCtx = null;
    if (!prefersReduced) {
        gsapCtx = gsap.context(() => {
            const mm = gsap.matchMedia();

            const heroSpans = root.querySelectorAll('[data-oa-hero-title] > span');
            if (heroSpans.length) {
                gsap.from(heroSpans, {
                    y: 28,
                    opacity: 0.25,
                    duration: 0.85,
                    stagger: 0.12,
                    ease: 'expo.out',
                    clearProps: 'transform,opacity',
                });
            }

            mm.add('(min-width: 768px)', () => {
                root.querySelectorAll('[data-oa-scroll-aperture]').forEach((el) => {
                    gsap.fromTo(
                        el,
                        { clipPath: 'inset(8% 4% 8% 4% round 24px)' },
                        {
                            clipPath: 'inset(0% 0% 0% 0% round 24px)',
                            duration: 0.85,
                            ease: 'power3.out',
                            clearProps: 'clipPath',
                            scrollTrigger: { trigger: el, start: 'top 85%', once: true },
                        }
                    );
                });

                root.querySelectorAll('[data-oa-parallax]').forEach((el) => {
                    const yAmt = parseFloat(el.getAttribute('data-oa-parallax') || '-16');
                    gsap.to(el, {
                        y: yAmt,
                        ease: 'none',
                        scrollTrigger: { trigger: el, start: 'top bottom', end: 'bottom top', scrub: 0.6 },
                    });
                });
            });

            root.querySelectorAll('[data-oa-text-reveal]').forEach((el) => {
                gsap.from(el.children, {
                    y: 16,
                    duration: 0.55,
                    stagger: 0.06,
                    ease: 'power2.out',
                    clearProps: 'transform',
                    scrollTrigger: { trigger: el, start: 'top 92%', once: true },
                });
            });
        }, root);
    }

    // ── 4. Optional Subtle Desktop Spotlight Cyan/Crimson Ambient Shader ─────
    const canvas = root.querySelector('canvas[data-oa-spotlight]');
    if (canvas && !prefersReduced && window.innerWidth >= 1024) {
        const gl = canvas.getContext('webgl', { alpha: true, antialias: false, powerPreference: 'low-power' });
        if (gl) {
            const vs = 'attribute vec2 p;void main(){gl_Position=vec4(p,0.0,1.0);}';
            const fs = `
                precision mediump float;
                uniform float u_t;
                uniform vec2 u_res;
                uniform vec2 u_ptr;
                void main(){
                    vec2 uv = gl_FragCoord.xy / u_res;
                    vec2 m = u_ptr / u_res;
                    float edge = smoothstep(0.55, 0.0, length(uv - m));
                    float rim = smoothstep(0.62, 0.0, length(uv - vec2(0.75 + 0.08 * sin(u_t * 0.4), 0.22)));
                    vec3 cyan = vec3(0.13, 0.82, 0.93) * (edge * 0.18 + rim * 0.10);
                    vec3 red = vec3(0.88, 0.11, 0.22) * (rim * 0.09);
                    gl_FragColor = vec4(cyan + red, clamp(edge * 0.32 + rim * 0.22, 0.0, 0.42));
                }
            `;
            const mk = (t, s) => {
                const sh = gl.createShader(t);
                gl.shaderSource(sh, s);
                gl.compileShader(sh);
                return sh;
            };
            const prog = gl.createProgram();
            gl.attachShader(prog, mk(gl.VERTEX_SHADER, vs));
            gl.attachShader(prog, mk(gl.FRAGMENT_SHADER, fs));
            gl.linkProgram(prog);
            if (gl.getProgramParameter(prog, gl.LINK_STATUS)) {
                gl.useProgram(prog);
                const buf = gl.createBuffer();
                gl.bindBuffer(gl.ARRAY_BUFFER, buf);
                gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
                const loc = gl.getAttribLocation(prog, 'p');
                gl.enableVertexAttribArray(loc);
                gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);

                const uT = gl.getUniformLocation(prog, 'u_t');
                const uRes = gl.getUniformLocation(prog, 'u_res');
                const uPtr = gl.getUniformLocation(prog, 'u_ptr');

                let px = 0.65, py = 0.35, inView = true, rafId = 0;
                const resize = () => {
                    const r = canvas.getBoundingClientRect();
                    canvas.width = Math.max(2, Math.floor(r.width * 0.45));
                    canvas.height = Math.max(2, Math.floor(r.height * 0.45));
                    gl.viewport(0, 0, canvas.width, canvas.height);
                };
                resize();

                const onMove = (e) => {
                    const r = canvas.getBoundingClientRect();
                    if (!r.width || !r.height) return;
                    px = Math.max(0, Math.min(1, (e.clientX - r.left) / r.width));
                    py = Math.max(0, Math.min(1, 1 - (e.clientY - r.top) / r.height));
                };
                window.addEventListener('mousemove', onMove, { passive: true });
                window.addEventListener('resize', resize, { passive: true });

                const io = new IntersectionObserver((entries) => {
                    inView = entries[0]?.isIntersecting ?? true;
                });
                io.observe(canvas);

                const start = performance.now();
                const tick = (now) => {
                    if (inView) {
                        gl.uniform1f(uT, (now - start) * 0.001);
                        gl.uniform2f(uRes, canvas.width, canvas.height);
                        gl.uniform2f(uPtr, px * canvas.width, py * canvas.height);
                        gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
                    }
                    rafId = requestAnimationFrame(tick);
                };
                rafId = requestAnimationFrame(tick);

                cleanups.push(() => {
                    cancelAnimationFrame(rafId);
                    io.disconnect();
                    window.removeEventListener('mousemove', onMove);
                    window.removeEventListener('resize', resize);
                    gl.getExtension('WEBGL_lose_context')?.loseContext();
                });
            }
        }
    }

    const teardown = () => {
        if (gsapCtx) gsapCtx.revert();
        cleanups.forEach((fn) => fn());
        delete root.dataset.oaBound;
    };
    window.addEventListener('pagehide', teardown, { once: true });
}
