@props(['id', 'title' => 'Form'])

<div id="{{ $id }}" class="modal-overlay" role="dialog" aria-modal="true">
    <div class="modal-panel">
        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
            <h3 class="text-base font-semibold text-slate-900" data-modal-title>{{ $title }}</h3>
            <button type="button" data-modal-close class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup">
                <x-ui.icon name="x" class="w-5 h-5" />
            </button>
        </div>
        <div class="p-6">
            {{ $slot }}
        </div>
    </div>
</div>
