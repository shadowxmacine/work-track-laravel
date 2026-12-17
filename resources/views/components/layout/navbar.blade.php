@props(['title' => 'Dashboard'])

<header class="app-topbar">
    <div class="flex items-center gap-2.5 min-w-0">
        <button type="button" data-sidebar-toggle class="btn btn-ghost btn-sm !p-1.5 lg:hidden" aria-label="Buka Menu">
            <x-ui.icon name="menu" class="w-5 h-5" />
        </button>
        <div class="flex items-center gap-2 min-w-0">
            <span class="hidden sm:inline-block h-2 w-2 rounded-full bg-indigo-600 dark:bg-indigo-400 shrink-0"></span>
            <span class="text-sm font-semibold text-slate-900 dark:text-white truncate">{{ $title }}</span>
        </div>

        <button
            type="button"
            data-cmd-open
            class="hidden md:inline-flex items-center gap-2 ml-3 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50/80 dark:bg-slate-900 px-2.5 py-1 text-xs text-slate-500 dark:text-slate-400 hover:border-slate-300 dark:hover:border-slate-600"
            data-tooltip="Buka navigasi cepat (Ctrl+K)"
        >
            <x-ui.icon name="search" class="w-3.5 h-3.5" />
            <span>Cari menu...</span>
            <kbd class="rounded border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-1 text-[10px] font-medium">Ctrl+K</kbd>
        </button>
    </div>

    <div class="flex items-center gap-2 shrink-0">
        @if (($navAlphaCount ?? 0) > 0)
            <a
                href="{{ route('dashboard') }}#alpha-alerts"
                class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 dark:bg-rose-500/15 px-2.5 py-1 text-xs font-medium text-rose-700 dark:text-rose-300 ring-1 ring-rose-200 dark:ring-rose-500/30 hover:bg-rose-100"
                data-tooltip="{{ $navAlphaAlerts->pluck('name')->join(', ') }} belum absen melewati pukul 10:00 WIB (Alpha)"
            >
                <x-ui.icon name="warning" class="w-3.5 h-3.5" />
                <span>{{ $navAlphaCount }} Alpha</span>
            </a>
        @endif

        @if (($navLockedCount ?? 0) > 0)
            <a
                href="{{ route('dashboard') }}#locked-staff"
                class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 dark:bg-amber-500/15 px-2.5 py-1 text-xs font-medium text-amber-800 dark:text-amber-300 ring-1 ring-amber-200 dark:ring-amber-500/30 hover:bg-amber-100"
                data-tooltip="{{ $navLockedCount }} staf terkunci absensinya karena cuti melebihi batas hari"
            >
                <x-ui.icon name="lock" class="w-3.5 h-3.5" />
                <span>{{ $navLockedCount }} Kunci</span>
            </a>
        @endif

        <span class="hidden xl:inline-flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400 px-2">
            <x-ui.icon name="calendar" class="w-3.5 h-3.5" />
            {{ now()->locale('id')->translatedFormat('d M Y') }}
        </span>

        <div class="dropdown">
            <button
                type="button"
                data-dropdown-toggle="notif-dropdown"
                class="relative p-2 rounded-lg text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white"
                aria-label="Notifikasi"
                data-tooltip="Notifikasi terbaru"
            >
                <x-ui.icon name="bell" class="w-4 h-4" />
                @if (($navUnreadCount ?? 0) > 0)
                    <span class="absolute top-1 right-1 h-2 w-2 rounded-full bg-rose-500 ring-2 ring-white dark:ring-[#0f172a]"></span>
                @endif
            </button>

            <div id="notif-dropdown" class="dropdown-menu">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 px-3.5 py-2.5">
                    <span class="text-xs font-semibold text-slate-900 dark:text-white">
                        Notifikasi ({{ $navUnreadCount ?? 0 }} baru)
                    </span>
                    <a href="{{ route('notifications.index') }}" class="text-[11px] font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                        Lihat Semua
                    </a>
                </div>
                <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($navRecentNotifications ?? collect() as $notif)
                        <form method="POST" action="{{ route('notifications.read', $notif) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/60 flex items-start gap-2.5">
                                <span @class([
                                    'mt-1.5 h-2 w-2 rounded-full shrink-0',
                                    'bg-indigo-600' => $notif->isUnread(),
                                    'bg-slate-300 dark:bg-slate-700' => ! $notif->isUnread(),
                                ])></span>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-slate-900 dark:text-white truncate">{{ $notif->title }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2">{{ $notif->message }}</p>
                                    <p class="text-[10px] text-slate-400 mt-0.5">{{ $notif->created_at->diffForHumans() }}</p>
                                </div>
                            </button>
                        </form>
                    @empty
                        <p class="px-4 py-6 text-center text-xs text-slate-400">Belum ada notifikasi baru.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <button
            type="button"
            data-theme-toggle
            class="p-2 rounded-lg text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white"
            data-tooltip="Ganti Tema Terang / Gelap"
            aria-label="Ganti Tema"
        >
            <x-ui.icon name="sun" class="w-4 h-4 hidden" data-theme-sun />
            <x-ui.icon name="moon" class="w-4 h-4" data-theme-moon />
        </button>

        <a
            href="{{ route('profile.edit') }}"
            class="hidden sm:inline-flex items-center gap-1.5 rounded-full border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 px-2.5 py-1 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-indigo-300"
            data-tooltip="Profil: Level {{ auth()->user()->role->level() }} — {{ auth()->user()->role->label() }}"
        >
            <span>{{ auth()->user()->display_job }}</span>
        </a>
    </div>
</header>
