@props(['size' => 'md'])

@php
    $boxClass = match ($size) {
        'lg' => 'h-12 w-12 rounded-2xl',
        default => 'h-9 w-9 rounded-xl',
    };
    $iconClass = match ($size) {
        'lg' => 'w-7 h-7',
        default => 'w-5 h-5',
    };
@endphp

<div {{ $attributes->merge(['class' => "inline-flex items-center justify-center bg-gradient-to-br from-indigo-500 via-violet-500 to-fuchsia-500 text-white shadow-md shadow-indigo-900/25 ring-1 ring-white/25 shrink-0 {$boxClass}"]) }}>
    <svg class="{{ $iconClass }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7.5 4.25v9.5L12 21l-7.5-4.25v-9.5L12 3z" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 12l7.5-4.75M12 12v9M12 12L4.5 7.25" />
    </svg>
</div>
