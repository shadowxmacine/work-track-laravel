<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? "$title - " : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-shell">
    <div class="sidebar-backdrop" data-sidebar-backdrop></div>

    <x-layout.sidebar />

    <div class="app-main">
        <x-layout.navbar :title="$title ?? 'Dashboard'" />

        <main class="flex-1 p-4 sm:p-6 lg:p-8 space-y-6 max-w-[1440px] w-full mx-auto page-enter">
            <x-ui.alert />
            {{ $slot }}
        </main>
    </div>

    @php
        $user = auth()->user();
        $quickRoutes = collect([
            ['label' => 'Dashboard', 'desc' => 'Ringkasan aktivitas & metrik', 'route' => 'dashboard', 'show' => true],
            ['label' => 'Absen Harian', 'desc' => 'Absen masuk / keluar WFO & WFH', 'route' => 'attendance.index', 'show' => $user->isAttendanceRequired()],
            ['label' => 'Rekap Absen Saya', 'desc' => 'Riwayat & ekspor absensi pribadi', 'route' => 'attendance.history', 'show' => $user->isAttendanceRequired()],
            ['label' => 'Ajukan Cuti / Kalender Tim', 'desc' => 'Cuti tahunan, sakit, khusus & kuota', 'route' => 'leaves.index', 'show' => $user->role->canSubmitLeave()],
            ['label' => 'Brief & Proyek Klien', 'desc' => 'Alur berantai Pemasaran s.d. Karyawan', 'route' => 'briefs.index', 'show' => true],
            ['label' => 'Tugas Atasan', 'desc' => 'Tugas aktif & catat progres', 'route' => 'tasks.index', 'show' => $user->role->level() <= 4],
            ['label' => 'Rekap Aktivitas', 'desc' => 'Progres & bukti penyelesaian', 'route' => 'activity.index', 'show' => $user->role->level() <= 4],
            ['label' => 'Beri Tugas Tim', 'desc' => 'Kelola & pantau tugas tim', 'route' => 'admin.tasks.index', 'show' => in_array($user->role->value, ['supervisor', 'manajer', 'general_manager'], true)],
            ['label' => 'Beri Lembur', 'desc' => 'Penugasan jam lembur karyawan', 'route' => 'admin.overtimes.index', 'show' => in_array($user->role->value, ['manajer', 'general_manager'], true)],
            ['label' => 'Verifikasi Cuti', 'desc' => 'Validasi cuti tim & buka kunci absen', 'route' => 'admin.leaves.index', 'show' => in_array($user->role->value, ['manajer', 'general_manager', 'hrd'], true)],
            ['label' => 'Rekap Tim', 'desc' => 'Histori absen, lembur & aktivitas tim', 'route' => 'admin.recaps.index', 'show' => $user->isAdmin()],
            ['label' => 'Data Staf & Rekrutmen', 'desc' => 'Kelola akun, profil & jabatan', 'route' => 'admin.employees.index', 'show' => $user->isAdmin()],
            ['label' => 'Bidang & Jabatan', 'desc' => 'Kartu divisi & role level 1–7', 'route' => 'boss.positions.index', 'show' => $user->isBoss()],
            ['label' => 'Persetujuan Cuti Boss', 'desc' => 'Keputusan akhir cuti & izin Direksi', 'route' => 'boss.leaves.index', 'show' => $user->isBoss()],
            ['label' => 'Pantau Tugas Perusahaan', 'desc' => 'Monitor tugas lintas divisi', 'route' => 'boss.tasks.index', 'show' => $user->isBoss()],
            ['label' => 'Hari Libur Nasional', 'desc' => 'Kelola kalender tanggal merah', 'route' => 'holidays.index', 'show' => in_array($user->role->value, ['hrd', 'direksi', 'owner'], true)],
            ['label' => 'Log Audit Sistem', 'desc' => 'Riwayat aktivitas HRD & approval', 'route' => 'audit-logs.index', 'show' => in_array($user->role->value, ['hrd', 'direksi', 'owner'], true)],
            ['label' => 'Pusat Notifikasi', 'desc' => 'Pemberitahuan & peringatan Alpha', 'route' => 'notifications.index', 'show' => true],
            ['label' => 'Profil & Keamanan', 'desc' => 'Ubah foto, kontak & ganti password', 'route' => 'profile.edit', 'show' => true],
        ])->where('show', true)->values();

        $mobileLinks = collect([
            ['label' => 'Home', 'route' => 'dashboard', 'pattern' => 'dashboard', 'icon' => 'home', 'show' => true],
            ['label' => 'Absen', 'route' => 'attendance.index', 'pattern' => 'attendance.*', 'icon' => 'check-circle', 'show' => $user->isAttendanceRequired()],
            ['label' => 'Brief', 'route' => 'briefs.index', 'pattern' => 'briefs.*', 'icon' => 'briefcase', 'show' => true],
            ['label' => 'Cuti', 'route' => 'leaves.index', 'pattern' => 'leaves.*', 'icon' => 'calendar', 'show' => $user->role->canSubmitLeave()],
            ['label' => 'Profil', 'route' => 'profile.edit', 'pattern' => 'profile.*', 'icon' => 'user', 'show' => true],
        ])->where('show', true)->take(5);
    @endphp

    <nav class="mobile-bottom-nav" aria-label="Navigasi Cepat">
        @foreach ($mobileLinks as $mLink)
            <a href="{{ route($mLink['route']) }}" @class(['mobile-bottom-link', 'mobile-bottom-link-active' => request()->routeIs($mLink['pattern'])])>
                <x-ui.icon :name="$mLink['icon']" class="w-5 h-5" />
                <span>{{ $mLink['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div id="command-palette" class="cmd-overlay" role="dialog" aria-modal="true" aria-label="Pencarian Cepat Menu">
        <div class="cmd-panel">
            <div class="flex items-center gap-2.5 border-b border-slate-200 dark:border-slate-800 px-4 py-3">
                <x-ui.icon name="search" class="w-4 h-4 text-slate-400 shrink-0" />
                <input
                    type="search"
                    placeholder="Ketik nama menu atau halaman tujuan..."
                    class="w-full bg-transparent text-sm text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none"
                    data-cmd-search
                >
                <button type="button" data-cmd-close class="rounded-md border border-slate-200 dark:border-slate-700 px-1.5 py-0.5 text-[10px] font-medium text-slate-500 dark:text-slate-400">
                    ESC
                </button>
            </div>
            <div class="max-h-80 overflow-y-auto p-2 space-y-0.5">
                @foreach ($quickRoutes as $qRoute)
                    <a
                        href="{{ route($qRoute['route']) }}"
                        data-cmd-item
                        class="flex items-center justify-between gap-3 rounded-lg px-3 py-2 text-sm hover:bg-slate-100 dark:hover:bg-slate-800"
                    >
                        <div class="min-w-0">
                            <p class="font-medium text-slate-900 dark:text-white truncate">{{ $qRoute['label'] }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ $qRoute['desc'] }}</p>
                        </div>
                        <x-ui.icon name="chevron-right" class="w-4 h-4 text-slate-400 shrink-0" />
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <x-ui.file-preview-modal />
    <x-ui.empty-guide-modal />
</body>
</html>
