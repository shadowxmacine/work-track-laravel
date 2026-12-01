@props(['label', 'value', 'icon' => 'clock', 'tone' => 'indigo', 'hint' => null])

@php
    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-600',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'amber' => 'bg-amber-50 text-amber-600',
        'sky' => 'bg-sky-50 text-sky-600',
        'rose' => 'bg-rose-50 text-rose-600',
    ];
    $iconTone = $tones[$tone] ?? $tones['indigo'];
@endphp

<div class="card p-5 flex items-center gap-4">
    <div class="h-12 w-12 rounded-xl flex items-center justify-center shrink-0 {{ $iconTone }}">
        <x-ui.icon :name="$icon" class="w-6 h-6" />
    </div>
    <div class="min-w-0">
        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">{{ $label }}</p>
        <p class="mt-0.5 text-2xl font-bold text-slate-900 truncate">{{ $value }}</p>
        @if ($hint)
            <p class="text-xs text-slate-400 mt-0.5">{{ $hint }}</p>
        @endif
    </div>
</div>
