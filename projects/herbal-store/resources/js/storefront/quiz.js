import { play } from './prefers-motion';

const form = document.querySelector('[data-quiz]');
const steps = form ? [...form.querySelectorAll('[data-quiz-step]')] : [];

// Without JavaScript every question is visible; with it they are asked one at a time.
if (steps.length > 1) {
    const back = form.querySelector('[data-quiz-back]');
    const next = form.querySelector('[data-quiz-next]');
    const submit = form.querySelector('[data-quiz-submit]');
    const progress = form.querySelector('[data-quiz-progress]');
    const answered = (step) => Boolean(step.querySelector('input:checked'));
    let current = 0;

    const show = (index, moveFocus = true) => {
        current = index;
        steps.forEach((step, position) => { step.hidden = position !== index; });
        back.hidden = index === 0;
        next.hidden = index === steps.length - 1;
        submit.hidden = index !== steps.length - 1;
        progress.querySelector('[data-quiz-status]').textContent = `Question ${index + 1} of ${steps.length}`;
        progress.querySelector('[data-quiz-bar]').style.setProperty('--quiz-progress', (index + 1) / steps.length);
        if (moveFocus) {
            play(steps[index], 'is-entering');
            steps[index].querySelector('legend').focus();
        }
    };
    const advance = () => {
        if (!steps[current].querySelector('input').reportValidity()) return;
        show(current + 1);
    };

    progress.hidden = false;
    next.addEventListener('click', advance);
    back.addEventListener('click', () => show(current - 1));
    form.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target.matches('input') && current < steps.length - 1) {
            event.preventDefault();
            advance();
        }
    });

    // After a server error, open the question that needs attention; otherwise the first unanswered one.
    const failed = steps.findIndex((step) => step.querySelector('.field-error'));
    const unanswered = steps.findIndex((step) => !answered(step));
    show(failed >= 0 ? failed : Math.max(0, unanswered), false);
}
