import { play } from './prefers-motion';

const gallery = document.querySelector('[data-gallery]');
if (gallery) {
    const main = gallery.querySelector('[data-gallery-main]');
    const thumbs = [...gallery.querySelectorAll('[data-gallery-thumb]')];
    thumbs.forEach((thumb) => thumb.addEventListener('click', (event) => {
        event.preventDefault();
        main.src = thumb.href;
        main.alt = thumb.querySelector('img').alt;
        thumbs.forEach((other) => other.removeAttribute('aria-current'));
        thumb.setAttribute('aria-current', 'true');
        play(main, 'is-swapping');
    }));
}

// Small screens: keep "Add to cart" in reach once the real button has scrolled away.
const buyBar = document.querySelector('[data-buy-bar]');
const buyForm = document.getElementById('detail-add-form');
if (buyBar && buyForm) {
    // The huge bottom margin counts "still below" as visible, so jumping straight past the form is noticed too.
    new IntersectionObserver(([entry]) => {
        const show = !entry.isIntersecting;
        buyBar.classList.toggle('is-visible', show);
        buyBar.inert = !show;
    }, { rootMargin: '0px 0px 100000px 0px' }).observe(buyForm);
}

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
