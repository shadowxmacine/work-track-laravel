export function initDropdowns() {
    const closeAll = () => {
        document.querySelectorAll('.dropdown-menu.is-open').forEach((menu) => {
            menu.classList.remove('is-open');
        });
    };

    document.querySelectorAll('[data-dropdown-toggle]').forEach((trigger) => {
        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const target = document.getElementById(trigger.dataset.dropdownToggle);
            if (!target) return;

            const isOpen = target.classList.contains('is-open');
            closeAll();
            if (!isOpen) target.classList.add('is-open');
        });
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.dropdown')) closeAll();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAll();
    });
}
