@props(['label', 'value', 'icon' => 'clock', 'tone' => 'indigo', 'hint' => null, 'tooltip' => null])

@php
    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100',
        'violet' => 'bg-violet-50 text-violet-600 ring-1 ring-violet-100',
        'emerald' => 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100',
        'amber' => 'bg-amber-50 text-amber-600 ring-1 ring-amber-100',
        'sky' => 'bg-sky-50 text-sky-600 ring-1 ring-sky-100',
        'rose' => 'bg-rose-50 text-rose-600 ring-1 ring-rose-100',
    ];
    $iconTone = $tones[$tone] ?? $tones['indigo'];
@endphp

<div class="stat-card-tile" @if ($tooltip) data-tooltip="{{ $tooltip }}" @endif>
    <div class="h-12 w-12 rounded-2xl flex items-center justify-center shrink-0 {{ $iconTone }}">
        <x-ui.icon :name="$icon" class="w-6 h-6" />
    </div>
    <div class="min-w-0">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $label }}</p>
        <p class="mt-0.5 text-2xl font-bold text-slate-900 truncate tabular-nums">{{ $value }}</p>
        @if ($hint)
            <p class="text-xs text-slate-400 mt-0.5 truncate">{{ $hint }}</p>
        @endif
    </div>
</div>
