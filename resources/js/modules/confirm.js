export function initConfirmations() {
    document.querySelectorAll('[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const message = form.dataset.confirm || 'Yakin melanjutkan aksi ini?';
            if (!window.confirm(message)) {
                e.preventDefault();
            }
        });
    });
}
