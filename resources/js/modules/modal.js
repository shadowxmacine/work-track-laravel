export function initModals() {
    const closeAll = () => {
        document.querySelectorAll('.modal-overlay.is-open').forEach((modal) => {
            modal.classList.remove('is-open');
        });
    };

    document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const modal = document.getElementById(trigger.dataset.modalOpen);
            if (!modal) return;

            const form = modal.querySelector('form');
            if (form && trigger.dataset.modalAction) {
                form.action = trigger.dataset.modalAction;
            }

            const methodInput = form?.querySelector('input[name="_method"]');
            if (methodInput && trigger.dataset.modalMethod) {
                methodInput.value = trigger.dataset.modalMethod;
            }

            const titleEl = modal.querySelector('[data-modal-title]');
            if (titleEl && trigger.dataset.modalTitle) {
                titleEl.textContent = trigger.dataset.modalTitle;
            }

            const taskLabelEl = modal.querySelector('[data-task-label]');
            if (taskLabelEl && trigger.dataset.taskLabel) {
                taskLabelEl.textContent = trigger.dataset.taskLabel;
            }

            if (trigger.dataset.modalFill) {
                const payload = JSON.parse(trigger.dataset.modalFill);
                Object.entries(payload).forEach(([key, value]) => {
                    const input = form?.querySelector(`[name="${key}"]`);
                    if (!input) return;

                    if (input.type === 'file') {
                        input.value = '';
                        return;
                    }

                    if (input.type === 'checkbox') {
                        input.checked = Boolean(value);
                        return;
                    }

                    input.value = value ?? '';
                });
            }

            const passwordNote = modal.querySelector('[data-password-hint]');
            if (passwordNote) {
                const isEdit = (trigger.dataset.modalMethod || 'POST').toUpperCase() !== 'POST';
                passwordNote.classList.toggle('hidden', !isEdit);
                const passField = form?.querySelector('input[name="password"]');
                if (passField) passField.required = !isEdit;
            }

            modal.dispatchEvent(new CustomEvent('modal:opened'));
            modal.classList.add('is-open');
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach((btn) => {
        btn.addEventListener('click', closeAll);
    });

    document.querySelectorAll('.modal-overlay').forEach((overlay) => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) closeAll();
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAll();
    });
}
