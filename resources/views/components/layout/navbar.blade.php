@props(['title' => 'Dashboard'])

<header class="app-topbar">
    <div class="flex items-center gap-3 min-w-0">
        <button type="button" data-sidebar-toggle class="btn btn-ghost !p-2 lg:hidden" aria-label="Buka Menu">
            <x-ui.icon name="menu" class="w-6 h-6" />
        </button>
        <div class="flex items-center gap-2 min-w-0">
            <span class="hidden sm:inline-block h-2 w-2 rounded-full bg-indigo-500"></span>
            <span class="text-sm font-semibold text-slate-800 truncate">{{ $title }}</span>
        </div>
    </div>

    <div class="flex items-center gap-2.5 shrink-0">
        @if (($navAlphaCount ?? 0) > 0)
            <a
                href="{{ route('dashboard') }}#alpha-alerts"
                class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700 ring-1 ring-rose-200 hover:bg-rose-100"
                data-tooltip="{{ $navAlphaAlerts->pluck('name')->join(', ') }} belum absen melewati pukul 10:00 WIB (Alpha)"
            >
                <x-ui.icon name="bell" class="w-3.5 h-3.5" />
                <span>{{ $navAlphaCount }} Staf Alpha</span>
            </a>
        @endif

        @if (($navLockedCount ?? 0) > 0)
            <a
                href="{{ route('dashboard') }}#locked-staff"
                class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800 ring-1 ring-amber-200 hover:bg-amber-100"
                data-tooltip="{{ $navLockedCount }} staf terkunci absensinya karena cuti melebihi batas hari"
            >
                <x-ui.icon name="lock" class="w-3.5 h-3.5" />
                <span>{{ $navLockedCount }} Kunci Absen</span>
            </a>
        @endif

        <span class="hidden md:inline-flex items-center gap-1.5 rounded-full bg-indigo-50/80 px-3 py-1 text-xs font-medium text-indigo-700 ring-1 ring-indigo-100">
            <x-ui.icon name="calendar" class="w-3.5 h-3.5" />
            {{ now()->locale('id')->translatedFormat('l, d F Y') }}
        </span>
        <x-ui.badge
            :tone="auth()->user()->role->badgeTone()"
            :data-tooltip="'Level ' . auth()->user()->role->level() . ' — ' . auth()->user()->role->label() . ' (' . auth()->user()->division_name . ')'"
        >
            {{ auth()->user()->display_job }}
        </x-ui.badge>
    </div>
</header>
