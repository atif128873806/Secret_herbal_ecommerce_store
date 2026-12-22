import { reducedMotion } from './prefers-motion';

if (!reducedMotion() && 'IntersectionObserver' in window) {
    // Only elements below the fold are hidden first, so nothing visible ever flickers.
    const observer = new IntersectionObserver((entries) => {
        entries.filter((entry) => entry.isIntersecting).forEach((entry) => {
            entry.target.classList.remove('is-waiting');
            observer.unobserve(entry.target);
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });

    document.querySelectorAll('[data-reveal], [data-grow]').forEach((element) => {
        if (element.getBoundingClientRect().top < window.innerHeight) return;
        element.classList.add('is-waiting');
        observer.observe(element);
    });

    // Hero depth: nearer objects follow the pointer slightly more than distant ones.
    const art = document.querySelector('[data-hero-art]');
    if (art && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        const packs = [...art.querySelectorAll('.art-pack')];
        let frame;
        art.closest('.home-hero').addEventListener('pointermove', (event) => {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(() => {
                const offset = event.clientX / window.innerWidth - 0.5;
                packs.forEach((pack, index) => { pack.style.translate = `${(offset * (5 + index * 4)).toFixed(2)}px 0`; });
            });
        });
    }
}

const marquee = document.querySelector('[data-marquee]');
const toggle = document.querySelector('[data-marquee-toggle]');
if (marquee && toggle && !reducedMotion()) {
    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        const paused = marquee.classList.toggle('is-paused');
        toggle.setAttribute('aria-pressed', String(paused));
    });
}
