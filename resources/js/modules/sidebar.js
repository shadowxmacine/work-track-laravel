const COLLAPSE_KEY = 'absensi-sidebar-collapsed';

export function initSidebar() {
    const sidebar = document.querySelector('[data-sidebar]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    if (!sidebar || !backdrop) return;

    const toggleMobile = (open) => {
        sidebar.classList.toggle('is-open', open);
        backdrop.classList.toggle('is-open', open);
    };

    document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => toggleMobile(!sidebar.classList.contains('is-open')));
    });

    backdrop.addEventListener('click', () => toggleMobile(false));

    if (localStorage.getItem(COLLAPSE_KEY) === '1') {
        sidebar.classList.add('is-collapsed');
    }

    document.querySelectorAll('[data-sidebar-collapse]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const collapsed = sidebar.classList.toggle('is-collapsed');
            localStorage.setItem(COLLAPSE_KEY, collapsed ? '1' : '0');
        });
    });
}
