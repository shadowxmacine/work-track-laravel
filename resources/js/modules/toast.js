export function initToasts() {
    document.querySelectorAll('[data-toast]').forEach((toast) => {
        const closeBtn = toast.querySelector('[data-toast-close]');
        const dismiss = () => toast.remove();

        closeBtn?.addEventListener('click', dismiss);
        window.setTimeout(dismiss, 4500);
    });
}
