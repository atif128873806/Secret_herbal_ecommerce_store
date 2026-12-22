import { play } from './prefers-motion';

const gallery = document.querySelector('[data-gallery]');
if (gallery) {
    const main = gallery.querySelector('[data-gallery-main]');
    const thumbs = [...gallery.querySelectorAll('[data-gallery-thumb]')];
    thumbs.forEach((thumb) => thumb.addEventListener('click', (event) => {
        event.preventDefault();
        main.src = thumb.href;
        main.alt = thumb.querySelector('img').alt;
        if (main.parentElement.matches('[data-zoom]')) main.parentElement.href = thumb.href;
        thumbs.forEach((other) => other.removeAttribute('aria-current'));
        thumb.setAttribute('aria-current', 'true');
        play(main, 'is-swapping');
    }));
}

// The picture links to its own file; with JavaScript it opens over the page instead.
const zoom = document.querySelector('[data-zoom]');
const zoomDialog = document.querySelector('[data-zoom-dialog]');
if (zoom && zoomDialog?.showModal) {
    const large = zoomDialog.querySelector('img');
    zoom.addEventListener('click', (event) => {
        if (event.metaKey || event.ctrlKey || event.shiftKey) return;
        event.preventDefault();
        const shown = zoom.querySelector('img');
        large.src = shown.src;
        large.alt = shown.alt;
        zoomDialog.showModal();
    });
    // Anywhere outside the picture closes it.
    zoomDialog.addEventListener('click', (event) => { if (event.target !== large) zoomDialog.close(); });
}

// Small screens: keep the main button in reach while it is off screen.
export function watchBuyBar(root = document) {
    const bar = root.querySelector('[data-buy-bar]');
    const target = bar && document.getElementById(bar.dataset.buyBar);
    if (!target) return;
    // On product pages the huge bottom margin counts "still below" as visible, so the bar waits
    // until the form has been passed. The cart shows it whenever the button cannot be seen.
    const rootMargin = 'buyBarAlways' in bar.dataset ? '0px' : '0px 0px 100000px 0px';
    new IntersectionObserver(([entry]) => {
        const show = !entry.isIntersecting;
        bar.classList.toggle('is-visible', show);
        bar.inert = !show;
    }, { rootMargin }).observe(target);
}

watchBuyBar();

// Carry the clicked product picture across to its own page (browsers with view transitions).
if ('onpageswap' in window) {
    const name = 'product-image';
    const main = document.querySelector('[data-gallery-main]');
    if (main) main.style.viewTransitionName = name;
    document.addEventListener('click', (event) => {
        const picture = event.target.closest('[data-product-link]')?.closest('.product-card')?.querySelector('.product-image');
        if (!picture) return;
        document.querySelectorAll('[data-gallery-main], .product-image').forEach((image) => { image.style.viewTransitionName = ''; });
        picture.style.viewTransitionName = name;
    });
}
