<div id="empty-guide-modal" class="modal-overlay" role="dialog" aria-modal="true">
    <div class="modal-panel">
        <div class="flex items-center justify-between border-b border-indigo-100 px-6 py-4 bg-[#faf9ff]">
            <div class="flex items-center gap-2.5">
                <x-ui.brand-mark />
                <h3 class="text-base font-semibold text-slate-900" data-empty-guide-title>Panduan Halaman</h3>
            </div>
            <button type="button" data-modal-close class="p-1.5 rounded-lg text-slate-400 hover:bg-indigo-50 hover:text-slate-700" aria-label="Tutup">
                <x-ui.icon name="x" class="w-5 h-5" />
            </button>
        </div>

        <div class="p-6 space-y-4">
            <p class="text-sm leading-relaxed text-slate-600" data-empty-guide-body>-</p>
            <div class="rounded-xl bg-indigo-50/70 border border-indigo-100 px-4 py-3 text-xs text-indigo-800">
                Tips: Anda selalu bisa memakai filter otomatis di atas tabel atau membuka lampiran langsung di pop-up tanpa berpindah tab.
            </div>
            <div class="flex justify-end">
                <button type="button" data-modal-close class="btn btn-primary btn-sm">Mengerti</button>
            </div>
        </div>
    </div>
</div>
