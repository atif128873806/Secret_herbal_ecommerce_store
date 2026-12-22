const header = document.querySelector('[data-site-header]');
if (header) {
    const update = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
    window.addEventListener('scroll', update, { passive: true });
    update();
}

// Search and menus are native <details>; close them on outside click, Escape, or when the other opens.
const panels = [...document.querySelectorAll('.header-search-panel, .mobile-menu, .shop-menu')];
panels.forEach((panel) => {
    panel.addEventListener('toggle', () => {
        if (!panel.open) return;
        panels.filter((other) => other !== panel).forEach((other) => { other.open = false; });
        panel.querySelector('input')?.focus();
    });
    // Tabbing past the last link leaves the panel, so it should not stay open over the page.
    panel.addEventListener('focusout', (event) => {
        if (event.relatedTarget && !panel.contains(event.relatedTarget)) panel.open = false;
    });
    panel.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => { panel.open = false; }));
});
document.addEventListener('click', (event) => {
    panels.forEach((panel) => { if (panel.open && !panel.contains(event.target)) panel.open = false; });
});
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    panels.filter((panel) => panel.open).forEach((panel) => {
        panel.open = false;
        panel.querySelector('summary')?.focus();
    });
});

document.querySelectorAll('[data-auto-submit]').forEach((form) => {
    form.querySelectorAll('select').forEach((select) => select.addEventListener('change', () => form.requestSubmit()));
});
