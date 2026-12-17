<div id="empty-guide-modal" class="modal-overlay" role="dialog" aria-modal="true">
    <div class="modal-panel">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 px-6 py-4 bg-slate-50/70 dark:bg-slate-900/50">
            <div class="flex items-center gap-2.5">
                <x-ui.brand-mark />
                <h3 class="text-base font-semibold text-slate-900 dark:text-white" data-empty-guide-title>Panduan Halaman</h3>
            </div>
            <button type="button" data-modal-close class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200" aria-label="Tutup">
                <x-ui.icon name="x" class="w-5 h-5" />
            </button>
        </div>

        <div class="p-6 space-y-4">
            <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300" data-empty-guide-body>-</p>
            <div class="rounded-xl bg-indigo-50/70 dark:bg-indigo-500/15 border border-indigo-200/70 dark:border-indigo-500/30 px-4 py-3 text-xs text-indigo-800 dark:text-indigo-200">
                Tips: Anda selalu bisa memakai filter otomatis di atas tabel atau membuka lampiran langsung di pop-up tanpa berpindah tab.
            </div>
            <div class="flex justify-end">
                <button type="button" data-modal-close class="btn btn-primary btn-sm">Mengerti</button>
            </div>
        </div>
    </div>
</div>
