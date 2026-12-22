const list = document.querySelector('[data-faq]');
const form = document.querySelector('[data-faq-search]');

if (list && form) {
    const input = form.querySelector('input');
    const status = form.querySelector('[data-faq-status]');
    const none = list.querySelector('[data-faq-none]');
    const groups = [...list.querySelectorAll('.faq-group')];
    const plain = (text) => text.toLowerCase().normalize('NFKD').replace(/[^\p{L}\p{N}\s]/gu, '');
    const items = [...list.querySelectorAll('.faq-item')].map((item) => ({
        item, text: plain(`${item.textContent} ${item.dataset.also ?? ''} ${item.closest('.faq-group').querySelector('h2').textContent}`),
    }));

    const filter = () => {
        const words = plain(input.value).split(/\s+/).filter(Boolean);
        const found = items.filter(({ item, text }) => {
            item.hidden = !words.every((word) => text.includes(word));
            return !item.hidden;
        });
        groups.forEach((group) => { group.hidden = !group.querySelector('.faq-item:not([hidden])'); });
        none.hidden = found.length > 0;
        status.textContent = words.length ? `${found.length} ${found.length === 1 ? 'question matches' : 'questions match'}` : '';
        if (words.length && found.length === 1) found[0].item.open = true;
    };

    form.hidden = false;
    input.addEventListener('input', filter);
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        (list.querySelector('.faq-item:not([hidden]) summary') ?? input).focus();
    });

    // A drawer always leads to its questions, even while a search is hiding them.
    document.querySelectorAll('.faq-drawer').forEach((drawer) => drawer.addEventListener('click', () => {
        if (!input.value) return;
        input.value = '';
        filter();
    }));

    // A link to one question opens it.
    const openLinked = () => {
        const linked = items.find(({ item }) => `#${item.id}` === location.hash);
        if (linked) linked.item.open = true;
    };
    openLinked();
    window.addEventListener('hashchange', openLinked);
    if (input.value) filter();
}
