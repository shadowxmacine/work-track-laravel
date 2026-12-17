export function initDrawers() {
    const closeAll = () => {
        document.querySelectorAll('.drawer-overlay.is-open').forEach((drawer) => {
            drawer.classList.remove('is-open');
        });
    };

    document.querySelectorAll('[data-drawer-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const targetId = trigger.dataset.drawerOpen;
            const drawer = document.getElementById(targetId);
            if (!drawer) return;

            if (trigger.dataset.drawerFill) {
                const payload = JSON.parse(trigger.dataset.drawerFill);
                Object.entries(payload).forEach(([key, val]) => {
                    drawer.querySelectorAll(`[data-drawer-field="${key}"]`).forEach((el) => {
                        el.textContent = val || '-';
                    });
                });
            }

            closeAll();
            drawer.classList.add('is-open');
        });
    });

    document.querySelectorAll('[data-drawer-close]').forEach((btn) => {
        btn.addEventListener('click', closeAll);
    });

    document.querySelectorAll('.drawer-overlay').forEach((overlay) => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) closeAll();
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAll();
    });
}
