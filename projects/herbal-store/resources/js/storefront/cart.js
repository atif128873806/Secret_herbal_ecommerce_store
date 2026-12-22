import { play } from './prefers-motion';

const region = document.querySelector('[data-toast-region]');
let dismissTimer;

function dismiss(toast) {
    toast.classList.add('is-leaving');
    setTimeout(() => toast.remove(), 200);
}

export function showToast(message, { image, error = false, action } = {}) {
    if (!region) return;
    clearTimeout(dismissTimer);

    const toast = document.createElement('div');
    toast.className = `toast${error ? ' is-error' : ''}`;
    if (!error) {
        const picture = document.createElement('img');
        picture.src = image;
        picture.alt = '';
        toast.append(picture);
    }
    const text = document.createElement('span');
    text.textContent = message;
    toast.append(text);
    if (action) {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = action.label;
        button.addEventListener('click', () => {
            clearTimeout(dismissTimer);
            dismiss(toast);
            action.run();
        });
        toast.append(button);
    } else if (!error) {
        const link = document.createElement('a');
        link.href = region.dataset.cartUrl;
        link.textContent = 'View cart';
        toast.append(link);
    }
    region.replaceChildren(toast);

    // Stay while the visitor is reading or about to use the link.
    const schedule = () => { dismissTimer = setTimeout(() => dismiss(toast), 6000); };
    ['mouseenter', 'focusin'].forEach((name) => toast.addEventListener(name, () => clearTimeout(dismissTimer)));
    ['mouseleave', 'focusout'].forEach((name) => toast.addEventListener(name, schedule));
    schedule();
}

export function setCartCount(count) {
    const badge = document.querySelector('[data-cart-count]');
    if (!badge) return;
    if (badge.textContent === String(count) && !badge.hidden) return;
    badge.textContent = count;
    badge.hidden = count === 0;
    badge.closest('[data-cart-link]')?.setAttribute('aria-label', `Cart, ${count} ${count === 1 ? 'item' : 'items'}`);
    play(badge, 'is-bumped');
}

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('[data-add-to-cart]');
    if (!form) return;
    event.preventDefault();

    const button = form.querySelector('button[type="submit"]');
    if (button.classList.contains('is-busy')) return;
    const label = button.querySelector('[data-button-label]');
    const original = label.dataset.original ??= label.textContent;
    button.classList.add('is-busy');
    button.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: new FormData(form),
        });
        if (![200, 409, 422, 429].includes(response.status)) throw new Error(`Unexpected status ${response.status}`);

        const result = await response.json();
        if (response.ok) {
            setCartCount(result.count);
            showToast(result.message, { image: form.dataset.image });
            document.dispatchEvent(new CustomEvent('cart:added'));
            label.textContent = 'Added';
            button.classList.add('is-done');
            setTimeout(() => {
                label.textContent = original;
                button.classList.remove('is-done');
            }, 1800);
        } else {
            showToast(response.status === 429 ? 'Too many requests. Please wait a moment and try again.' : result.message, { error: true });
        }
    } catch {
        // Expired session or no connection: let the browser submit the form normally.
        form.submit();
    } finally {
        button.classList.remove('is-busy');
        button.removeAttribute('aria-busy');
    }
});

export function enhanceSteppers(root = document) {
    root.querySelectorAll('[data-stepper]').forEach((stepper) => {
        const input = stepper.querySelector('input');
        const buttons = [...stepper.querySelectorAll('[data-step]')];
        const sync = () => buttons.forEach((button) => {
            const next = Number(input.value) + Number(button.dataset.step);
            button.disabled = input.disabled || next < Number(input.min) || next > Number(input.max);
        });
        buttons.forEach((button) => button.addEventListener('click', () => {
            const next = Number(input.value || input.min) + Number(button.dataset.step);
            input.value = Math.min(Number(input.max), Math.max(Number(input.min), next));
            sync();
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }));
        input.addEventListener('input', sync);
        sync();
    });
}

enhanceSteppers();
