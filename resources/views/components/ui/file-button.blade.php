@props([
    'url',
    'path' => null,
    'label' => 'Lihat Lampiran',
    'title' => null,
])

@php
    $ext = strtolower(pathinfo((string) ($path ?: parse_url((string) $url, PHP_URL_PATH)), PATHINFO_EXTENSION));
    $modalTitle = $title ?: $label;
@endphp

@if ($url)
    <button
        type="button"
        class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-50 dark:bg-indigo-500/15 px-2.5 py-1 text-xs font-medium text-indigo-700 dark:text-indigo-300 ring-1 ring-indigo-200/70 dark:ring-indigo-500/30 hover:bg-indigo-100 dark:hover:bg-indigo-500/25 cursor-pointer"
        data-file-preview
        data-file-url="{{ $url }}"
        data-file-ext="{{ $ext }}"
        data-file-title="{{ $modalTitle }}"
        data-tooltip="Pratinjau langsung di pop-up tanpa meninggalkan halaman"
    >
        <x-ui.icon name="eye" class="w-3.5 h-3.5 shrink-0" />
        <span>{{ $label }}</span>
    </button>
@endif
