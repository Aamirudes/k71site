import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

export function mountMotionStage() {
    const mm = gsap.matchMedia();

    mm.add('(prefers-reduced-motion: reduce)', () => {
        document.querySelectorAll('[data-k71-wipe], [data-k71-stagger-reveal], [data-k71-line-reveal]').forEach((el) => {
            el.style.clipPath = 'none';
            el.style.opacity = '1';
            el.style.transform = 'none';
        });
    });

    mm.add('(min-width: 768px) and (prefers-reduced-motion: no-preference)', () => {
        document.querySelectorAll('[data-k71-hscroll]').forEach((wrap) => {
            if (wrap.dataset.k71HscrollBound === '1') return;
            wrap.dataset.k71HscrollBound = '1';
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

        document.querySelectorAll('[data-k71-kinetic-marquee]').forEach((marquee) => {
            if (marquee.dataset.k71MarqBound === '1') return;
            marquee.dataset.k71MarqBound = '1';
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

        document.querySelectorAll('[data-k71-parallax-y]').forEach((el) => {
            const amt = parseFloat(el.getAttribute('data-k71-parallax-y') || '-28');
            gsap.to(el, {
                y: amt,
                ease: 'none',
                scrollTrigger: { trigger: el, start: 'top bottom', end: 'bottom top', scrub: 0.7 },
            });
        });
    });

    mm.add('(prefers-reduced-motion: no-preference)', () => {
        document.querySelectorAll('[data-k71-stagger-reveal]').forEach((container) => {
            if (container.dataset.k71StagBound === '1') return;
            container.dataset.k71StagBound = '1';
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
