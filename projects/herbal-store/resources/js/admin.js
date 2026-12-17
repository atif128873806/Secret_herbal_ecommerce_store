// Admin panel interactions: mobile sidebar, confirmation prompts, auto-submit filters,
// and dynamic quiz option rows.

const body = document.body;
const menuToggle = document.querySelector('[data-admin-menu]');
const sidebar = document.getElementById('admin-sidebar');

function setMenuOpen(open) {
    if (!menuToggle) return;
    body.classList.toggle('admin-nav-open', open);
    menuToggle.setAttribute('aria-expanded', String(open));
    if (open) {
        sidebar?.querySelector('.admin-nav a')?.focus();
    }
}

menuToggle?.addEventListener('click', () => {
    setMenuOpen(!body.classList.contains('admin-nav-open'));
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && body.classList.contains('admin-nav-open')) {
        setMenuOpen(false);
        menuToggle?.focus();
    }
});

document.addEventListener('click', (event) => {
    if (!body.classList.contains('admin-nav-open')) return;
    if (event.target.closest('#admin-sidebar') || event.target.closest('[data-admin-menu]')) return;
    setMenuOpen(false);
});

// Desktop sidebar collapse/expand (icon toggle in the top bar, preference persisted).
const sidebarToggle = document.querySelector('[data-admin-sidebar-toggle]');
const desktopShell = window.matchMedia('(min-width: 1025px)');
const SIDEBAR_STORAGE_KEY = 'herbal-admin-sidebar-collapsed';

function applySidebarCollapsed(collapsed, persist = true) {
    const label = collapsed ? 'Expand sidebar' : 'Collapse sidebar';

    document.documentElement.classList.toggle('admin-sidebar-collapsed', collapsed);
    sidebarToggle?.setAttribute('aria-expanded', String(!collapsed));
    sidebarToggle?.setAttribute('aria-label', label);
    sidebarToggle?.setAttribute('title', label);

    if (persist) {
        try {
            window.localStorage.setItem(SIDEBAR_STORAGE_KEY, collapsed ? '1' : '0');
        } catch (error) {}
    }
}

if (sidebarToggle && sidebar) {
    applySidebarCollapsed(document.documentElement.classList.contains('admin-sidebar-collapsed'), false);

    sidebarToggle.addEventListener('click', () => {
        applySidebarCollapsed(!document.documentElement.classList.contains('admin-sidebar-collapsed'));
    });

    desktopShell.addEventListener('change', (event) => {
        if (event.matches) {
            setMenuOpen(false);
        }
        applySidebarCollapsed(document.documentElement.classList.contains('admin-sidebar-collapsed'), false);
    });
}

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm || 'Are you sure?')) {
            event.preventDefault();
        }
    });
});

document.querySelectorAll('[data-auto-submit]').forEach((form) => {
    form.querySelectorAll('select').forEach((select) => {
        select.addEventListener('change', () => form.requestSubmit());
    });
});

const optionsList = document.querySelector('[data-options-list]');
const optionTemplate = document.querySelector('[data-option-template]');
const addOptionButton = document.querySelector('[data-add-option]');
let optionIndex = optionsList ? optionsList.querySelectorAll('.admin-option-row').length : 0;

function bindRemoveButtons(root) {
    root.querySelectorAll('[data-remove-option]').forEach((button) => {
        if (button.dataset.bound === 'true') return;
        button.dataset.bound = 'true';
        button.addEventListener('click', () => {
            const row = button.closest('.admin-option-row');
            const rows = optionsList.querySelectorAll('.admin-option-row');
            if (rows.length <= 2) {
                window.alert('Keep at least two answer options.');
                return;
            }
            row?.remove();
        });
    });
}

if (optionsList) {
    bindRemoveButtons(optionsList);
    addOptionButton?.addEventListener('click', () => {
        if (!optionTemplate) return;
        const markup = optionTemplate.innerHTML.replaceAll('__INDEX__', String(optionIndex++));
        const wrapper = document.createElement('div');
        wrapper.innerHTML = markup.trim();
        const row = wrapper.firstElementChild;
        if (row) {
            optionsList.appendChild(row);
            bindRemoveButtons(optionsList);
            row.querySelector('input')?.focus();
        }
    });
}

// Dashboard charts: Chart.js is loaded only when the dashboard payload is present.
const chartDataElement = document.getElementById('dashboard-chart-data');
if (chartDataElement) {
    try {
        const chartData = JSON.parse(chartDataElement.textContent);
        import('./admin-charts.js')
            .then(({ initDashboardCharts }) => initDashboardCharts(chartData))
            .catch(() => {
                document.querySelectorAll('[data-chart-error]').forEach((message) => {
                    message.hidden = false;
                });
            });
    } catch {
        document.querySelectorAll('[data-chart-error]').forEach((message) => {
            message.hidden = false;
        });
    }
}
