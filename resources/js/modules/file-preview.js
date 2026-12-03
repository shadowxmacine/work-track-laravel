const IMAGE_EXTENSIONS = new Set(['jpg', 'jpeg', 'png', 'webp', 'gif']);

export function initFilePreview() {
    const modal = document.getElementById('file-preview-modal');
    if (!modal) return;

    const titleEl = modal.querySelector('[data-file-preview-title]');
    const imageEl = modal.querySelector('[data-file-preview-image]');
    const frameEl = modal.querySelector('[data-file-preview-frame]');
    const fallbackEl = modal.querySelector('[data-file-preview-fallback]');
    const downloadEl = modal.querySelector('[data-file-download]');
    const externalEl = modal.querySelector('[data-file-external]');

    const resetPreview = () => {
        if (imageEl) {
            imageEl.src = '';
            imageEl.classList.add('hidden');
        }
        if (frameEl) {
            frameEl.src = '';
            frameEl.classList.add('hidden');
        }
        fallbackEl?.classList.add('hidden');
    };

    const withDownloadFlag = (url) => {
        try {
            const parsed = new URL(url, window.location.origin);
            parsed.searchParams.set('download', '1');
            return parsed.toString();
        } catch {
            return `${url}${url.includes('?') ? '&' : '?'}download=1`;
        }
    };

    document.querySelectorAll('[data-file-preview]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const url = trigger.dataset.fileUrl;
            if (!url) return;

            const ext = (trigger.dataset.fileExt || '').toLowerCase();
            const title = trigger.dataset.fileTitle || 'Pratinjau Lampiran';

            resetPreview();
            if (titleEl) titleEl.textContent = title;
            if (downloadEl) downloadEl.href = withDownloadFlag(url);
            if (externalEl) externalEl.href = url;

            if (IMAGE_EXTENSIONS.has(ext) && imageEl) {
                imageEl.src = url;
                imageEl.classList.remove('hidden');
            } else if (ext === 'pdf' && frameEl) {
                frameEl.src = url;
                frameEl.classList.remove('hidden');
            } else {
                fallbackEl?.classList.remove('hidden');
            }

            modal.classList.add('is-open');
        });
    });

    modal.querySelectorAll('[data-modal-close]').forEach((btn) => {
        btn.addEventListener('click', resetPreview);
    });
    modal.addEventListener('click', (e) => {
        if (e.target === modal) resetPreview();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') resetPreview();
    });
}
