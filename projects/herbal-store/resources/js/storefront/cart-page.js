import { enhanceSteppers, setCartCount, showToast } from './cart';
import { watchBuyBar } from './product';
import { play, reducedMotion } from './prefers-motion';

// The cart changes in place: each form is sent in the background and the server's own cart page
// replaces the section, so prices, stock messages and totals always come from one template.
// Without JavaScript the same forms reload the page.
const page = document.querySelector('[data-cart-page]');

if (page) {
    const announce = document.querySelector('[data-cart-announce]');
    let queue = Promise.resolve();
    let waiting = 0;
    const timers = new Map();

    const render = (html) => {
        const incoming = new DOMParser().parseFromString(html, 'text/html');
        const next = incoming.querySelector('[data-cart-page]');
        if (!next) throw new Error('Cart page missing from response');

        const focusKey = page.contains(document.activeElement) ? document.activeElement.dataset.focusKey : null;
        const hadFocus = page.contains(document.activeElement);
        const vine = next.querySelector('[data-vine]');
        const growth = vine?.style.getPropertyValue('--growth');
        const before = page.querySelector('[data-vine]')?.style.getPropertyValue('--growth');
        const total = page.querySelector('.summary-grand-total dd')?.textContent;
        if (vine && before) vine.style.setProperty('--growth', before);

        page.dataset.count = next.dataset.count;
        page.replaceChildren(...next.childNodes);
        enhanceSteppers(page);
        watchBuyBar(page);
        setCartCount(Number(page.dataset.count));

        if (vine) requestAnimationFrame(() => requestAnimationFrame(() => vine.style.setProperty('--growth', growth)));
        const newTotal = page.querySelector('.summary-grand-total dd');
        if (newTotal && newTotal.textContent !== total) play(newTotal, 'is-updated');

        if (hadFocus) {
            const same = focusKey && page.querySelector(`[data-focus-key="${focusKey}"]`);
            // A stepper button can become unavailable at its limit; its number field never does.
            const target = same?.disabled ? same.closest('[data-stepper]').querySelector('input') : same;
            (target || page.querySelector('h1')).focus({ preventScroll: true });
        }
        return incoming.querySelector('.flash-message')?.textContent.trim() ?? '';
    };

    const request = async (url, body) => {
        const response = await fetch(url, body ? { method: 'POST', body } : {});
        if (!response.ok) throw new Error(`Unexpected status ${response.status}`);
        return response.text();
    };

    // One request at a time, so two quick changes cannot overwrite each other's cart.
    const run = (task) => {
        waiting += 1;
        page.setAttribute('aria-busy', 'true');
        queue = queue.then(task).finally(() => {
            waiting -= 1;
            if (waiting === 0) page.removeAttribute('aria-busy');
        });
        return queue;
    };

    const save = (form) => {
        clearTimeout(timers.get(form.action));
        timers.delete(form.action);
        const body = new FormData(form);
        run(async () => {
            try {
                const html = await request(form.action, body);
                if (waiting > 1 || timers.size > 0) return; // A newer change is on its way.
                const message = render(html);
                announce.textContent = `${message} ${page.querySelector('.summary-grand-total')?.textContent ?? ''}`;
                if (message !== 'Cart updated.' && message) showToast(message, { error: true });
            } catch {
                form.submit();
            }
        });
    };

    const remove = (form) => {
        const row = form.closest('[data-cart-item]');
        const { restoreUrl, quantity, name, image } = form.dataset;
        const body = new FormData(form);
        const token = body.get('_token');
        row.inert = true;
        run(async () => {
            try {
                const html = await request(form.action, body);
                if (!reducedMotion()) {
                    row.style.overflow = 'hidden';
                    await row.animate([{ height: `${row.offsetHeight}px`, opacity: 1 }, { height: '0px', paddingBlock: 0, opacity: 0, transform: 'translateX(-40px)' }], { duration: 300, easing: 'cubic-bezier(.2,.7,.2,1)' }).finished;
                }
                render(html);
                page.querySelector('h1').focus({ preventScroll: true });
                showToast(`${name} removed.`, { image, action: { label: 'Undo', run: () => restore(restoreUrl, quantity, token) } });
            } catch {
                form.submit();
            }
        });
    };

    const restore = (url, quantity, token) => run(async () => {
        const body = new FormData();
        body.set('_token', token);
        body.set('quantity', quantity);
        try {
            render(await request(url, body).then(() => request(window.location.href)));
            page.querySelector('h1').focus({ preventScroll: true });
        } catch {
            window.location.reload();
        }
    });

    page.addEventListener('change', (event) => {
        const form = event.target.closest('[data-quantity-form]');
        if (!form || !form.querySelector('input[name="quantity"]').checkValidity()) return;
        clearTimeout(timers.get(form.action));
        timers.set(form.action, setTimeout(() => save(form), 400));
    });
    page.addEventListener('submit', (event) => {
        if (event.target.matches('[data-quantity-form]')) {
            event.preventDefault();
            if (event.target.reportValidity()) save(event.target);
        } else if (event.target.matches('[data-remove-form]')) {
            event.preventDefault();
            remove(event.target);
        }
    });

    // A suggestion was added from the cart page itself.
    document.addEventListener('cart:added', () => run(async () => {
        try {
            render(await request(window.location.href));
        } catch {
            window.location.reload();
        }
    }));
    page.classList.add('is-live');
}
