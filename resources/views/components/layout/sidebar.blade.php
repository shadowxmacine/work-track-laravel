@php
    $user = auth()->user();
    $canVerifyLeave = in_array($user->role->value, ['manajer', 'general_manager', 'hrd'], true);
    $canAssignTask = in_array($user->role->value, ['supervisor', 'manajer', 'general_manager'], true);
    $canAssignOvertime = in_array($user->role->value, ['manajer', 'general_manager'], true);

    $employeeMenuLabel = match (true) {
        $user->isBoss() => 'Data Akun & Jabatan',
        $user->isHrd() => 'Kelola Staf & Profil (HRD)',
        default => 'Data Tim',
    };

    $sections = collect([
        [
            'title' => 'Utama & Presensi',
            'items' => [
                ['label' => 'Dashboard', 'route' => 'dashboard', 'pattern' => 'dashboard', 'icon' => 'home', 'show' => true],
                ['label' => 'Absen Harian', 'route' => 'attendance.index', 'pattern' => 'attendance.index', 'icon' => 'check-circle', 'show' => $user->isAttendanceRequired()],
                ['label' => 'Rekap Absen Saya', 'route' => 'attendance.history', 'pattern' => 'attendance.history', 'icon' => 'calendar', 'show' => $user->isAttendanceRequired()],
            ],
        ],
        [
            'title' => 'Ruang Kerja & Klien',
            'items' => [
                ['label' => 'Brief & Tugas Klien', 'route' => 'briefs.index', 'pattern' => 'briefs.*', 'icon' => 'briefcase', 'show' => true],
                ['label' => 'Tugas Atasan', 'route' => 'tasks.index', 'pattern' => 'tasks.*', 'icon' => 'clipboard', 'show' => $user->role->level() <= 4],
                ['label' => 'Rekap Aktivitas', 'route' => 'activity.index', 'pattern' => 'activity.index', 'icon' => 'document', 'show' => $user->role->level() <= 4],
                ['label' => $user->isDirector() ? 'Izin / Info Cuti' : 'Ajukan Cuti', 'route' => 'leaves.index', 'pattern' => 'leaves.*', 'icon' => 'calendar', 'show' => $user->role->canSubmitLeave()],
            ],
        ],
        [
            'title' => 'Manajemen & Eksekutif',
            'items' => [
                ['label' => 'Beri Tugas', 'route' => 'admin.tasks.index', 'pattern' => 'admin.tasks.*', 'icon' => 'clipboard', 'show' => $canAssignTask],
                ['label' => 'Beri Lembur', 'route' => 'admin.overtimes.index', 'pattern' => 'admin.overtimes.*', 'icon' => 'clock', 'show' => $canAssignOvertime],
                ['label' => 'Verifikasi Cuti', 'route' => 'admin.leaves.index', 'pattern' => 'admin.leaves.*', 'icon' => 'check-circle', 'show' => $canVerifyLeave],
                ['label' => 'Persetujuan Cuti', 'route' => 'boss.leaves.index', 'pattern' => 'boss.leaves.*', 'icon' => 'check-circle', 'show' => $user->isBoss()],
                ['label' => 'Pantau Tugas', 'route' => 'boss.tasks.index', 'pattern' => 'boss.tasks.*', 'icon' => 'clipboard', 'show' => $user->isBoss()],
                ['label' => 'Bidang & Jabatan', 'route' => 'boss.positions.index', 'pattern' => ['boss.positions.*', 'boss.divisions.*'], 'icon' => 'plus', 'show' => $user->isBoss()],
                ['label' => 'Rekap Tim', 'route' => 'admin.recaps.index', 'pattern' => 'admin.recaps.*', 'icon' => 'document', 'show' => $user->isAdmin()],
                ['label' => $employeeMenuLabel, 'route' => 'admin.employees.index', 'pattern' => 'admin.employees.*', 'icon' => 'users', 'show' => $user->isAdmin()],
            ],
        ],
    ])->map(function (array $section) {
        $section['items'] = collect($section['items'])->where('show', true)->values();

        return $section;
    })->filter(fn (array $section) => $section['items']->isNotEmpty());
@endphp

<aside class="app-sidebar" data-sidebar>
    <div class="h-16 px-5 flex items-center gap-3 border-b border-white/10 shrink-0">
        <x-ui.brand-mark />
        <div class="min-w-0">
            <p class="text-sm font-bold text-white tracking-tight truncate">{{ config('app.name') }}</p>
            <p class="text-[11px] text-indigo-300/80">Level {{ $user->role->level() }} &bull; Modern HR</p>
        </div>
    </div>

    <div class="px-4 py-4 border-b border-white/10 shrink-0">
        <div class="flex items-center gap-3 rounded-2xl bg-white/6 px-3 py-2.5 ring-1 ring-white/10">
            <x-ui.avatar :user="$user" class="!border-indigo-400/30 !bg-indigo-500/25 !text-indigo-200" />
            <div class="min-w-0">
                <p class="text-sm font-semibold text-white truncate">{{ $user->name }}</p>
                <p class="text-xs text-slate-300/90 truncate">{{ $user->display_job }}</p>
                <p class="text-[11px] text-indigo-300 truncate">{{ $user->role->label() }} &bull; {{ $user->division_name }}</p>
            </div>
        </div>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-3 space-y-2">
        @foreach ($sections as $section)
            <div>
                <p class="nav-section-label">{{ $section['title'] }}</p>
                <div class="space-y-1">
                    @foreach ($section['items'] as $item)
                        <a href="{{ route($item['route']) }}" @class(['nav-link', 'nav-link-active' => request()->routeIs($item['pattern'])])>
                            <x-ui.icon :name="$item['icon']" class="w-5 h-5 shrink-0" />
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    <div class="p-3 border-t border-white/10 shrink-0">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="nav-link w-full text-rose-300 hover:bg-rose-500/15 hover:text-rose-200 cursor-pointer">
                <x-ui.icon name="logout" class="w-5 h-5 shrink-0" />
                <span>Keluar</span>
            </button>
        </form>
    </div>
</aside>
