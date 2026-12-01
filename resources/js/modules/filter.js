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
