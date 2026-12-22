import { reducedMotion } from './prefers-motion';

// The stem on the story page grows to where the reader is, and never shrinks back.
const path = document.querySelector('[data-story-path]');

if (path && !reducedMotion()) {
    const chapters = [...path.querySelectorAll('[data-story-chapter]')];
    let grown = 0;
    let frame;

    const grow = () => {
        frame = null;
        const height = path.offsetHeight;
        const reader = window.innerHeight * 0.68 - path.getBoundingClientRect().top;
        const atEnd = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4;
        grown = Math.min(height, Math.max(grown, atEnd ? height : reader));
        path.style.setProperty('--grown', `${grown.toFixed(1)}px`);
        // Follows the wave in the stem picture: 320px long, 16.5px to each side at its widest.
        path.style.setProperty('--sway', `${(Math.sin((grown / 320) * 2 * Math.PI) * 16.5).toFixed(1)}px`);
        chapters.forEach((chapter) => {
            const node = chapter.querySelector('.story-node');
            const middle = chapter.offsetTop + node.offsetTop + node.offsetHeight / 2;
            if (grown >= middle) chapter.classList.add('is-reached');
        });
    };
    const schedule = () => { frame ??= requestAnimationFrame(grow); };

    path.classList.add('is-growing');
    grow();
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule);
}
