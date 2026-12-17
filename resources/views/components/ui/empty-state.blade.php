@props([
    'title' => 'Belum ada data',
    'description' => 'Data akan tampil di sini setelah ditambahkan.',
    'guideTitle' => null,
    'guide' => null,
])

@php
    $resolvedGuideTitle = $guideTitle ?: 'Panduan: ' . $title;
    $resolvedGuide = $guide ?: $description;
@endphp

<div class="empty-state-box">
    <button
        type="button"
        class="empty-state-trigger"
        data-empty-guide
        data-guide-title="{{ $resolvedGuideTitle }}"
        data-guide-body="{{ $resolvedGuide }}"
        data-tooltip="Klik untuk melihat panduan alur halaman ini"
        aria-label="{{ $resolvedGuideTitle }}"
    >
        <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 7.5l8.25-4.5 8.25 4.5-8.25 4.5-8.25-4.5z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12l8.25 4.5 8.25-4.5" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 16.5L12 21l8.25-4.5" />
        </svg>
    </button>

    <h3 class="mt-3.5 text-sm font-semibold text-slate-900 dark:text-white">{{ $title }}</h3>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto">{{ $description }}</p>

    <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
        @if ($slot->isNotEmpty())
            {{ $slot }}
        @endif
        <button
            type="button"
            class="btn btn-ghost btn-sm text-indigo-600 dark:text-indigo-400"
            data-empty-guide
            data-guide-title="{{ $resolvedGuideTitle }}"
            data-guide-body="{{ $resolvedGuide }}"
        >
            Pelajari Alur
        </button>
    </div>
</div>
