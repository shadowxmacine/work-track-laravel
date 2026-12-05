export function initTableFilter() {
    document.querySelectorAll('[data-table-search]').forEach((input) => {
        const target = document.getElementById(input.dataset.tableSearch);
        if (!target) return;

        input.addEventListener('input', () => {
            const term = input.value.trim().toLowerCase();
            target.querySelectorAll('tbody tr').forEach((row) => {
                const match = row.textContent.toLowerCase().includes(term);
                row.classList.toggle('hidden', !match);
            });
        });
    });
}

export function initCardSearch() {
    document.querySelectorAll('[data-card-search]').forEach((input) => {
        const container = document.getElementById(input.dataset.cardSearch);
        if (!container) return;

        input.addEventListener('input', () => {
            const term = input.value.trim().toLowerCase();
            container.querySelectorAll('[data-searchable-card]').forEach((card) => {
                const match = card.textContent.toLowerCase().includes(term);
                card.classList.toggle('hidden', !match);
            });
        });
    });
}

export function initAutoSubmitFilters() {
    document.querySelectorAll('[data-auto-submit]').forEach((control) => {
        control.addEventListener('change', () => {
            control.form?.submit();
        });
    });
}
