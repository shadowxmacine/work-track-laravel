@props(['title' => 'Dashboard'])

<header class="app-topbar">
    <div class="flex items-center gap-3">
        <button type="button" data-sidebar-toggle class="btn btn-ghost !p-2 lg:hidden" aria-label="Buka Menu">
            <x-ui.icon name="menu" class="w-6 h-6" />
        </button>
        <span class="text-sm font-semibold text-slate-700">{{ $title }}</span>
    </div>

    <div class="flex items-center gap-3">
        <span class="hidden sm:inline-block text-xs text-slate-500">
            {{ now()->locale('id')->translatedFormat('l, d F Y') }}
        </span>
        <x-ui.badge :tone="auth()->user()->role->badgeTone()">
            {{ auth()->user()->display_job }}
        </x-ui.badge>
    </div>
</header>
