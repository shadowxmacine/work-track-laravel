export function initEmptyGuides() {
    const modal = document.getElementById('empty-guide-modal');
    if (!modal) return;

    const titleEl = modal.querySelector('[data-empty-guide-title]');
    const bodyEl = modal.querySelector('[data-empty-guide-body]');

    document.querySelectorAll('[data-empty-guide]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            if (titleEl) {
                titleEl.textContent = trigger.dataset.guideTitle || 'Panduan Alur Fitur';
            }
            if (bodyEl) {
                bodyEl.textContent = trigger.dataset.guideBody || '';
            }
            modal.classList.add('is-open');
        });
    });
}
