import { reducedMotion } from './prefers-motion';

// On small screens the drawing sits inside the open item. When a taller item above closes, the
// page moves up under the reader, so bring the title they just tapped back into view.
document.querySelectorAll('.ingredient').forEach((item) => {
    const summary = item.querySelector('summary');
    summary.addEventListener('click', () => {
        if (item.open) return;
        setTimeout(() => {
            const headerBottom = document.querySelector('[data-site-header]')?.getBoundingClientRect().bottom ?? 0;
            if (item.open && summary.getBoundingClientRect().top < headerBottom) {
                summary.scrollIntoView({ block: 'start', behavior: reducedMotion() ? 'auto' : 'smooth' });
            }
        }, 360);
    });
});
