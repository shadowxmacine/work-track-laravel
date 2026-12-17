export function initCommandPalette() {
    const overlay = document.getElementById('command-palette');
    if (!overlay) return;

    const searchInput = overlay.querySelector('[data-cmd-search]');
    const items = Array.from(overlay.querySelectorAll('[data-cmd-item]'));

    const open = () => {
        overlay.classList.add('is-open');
        if (searchInput) {
            searchInput.value = '';
            filter('');
            requestAnimationFrame(() => searchInput.focus());
        }
    };

    const close = () => {
        overlay.classList.remove('is-open');
    };

    const filter = (query) => {
        const term = query.trim().toLowerCase();
        items.forEach((item) => {
            const text = item.textContent.toLowerCase();
            item.classList.toggle('hidden', term !== '' && !text.includes(term));
        });
    };

    document.querySelectorAll('[data-cmd-open]').forEach((btn) => {
        btn.addEventListener('click', open);
    });

    overlay.querySelectorAll('[data-cmd-close]').forEach((btn) => {
        btn.addEventListener('click', close);
    });

    overlay.addEventListener('click', (e) => {
        if (e.target === overlay) close();
    });

    searchInput?.addEventListener('input', (e) => filter(e.target.value));

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            overlay.classList.contains('is-open') ? close() : open();
            return;
        }

        if (e.key === 'Escape' && overlay.classList.contains('is-open')) {
            close();
        }
    });
}
