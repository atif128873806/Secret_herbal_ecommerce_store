import { play, reducedMotion } from './prefers-motion';

document.querySelectorAll('[data-carousel]').forEach((section) => {
    const track = section.querySelector('[data-carousel-track]');
    const progress = section.querySelector('[data-carousel-progress]');
    const previous = section.querySelector('[data-carousel-prev]');
    const next = section.querySelector('[data-carousel-next]');
    const controls = section.querySelector('.carousel-controls');
    const behavior = () => (reducedMotion() ? 'auto' : 'smooth');

    const update = () => {
        const maxScroll = track.scrollWidth - track.clientWidth;
        const scrollable = maxScroll > 4;
        const visible = scrollable ? track.clientWidth / track.scrollWidth : 1;
        progress.style.setProperty('--progress-size', visible);
        progress.style.setProperty('--progress-position', `${scrollable ? (track.scrollLeft / maxScroll) * (1 - visible) * 100 : 0}%`);
        controls.hidden = !scrollable;
        previous.disabled = track.scrollLeft < 4;
        next.disabled = track.scrollLeft > maxScroll - 4;
    };
    const step = (direction) => track.scrollBy({ left: direction * track.clientWidth * 0.82, behavior: behavior() });

    previous.addEventListener('click', () => step(-1));
    next.addEventListener('click', () => step(1));
    track.addEventListener('scroll', update, { passive: true });
    new ResizeObserver(update).observe(track);

    if (!section.matches('[data-product-carousel]')) return;

    const slides = [...section.querySelectorAll('[data-slide]')];
    const tabs = [...section.querySelectorAll('[data-product-filter]')];
    const empty = section.querySelector('[data-carousel-empty]');
    const patterns = {
        'anti acne': /acne|breakout|salicylic/,
        'skin brightening': /bright|dull|tone|glow/,
        'hair fall': /hair|fall|anagrow/,
        'dry skin': /dry|urea|moistur/,
    };

    tabs.forEach((tab) => tab.addEventListener('click', () => {
        const pattern = patterns[tab.dataset.productFilter.toLowerCase()];
        tabs.forEach((other) => {
            other.classList.toggle('is-active', other === tab);
            other.setAttribute('aria-pressed', String(other === tab));
        });
        slides.forEach((slide) => {
            slide.hidden = Boolean(pattern) && !pattern.test(slide.dataset.filterText);
            if (!slide.hidden) play(slide, 'is-entering');
        });
        empty.hidden = slides.some((slide) => !slide.hidden);
        track.scrollTo({ left: 0 });
        update();
    }));
});
