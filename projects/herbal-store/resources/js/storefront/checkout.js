// Checkout form: point out mistakes when a field is left, tick finished sections, and stop double orders.
// The server validates everything again; without JavaScript its messages appear in the same places.
const form = document.querySelector('[data-checkout]');

if (form) {
    const fields = [...form.querySelectorAll('.form-field input, .form-field textarea')];
    const problem = (field) => {
        if (field.required && field.value.trim() === '') return field.dataset.missing;
        return field.validity.valid ? '' : field.dataset.wrong ?? field.validationMessage;
    };
    const show = (field) => {
        const message = problem(field);
        document.getElementById(`${field.id}-error`).textContent = message;
        field.toggleAttribute('aria-invalid', Boolean(message));
        if (message) field.setAttribute('aria-invalid', 'true');
        return !message;
    };
    const tick = () => form.querySelectorAll('[data-checkout-section]').forEach((section) => {
        section.classList.toggle('is-complete', fields.filter((field) => section.contains(field)).every((field) => !problem(field)));
    });

    fields.forEach((field) => {
        field.addEventListener('blur', () => {
            // Leaving an untouched empty field is not a mistake yet.
            if (field.value !== '' || field.hasAttribute('aria-invalid')) show(field);
        });
        field.addEventListener('input', () => {
            if (field.hasAttribute('aria-invalid')) show(field);
            tick();
        });
        field.addEventListener('change', tick);
    });
    tick();

    const button = form.querySelector('[data-place-order]');
    const label = button.querySelector('[data-button-label]');
    let sending = false;
    form.addEventListener('submit', (event) => {
        const wrong = fields.filter((field) => !show(field));
        if (sending || wrong.length > 0) {
            event.preventDefault();
            wrong[0]?.focus();
            return;
        }
        sending = true;
        button.classList.add('is-busy');
        button.setAttribute('aria-busy', 'true');
        label.textContent = 'Placing your order…';
    });
    window.addEventListener('pageshow', () => {
        sending = false;
        button.classList.remove('is-busy');
        button.removeAttribute('aria-busy');
        label.textContent = 'Place order';
        tick();
    });

    // On small screens the summary sits above the form, folded to one line with the total.
    const summary = document.querySelector('[data-summary]');
    const handle = summary.querySelector('summary');
    const narrow = window.matchMedia('(max-width: 960px)');
    const fold = () => {
        summary.open = !narrow.matches;
        handle.tabIndex = narrow.matches ? 0 : -1;
    };
    handle.addEventListener('click', (event) => { if (!narrow.matches) event.preventDefault(); });
    narrow.addEventListener('change', fold);
    fold();
}
