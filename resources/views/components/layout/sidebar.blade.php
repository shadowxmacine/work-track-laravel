@php
    $user = auth()->user();
    $canVerifyLeave = in_array($user->role->value, ['manajer', 'general_manager', 'hrd'], true);
    $canAssignTask = in_array($user->role->value, ['supervisor', 'manajer', 'general_manager'], true);
    $canAssignOvertime = in_array($user->role->value, ['manajer', 'general_manager'], true);
    $canManageHrOps = in_array($user->role->value, ['hrd', 'direksi', 'owner'], true);

    $employeeMenuLabel = match (true) {
        $user->isBoss() => 'Data Akun & Jabatan',
        $user->isHrd() => 'Kelola Staf & Rekrutmen',
        default => 'Data Tim',
    };

    $badges = $sidebarBadges ?? [];

    $sections = collect([
        [
            'title' => 'Utama & Presensi',
            'items' => [
                ['label' => 'Dashboard', 'route' => 'dashboard', 'pattern' => 'dashboard', 'icon' => 'home', 'show' => true, 'badge' => 0],
                ['label' => 'Absen Harian', 'route' => 'attendance.index', 'pattern' => 'attendance.index', 'icon' => 'check-circle', 'show' => $user->isAttendanceRequired(), 'badge' => 0],
                ['label' => 'Rekap Absen Saya', 'route' => 'attendance.history', 'pattern' => 'attendance.history', 'icon' => 'calendar', 'show' => $user->isAttendanceRequired(), 'badge' => 0],
            ],
        ],
        [
            'title' => 'Pekerjaan & Cuti',
            'items' => [
                ['label' => 'Brief & Proyek Klien', 'route' => 'briefs.index', 'pattern' => 'briefs.*', 'icon' => 'briefcase', 'show' => true, 'badge' => $badges['briefs.index'] ?? 0],
                ['label' => 'Tugas Atasan', 'route' => 'tasks.index', 'pattern' => 'tasks.*', 'icon' => 'clipboard', 'show' => $user->role->level() <= 4, 'badge' => $badges['tasks.index'] ?? 0],
                ['label' => 'Rekap Aktivitas', 'route' => 'activity.index', 'pattern' => 'activity.index', 'icon' => 'document', 'show' => $user->role->level() <= 4, 'badge' => 0],
                ['label' => $user->isDirector() ? 'Izin / Info Cuti' : 'Ajukan Cuti', 'route' => 'leaves.index', 'pattern' => 'leaves.*', 'icon' => 'calendar', 'show' => $user->role->canSubmitLeave(), 'badge' => 0],
            ],
        ],
        [
            'title' => 'Manajemen & HR',
            'items' => [
                ['label' => 'Beri Tugas', 'route' => 'admin.tasks.index', 'pattern' => 'admin.tasks.*', 'icon' => 'clipboard', 'show' => $canAssignTask, 'badge' => 0],
                ['label' => 'Beri Lembur', 'route' => 'admin.overtimes.index', 'pattern' => 'admin.overtimes.*', 'icon' => 'clock', 'show' => $canAssignOvertime, 'badge' => 0],
                ['label' => 'Verifikasi Cuti', 'route' => 'admin.leaves.index', 'pattern' => 'admin.leaves.*', 'icon' => 'check-circle', 'show' => $canVerifyLeave, 'badge' => $badges['admin.leaves.index'] ?? 0],
                ['label' => 'Persetujuan Cuti', 'route' => 'boss.leaves.index', 'pattern' => 'boss.leaves.*', 'icon' => 'check-circle', 'show' => $user->isBoss(), 'badge' => $badges['boss.leaves.index'] ?? 0],
                ['label' => 'Pantau Tugas', 'route' => 'boss.tasks.index', 'pattern' => 'boss.tasks.*', 'icon' => 'clipboard', 'show' => $user->isBoss(), 'badge' => 0],
                ['label' => 'Bidang & Jabatan', 'route' => 'boss.positions.index', 'pattern' => ['boss.positions.*', 'boss.divisions.*'], 'icon' => 'kanban', 'show' => $user->isBoss(), 'badge' => 0],
                ['label' => 'Rekap Tim', 'route' => 'admin.recaps.index', 'pattern' => 'admin.recaps.*', 'icon' => 'document', 'show' => $user->isAdmin(), 'badge' => 0],
                ['label' => $employeeMenuLabel, 'route' => 'admin.employees.index', 'pattern' => 'admin.employees.*', 'icon' => 'users', 'show' => $user->isAdmin(), 'badge' => 0],
                ['label' => 'Libur Nasional', 'route' => 'holidays.index', 'pattern' => 'holidays.*', 'icon' => 'calendar', 'show' => $canManageHrOps, 'badge' => 0],
                ['label' => 'Audit Log', 'route' => 'audit-logs.index', 'pattern' => 'audit-logs.*', 'icon' => 'shield', 'show' => $canManageHrOps, 'badge' => 0],
            ],
        ],
    ])->map(function (array $section) {
        $section['items'] = collect($section['items'])->where('show', true)->values();

        return $section;
    })->filter(fn (array $section) => $section['items']->isNotEmpty());
