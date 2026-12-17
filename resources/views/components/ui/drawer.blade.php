@props(['id', 'title' => 'Detail'])

<div id="{{ $id }}" class="drawer-overlay" role="dialog" aria-modal="true">
    <div class="drawer-panel">
        <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 px-5 py-4 shrink-0">
            <h3 class="text-base font-semibold text-slate-900 dark:text-white truncate">{{ $title }}</h3>
            <button type="button" data-drawer-close class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200" aria-label="Tutup Panel">
                <x-ui.icon name="x" class="w-5 h-5" />
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-5 space-y-5">
            {{ $slot }}
        </div>
    </div>
</div>
