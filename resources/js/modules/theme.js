const STORAGE_KEY = 'absensi-theme';

export function initTheme() {
    const html = document.documentElement;
    const saved = localStorage.getItem(STORAGE_KEY);
    const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    const initialDark = saved ? saved === 'dark' : prefersDark;

    const apply = (isDark) => {
        html.classList.toggle('dark', isDark);
        document.querySelectorAll('[data-theme-label]').forEach((el) => {
            el.textContent = isDark ? 'Mode Terang' : 'Mode Gelap';
        });
        document.querySelectorAll('[data-theme-sun]').forEach((el) => {
            el.classList.toggle('hidden', !isDark);
        });
        document.querySelectorAll('[data-theme-moon]').forEach((el) => {
            el.classList.toggle('hidden', isDark);
        });
    };

    apply(initialDark);

    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const nextDark = !html.classList.contains('dark');
            localStorage.setItem(STORAGE_KEY, nextDark ? 'dark' : 'light');
            apply(nextDark);
        });
    });
}
