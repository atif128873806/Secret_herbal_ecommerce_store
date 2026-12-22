// Suggestions under the search box. The form works without this: it opens the catalog page.
const form = document.querySelector('form[data-suggest-url]');

if (form) {
    const panel = form.closest('details');
    const input = form.querySelector('input[name="q"]');
    const box = panel.querySelector('[data-suggestions]');
    const status = panel.querySelector('[data-suggestions-status]');
    const cache = new Map();
    let timer;
    let request;
    let shown = null;

    const options = () => [...box.querySelectorAll('[role="option"]')];
    const term = () => input.value.trim().replace(/\s+/g, ' ');

    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', 'search-options');
    input.setAttribute('aria-expanded', 'false');

    function activate(option) {
        options().forEach((item) => {
            item.classList.toggle('is-active', item === option);
            item.setAttribute('aria-selected', String(item === option));
        });
        if (option) {
            input.setAttribute('aria-activedescendant', option.id);
            option.scrollIntoView({ block: 'nearest' });
        } else {
            input.removeAttribute('aria-activedescendant');
        }
    }

    function show(value, html) {
        shown = value;
        box.innerHTML = html;
        box.hidden = html === '';
        status.textContent = box.firstElementChild?.dataset.status ?? '';
        input.setAttribute('aria-expanded', String(options().length > 0));
        activate(null);
    }

    async function suggest() {
        // One letter matches almost everything, so the best sellers stay until there are two.
        const value = term().length > 1 ? term() : '';
        request?.abort();
        form.classList.remove('is-loading');
        if (value === shown) return;
        if (cache.has(value)) {
            show(value, cache.get(value));
            return;
        }

        const current = new AbortController();
        request = current;
        form.classList.add('is-loading');
        try {
            const response = await fetch(`${form.dataset.suggestUrl}?${new URLSearchParams({ q: value })}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: current.signal,
            });
            if (!response.ok) throw new Error(`Search answered ${response.status}`);
            const html = await response.text();
            if (current.signal.aborted) return;
            cache.set(value, html);
            show(value, html);
        } catch (error) {
            // Old suggestions would be wrong for the new words; pressing Enter still searches.
            if (error.name !== 'AbortError') show(null, '');
        } finally {
            if (request === current) form.classList.remove('is-loading');
        }
    }

    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(suggest, 160);
    });
    panel.addEventListener('toggle', () => { if (panel.open) suggest(); });

    input.addEventListener('keydown', (event) => {
        const list = options();
        const position = list.findIndex((item) => item.classList.contains('is-active'));
        if (event.key === 'Enter' && position >= 0) {
            event.preventDefault();
            list[position].click();
        } else if ((event.key === 'ArrowDown' || event.key === 'ArrowUp') && list.length) {
            event.preventDefault();
            // Stepping past either end returns to the typed text.
            const slots = list.length + 1;
            const next = (position + 1 + (event.key === 'ArrowDown' ? 1 : slots - 1)) % slots;
            activate(list[next - 1] ?? null);
        }
    });
}
