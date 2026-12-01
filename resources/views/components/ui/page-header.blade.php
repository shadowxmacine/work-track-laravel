@props(['title', 'subtitle' => null, 'actions' => null])

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>
        @endif
    </div>
    @if ($actions)
        <div class="flex flex-wrap items-center gap-2.5">{{ $actions }}</div>
    @endif
</div>
