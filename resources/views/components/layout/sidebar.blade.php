@php
    $user = auth()->user();

    $menus = collect([
        ['label' => 'Dashboard', 'route' => 'dashboard', 'pattern' => 'dashboard', 'icon' => 'home', 'show' => true],

        // Karyawan
        ['label' => 'Absen Harian', 'route' => 'attendance.index', 'pattern' => 'attendance.index', 'icon' => 'check-circle', 'show' => $user->isEmployee()],
        ['label' => 'Rekap Absen', 'route' => 'attendance.history', 'pattern' => 'attendance.history', 'icon' => 'calendar', 'show' => $user->isEmployee()],
        ['label' => 'Tugas Manajer', 'route' => 'tasks.index', 'pattern' => 'tasks.*', 'icon' => 'clipboard', 'show' => $user->isEmployee()],
        ['label' => 'Input Aktivitas', 'route' => 'activity.create', 'pattern' => 'activity.create', 'icon' => 'plus', 'show' => $user->isEmployee()],
        ['label' => 'Rekap Aktivitas', 'route' => 'activity.index', 'pattern' => 'activity.index', 'icon' => 'document', 'show' => $user->isEmployee()],
        ['label' => 'Ajukan Cuti', 'route' => 'leaves.index', 'pattern' => 'leaves.*', 'icon' => 'calendar', 'show' => $user->isEmployee()],

        // Admin / Project Manajer
        ['label' => 'Beri Tugas', 'route' => 'admin.tasks.index', 'pattern' => 'admin.tasks.*', 'icon' => 'clipboard', 'show' => $user->isManager()],
        ['label' => 'Beri Lembur', 'route' => 'admin.overtimes.index', 'pattern' => 'admin.overtimes.*', 'icon' => 'clock', 'show' => $user->isManager()],
        ['label' => 'Verifikasi Cuti', 'route' => 'admin.leaves.index', 'pattern' => 'admin.leaves.*', 'icon' => 'check-circle', 'show' => $user->isManager()],

        // Boss (Super Admin)
        ['label' => 'Persetujuan Cuti', 'route' => 'boss.leaves.index', 'pattern' => 'boss.leaves.*', 'icon' => 'check-circle', 'show' => $user->isBoss()],
        ['label' => 'Pantau Tugas', 'route' => 'boss.tasks.index', 'pattern' => 'boss.tasks.*', 'icon' => 'clipboard', 'show' => $user->isBoss()],

        // Shared Management (Admin & Boss)
        ['label' => 'Rekap Karyawan', 'route' => 'admin.recaps.index', 'pattern' => 'admin.recaps.*', 'icon' => 'document', 'show' => $user->isAdmin()],
        ['label' => $user->isBoss() ? 'Akun & Jabatan' : 'Data Karyawan', 'route' => 'admin.employees.index', 'pattern' => 'admin.employees.*', 'icon' => 'users', 'show' => $user->isAdmin()],
    ])->where('show', true);
@endphp

<aside class="app-sidebar" data-sidebar>
    <div class="h-16 px-5 flex items-center gap-3 border-b border-slate-800">
        <div class="h-9 w-9 rounded-xl bg-indigo-600 flex items-center justify-center font-bold text-white shadow-sm">
            A
        </div>
        <div class="min-w-0">
            <p class="text-sm font-bold text-white truncate">{{ config('app.name') }}</p>
            <p class="text-xs text-slate-400">Laravel 13 &bull; Modern HR</p>
        </div>
    </div>

    <div class="px-4 py-4 border-b border-slate-800/80">
        <div class="flex items-center gap-3 rounded-xl bg-slate-800/70 px-3 py-2.5">
            <x-ui.avatar :user="$user" class="!border-slate-700 !bg-indigo-500/20 !text-indigo-300" />
            <div class="min-w-0">
                <p class="text-sm font-semibold text-white truncate">{{ $user->name }}</p>
                <p class="text-xs text-slate-400 truncate">{{ $user->display_job }}</p>
            </div>
        </div>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
        <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Menu Utama</p>
        @foreach ($menus as $item)
            <a href="{{ route($item['route']) }}" @class(['nav-link', 'nav-link-active' => request()->routeIs($item['pattern'])])>
                <x-ui.icon :name="$item['icon']" class="w-5 h-5 shrink-0" />
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="p-3 border-t border-slate-800">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="nav-link w-full text-rose-300 hover:bg-rose-500/10 hover:text-rose-200 cursor-pointer">
                <x-ui.icon name="logout" class="w-5 h-5 shrink-0" />
                <span>Keluar</span>
            </button>
        </form>
    </div>
</aside>
