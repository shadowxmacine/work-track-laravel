<div id="file-preview-modal" class="modal-overlay" role="dialog" aria-modal="true">
    <div class="modal-panel modal-panel-wide">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 px-6 py-4">
            <h3 class="text-base font-semibold text-slate-900 dark:text-white" data-file-preview-title>Pratinjau Lampiran</h3>
            <button type="button" data-modal-close class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200" aria-label="Tutup">
                <x-ui.icon name="x" class="w-5 h-5" />
            </button>
        </div>

        <div class="p-5 space-y-4">
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60 p-3 flex items-center justify-center min-h-60">
                <img
                    src=""
                    alt="Pratinjau lampiran"
                    class="hidden max-h-[65vh] w-auto rounded-lg object-contain"
                    data-file-preview-image
                >
                <iframe
                    src=""
                    title="Pratinjau PDF"
                    class="hidden w-full h-[65vh] rounded-lg border border-slate-200 bg-white"
                    data-file-preview-frame
                ></iframe>
                <div class="hidden text-center py-8 px-4 space-y-2" data-file-preview-fallback>
                    <p class="text-sm font-medium text-slate-700">Pratinjau langsung tidak tersedia untuk format file ini.</p>
                    <p class="text-xs text-slate-500">Gunakan tombol Unduh File di bawah untuk membuka berkas.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                <a href="#" class="btn btn-primary btn-sm" data-file-download>
                    <x-ui.icon name="download" class="w-4 h-4" />
                    Unduh File
                </a>
                <div class="flex items-center gap-2">
                    <a href="#" target="_blank" rel="noopener" class="btn btn-secondary btn-sm" data-file-external>
                        Buka di Tab Baru
                    </a>
                    <button type="button" data-modal-close class="btn btn-ghost btn-sm">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>
