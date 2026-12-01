export function initLiveClock() {
    const timeEl = document.querySelector('[data-live-clock]');
    const dateEl = document.querySelector('[data-live-date]');
    if (!timeEl && !dateEl) return;

    const update = () => {
        const now = new Date();
        if (timeEl) {
            timeEl.textContent = now.toLocaleTimeString('id-ID', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false,
            }).replace(/\./g, ':');
        }
        if (dateEl) {
            dateEl.textContent = now.toLocaleDateString('id-ID', {
                weekday: 'long',
                day: '2-digit',
                month: 'long',
                year: 'numeric',
            });
        }
    };

    update();
    window.setInterval(update, 1000);
}
