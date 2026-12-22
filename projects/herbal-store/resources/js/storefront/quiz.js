import { play, reducedMotion } from './prefers-motion';

const form = document.querySelector('[data-quiz]');
const steps = form ? [...form.querySelectorAll('[data-quiz-step]')] : [];

// Without JavaScript every question is visible; with it they are asked one at a time.
if (steps.length > 0) {
    const back = form.querySelector('[data-quiz-back]');
    const next = form.querySelector('[data-quiz-next]');
    const submit = form.querySelector('[data-quiz-submit]');
    const progress = form.querySelector('[data-quiz-progress]');
    const vine = form.querySelector('[data-quiz-vine]');
    const answered = (step) => Boolean(step.querySelector('input:checked'));
    let current = 0;
    let advancing;

    // The vine reaches one flower for every question answered so far.
    const grow = () => {
        const done = current + (answered(steps[current]) ? 1 : 0);
        vine.style.setProperty('--growth', Math.max(0.05, done / steps.length));
    };
    const show = (index, moveFocus = true) => {
        clearTimeout(advancing);
        const direction = index < current ? 'is-returning' : 'is-entering';
        current = index;
        steps.forEach((step, position) => { step.hidden = position !== index; });
        back.hidden = index === 0;
        next.hidden = index === steps.length - 1;
        submit.hidden = index !== steps.length - 1;
        progress.querySelector('[data-quiz-status]').textContent = `Question ${index + 1} of ${steps.length}`;
        grow();
        if (moveFocus) {
            play(steps[index], direction);
            steps[index].querySelector('legend').focus({ preventScroll: true });
            if (form.getBoundingClientRect().top < 0) form.scrollIntoView({ block: 'start' });
        }
    };
    const advance = () => {
        if (!steps[current].querySelector('input').reportValidity()) return;
        show(current + 1);
    };

    progress.hidden = false;
    next.addEventListener('click', advance);
    back.addEventListener('click', () => show(current - 1));
    form.addEventListener('change', grow);

    // A tap or click moves on by itself once the vine has grown. Choosing with the keyboard
    // never does, because arrow keys pass through every answer on the way to the right one.
    let tapped = false;
    form.addEventListener('pointerdown', (event) => { tapped = Boolean(event.target.closest('.quiz-option')); });
    form.addEventListener('keydown', (event) => {
        tapped = false;
        clearTimeout(advancing);
        if (event.key === 'Enter' && event.target.matches('input') && current < steps.length - 1) {
            event.preventDefault();
            advance();
        }
    });
    form.addEventListener('click', (event) => {
        if (!tapped || !event.target.matches('.quiz-option input') || current === steps.length - 1) return;
        clearTimeout(advancing);
        advancing = setTimeout(advance, reducedMotion() ? 250 : 750);
    });

    // After a server error, open the question that needs attention; otherwise the first unanswered one.
    const failed = steps.findIndex((step) => step.querySelector('.field-error'));
    const unanswered = steps.findIndex((step) => !answered(step));
    show(failed >= 0 ? failed : Math.max(0, unanswered), false);
}

// Result page: keep the total in step with the ticked products.
const routine = document.querySelector('[data-routine]');
if (routine) {
    const update = () => {
        const chosen = [...routine.querySelectorAll('input[type="checkbox"]:checked')];
        const total = chosen.reduce((sum, input) => sum + Number(input.dataset.price), 0);
        routine.querySelector('[data-routine-count]').textContent = `${chosen.length} ${chosen.length === 1 ? 'product' : 'products'}`;
        routine.querySelector('[data-routine-total]').textContent = `Rs. ${total.toLocaleString('en-US')}`;
        routine.querySelector('button[type="submit"]').disabled = chosen.length === 0;
    };
    routine.addEventListener('change', update);
    update(); // The browser may restore ticks when the visitor comes back.
}