@endphp

<aside class="app-sidebar" data-sidebar>
    <div class="h-14 px-4 flex items-center justify-between gap-2 border-b border-slate-200/80 dark:border-slate-800 shrink-0">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
            <x-ui.brand-mark />
            <div class="min-w-0 sidebar-collapse-hide">
                <p class="text-sm font-bold text-slate-900 dark:text-white tracking-tight truncate">{{ config('app.name') }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Workspace HRIS</p>
            </div>
        </a>
        <button
            type="button"
            data-sidebar-collapse
            class="hidden lg:inline-flex p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200"
            data-tooltip="Lipat / bentangkan sidebar"
            aria-label="Toggle Lebar Sidebar"
        >
            <x-ui.icon name="panel-left" class="w-4 h-4" />
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto px-2.5 py-2 space-y-1">
        @foreach ($sections as $section)
            <div>
                <p class="nav-section-label sidebar-collapse-hide">{{ $section['title'] }}</p>
                <div class="space-y-0.5">
                    @foreach ($section['items'] as $item)
                        <a
                            href="{{ route($item['route']) }}"
                            @class(['nav-link', 'nav-link-active' => request()->routeIs($item['pattern'])])
                            title="{{ $item['label'] }}"
                        >
                            <span class="flex items-center gap-2.5 min-w-0">
                                <x-ui.icon :name="$item['icon']" class="w-4 h-4 shrink-0" />
                                <span class="truncate sidebar-collapse-hide">{{ $item['label'] }}</span>
                            </span>
                            @if ($item['badge'] > 0)
                                <span class="nav-badge sidebar-collapse-hide">{{ $item['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    <div class="p-2.5 border-t border-slate-200/80 dark:border-slate-800 space-y-1.5 shrink-0">
        <a
            href="{{ route('profile.edit') }}"
            class="sidebar-profile-card flex items-center gap-2.5 rounded-xl bg-slate-50 dark:bg-slate-900/70 px-2.5 py-2 border border-slate-200/70 dark:border-slate-800 hover:border-indigo-300 dark:hover:border-indigo-500/40"
            title="Profil & Pengaturan Akun"
        >
            <x-ui.avatar :user="$user" />
            <div class="min-w-0 sidebar-collapse-hide">
                <p class="text-xs font-semibold text-slate-900 dark:text-white truncate">{{ $user->name }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">L{{ $user->role->level() }} &bull; {{ $user->display_job }}</p>
            </div>
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="nav-link w-full text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10" title="Keluar">
                <span class="flex items-center gap-2.5">
                    <x-ui.icon name="logout" class="w-4 h-4 shrink-0" />
                    <span class="sidebar-collapse-hide">Keluar</span>
                </span>
            </button>
        </form>
    </div>
</aside>
