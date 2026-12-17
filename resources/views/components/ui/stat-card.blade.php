@props(['label', 'value', 'icon' => 'clock', 'tone' => 'indigo', 'hint' => null, 'tooltip' => null])

@php
    $tones = [
        'indigo' => 'bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-300 ring-1 ring-indigo-200/60 dark:ring-indigo-500/30',
        'violet' => 'bg-violet-50 dark:bg-violet-500/15 text-violet-600 dark:text-violet-300 ring-1 ring-violet-200/60 dark:ring-violet-500/30',
        'emerald' => 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 ring-1 ring-emerald-200/60 dark:ring-emerald-500/30',
        'amber' => 'bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-300 ring-1 ring-amber-200/60 dark:ring-amber-500/30',
        'sky' => 'bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-300 ring-1 ring-sky-200/60 dark:ring-sky-500/30',
        'rose' => 'bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-300 ring-1 ring-rose-200/60 dark:ring-rose-500/30',
    ];
    $iconTone = $tones[$tone] ?? $tones['indigo'];
@endphp

<div class="stat-card-tile" @if ($tooltip) data-tooltip="{{ $tooltip }}" @endif>
    <div class="h-10 w-10 rounded-xl flex items-center justify-center shrink-0 {{ $iconTone }}">
        <x-ui.icon :name="$icon" class="w-5 h-5" />
    </div>
    <div class="min-w-0">
        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 truncate">{{ $label }}</p>
        <p class="mt-0.5 text-xl font-bold text-slate-900 dark:text-white truncate tabular-nums">{{ $value }}</p>
        @if ($hint)
            <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5 truncate">{{ $hint }}</p>
        @endif
    </div>
</div>
