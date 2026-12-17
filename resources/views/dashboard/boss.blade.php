<x-layouts.app title="Dashboard Direksi & Owner">
    <x-ui.page-header
        :title="'Dashboard ' . auth()->user()->display_job"
        subtitle="Pengawasan eksekutif seluruh divisi, analitik kehadiran, cuti final, dan struktur organisasi."
    >
        <x-slot:actions>
            <a href="{{ route('boss.leaves.index') }}" class="btn btn-primary">
                <x-ui.icon name="check-circle" class="w-4 h-4" />
                Cek Izin Cuti ({{ $summary['pending_boss_leaves'] }})
            </a>
            <a href="{{ route('admin.employees.index') }}" class="btn btn-secondary">
                Kelola Akun &amp; Jabatan
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <x-ui.stat-card label="Total Tim Operasional" :value="$summary['total_employees']" icon="users" tone="indigo" tooltip="Total anggota Level 1–5 lintas divisi" />
        <x-ui.stat-card label="Hadir Hari Ini" :value="$summary['today_present']" icon="check-circle" tone="emerald" tooltip="Absen masuk tercatat hari ini" />
        <x-ui.stat-card label="Alpha / Belum Absen" :value="$alphaAlerts->count()" icon="warning" tone="rose" tooltip="Staf belum absen lewat 10:00 WIB" />
        <x-ui.stat-card label="Tugas Aktif / Selesai" :value="$summary['active_tasks'] . ' / ' . $summary['completed_tasks']" icon="clipboard" tone="sky" tooltip="Perbandingan tugas Proses vs Selesai lintas divisi" />
        <x-ui.stat-card label="Cuti Menunggu Keputusan" :value="$summary['pending_boss_leaves']" icon="calendar" tone="amber" tooltip="Pengajuan cuti siap diputuskan Direksi / Owner" />
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2">
            <x-ui.attendance-chart :breakdown="$attendanceBreakdown" title="Analitik Ketepatan Presensi Perusahaan (14 Hari)" />
        </div>
        <div class="xl:col-span-1">
            <x-ui.whos-out :leaves="$whoIsOutToday" />
        </div>
    </div>

    @if ($expiringContracts->isNotEmpty())
        <x-ui.card title="Kontrak / Masa Magang &amp; PKL Segera Berakhir (&le; 30 Hari)">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                @foreach ($expiringContracts as $staff)
                    <div class="rounded-lg border border-amber-200 dark:border-amber-500/30 bg-amber-50/50 dark:bg-amber-500/10 p-3 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-900 dark:text-white truncate">{{ $staff->name }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $staff->division_name }}</p>
                        </div>
                        <x-ui.badge tone="warning">{{ $staff->contract_ends_at?->format('d M Y') }}</x-ui.badge>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    @if ($alphaAlerts->isNotEmpty())
        <div id="alpha-alerts">
            <x-ui.card title="Pantauan Staf Alpha Hari Ini (Lewat 10:00 WIB)">
                <x-slot:actions>
                    <x-ui.badge tone="danger">{{ $alphaAlerts->count() }} Staf Alpha</x-ui.badge>
                </x-slot:actions>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($alphaAlerts->take(6) as $staff)
                        <div class="rounded-lg border border-rose-200 dark:border-rose-500/30 bg-rose-50/40 dark:bg-rose-500/10 p-3 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-semibold text-sm text-slate-900 dark:text-white truncate">{{ $staff->name }}</p>
                                <p class="text-xs text-slate-600 dark:text-slate-300 truncate">{{ $staff->division_name }} &bull; {{ $staff->display_job }}</p>
                            </div>
                            <x-ui.badge tone="danger">Alpha</x-ui.badge>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    @endif

    <x-ui.card title="Pengajuan Cuti &amp; Pemberitahuan Menunggu Keputusan">
        <x-slot:actions>
            <a href="{{ route('boss.leaves.index') }}" class="btn btn-secondary btn-sm">Lihat Semua Cuti</a>
        </x-slot:actions>

        @if ($pendingLeaves->isEmpty())
            <x-ui.empty-state title="Tidak ada pengajuan cuti menunggu" description="Pengajuan cuti atau pemberitahuan Direksi akan muncul di sini." />
        @else
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Pemohon</th>
                            <th>Jenis &amp; Tanggal</th>
                            <th>Alasan</th>
                            <th>Validasi / Jalur</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pendingLeaves as $leave)
                            <tr>
                                <td class="font-medium text-slate-900 dark:text-white">{{ $leave->user->name }}</td>
                                <td>
                                    <p>{{ $leave->display_category }} ({{ $leave->date_range }} / {{ $leave->days_count }} hr)</p>
                                    @if ($leave->exceeds_limit)
                                        <x-ui.badge tone="warning">Melebihi Batas Hari</x-ui.badge>
                                    @endif
                                </td>
                                <td class="max-w-xs">{{ $leave->reason }}</td>
                                <td class="text-xs text-slate-600 dark:text-slate-300">
                                    @if ($leave->is_director_notice)
                                        <x-ui.badge tone="purple">Pemberitahuan Direksi &rarr; Owner</x-ui.badge>
                                    @else
                                        {{ $leave->admin_note ?: ($leave->verifier ? 'Valid' : 'Langsung Level 5') }} ({{ $leave->verifier?->name ?? 'Level 5' }})
                                    @endif
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('boss.leaves.index') }}" class="btn btn-primary btn-sm">Tinjau</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-ui.card :title="'Pantauan Absensi Hari Ini (' . now()->locale('id')->translatedFormat('d M Y') . ')'">
            <x-slot:actions>
                <a href="{{ route('admin.recaps.index') }}" class="btn btn-secondary btn-sm">Rekap Tim</a>
            </x-slot:actions>
            @if ($todayAttendances->isEmpty())
                <x-ui.empty-state title="Belum ada absensi hari ini" description="Data kehadiran hari ini akan tampil secara read-only di sini." />
            @else
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Mode</th>
                                <th>Masuk</th>
                                <th>Ketepatan</th>
                                <th>Verifikasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($todayAttendances as $item)
                                <tr>
                                    <td class="font-medium text-slate-900 dark:text-white">{{ $item->user->name }}</td>
                                    <td><x-ui.badge :tone="$item->work_mode?->badgeTone() ?? 'info'">{{ $item->work_mode?->value ?? 'WFO' }}</x-ui.badge></td>
                                    <td class="tabular-nums">{{ $item->clock_in_short }}</td>
                                    <td>
                                        @if ($item->punctuality_status)
                                            <x-ui.badge :tone="$item->punctuality_status->badgeTone()">{{ $item->punctuality_status->value }}</x-ui.badge>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        <x-ui.badge :tone="$item->clock_in_status->badgeTone()">{{ $item->clock_in_status->value }}</x-ui.badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card title="Pantauan Tugas Lintas Divisi">
            <x-slot:actions>
                <a href="{{ route('boss.tasks.index') }}" class="btn btn-secondary btn-sm">Pantau Semua</a>
            </x-slot:actions>
            @if ($recentTasks->isEmpty())
                <x-ui.empty-state title="Belum ada tugas" description="Daftar tugas yang diberikan manajer akan tampil di sini." />
            @else
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Tugas</th>
                                <th>Penerima</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentTasks as $task)
                                <tr>
                                    <td class="font-medium text-slate-900 dark:text-white">{{ $task->title }}</td>
                                    <td>{{ $task->user->name }}</td>
                                    <td><x-ui.badge :tone="$task->status->badgeTone()">{{ $task->status->label() }}</x-ui.badge></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    </div>
</x-layouts.app>
