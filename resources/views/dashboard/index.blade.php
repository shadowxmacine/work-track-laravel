<x-layouts.app title="Dashboard Pimpinan">
    @php
        $user = auth()->user();
        $canReviewLeave = in_array($user->role->value, ['manajer', 'general_manager', 'hrd'], true);
        $canUnlock = in_array($user->role->value, ['manajer', 'general_manager', 'hrd'], true);
        $canAssignTask = in_array($user->role->value, ['supervisor', 'manajer', 'general_manager'], true);
        $scopeSubtitle = $user->isHrd()
            ? 'Human Resources (Level 5) — Rekrutmen, pengelolaan profil, masa kontrak, dan kehadiran.'
            : ($user->isGeneralManager()
                ? 'Lintas Divisi — Pantau kehadiran, brief klien, tugas, lembur, dan verifikasi cuti.'
                : 'Bidang: ' . $user->division_name . ' — Pantau absensi hari ini dan kelola tugas tim.');
    @endphp

    <x-ui.page-header :title="'Dashboard ' . $user->display_job" :subtitle="$scopeSubtitle">
        <x-slot:actions>
            @if ($user->isHrd())
                <a href="{{ route('admin.employees.index') }}" class="btn btn-primary">
                    <x-ui.icon name="users" class="w-4 h-4" />
                    Kelola Staf &amp; Rekrutmen
                </a>
            @elseif ($canAssignTask)
                <a href="{{ route('admin.tasks.index') }}" class="btn btn-primary">
                    <x-ui.icon name="plus" class="w-4 h-4" />
                    Beri Tugas Tim
                </a>
            @endif
            @if (($pendingBriefsCount ?? 0) > 0)
                <a href="{{ route('briefs.index') }}" class="btn btn-soft-warning">
                    Brief Klien ({{ $pendingBriefsCount }})
                </a>
            @endif
            @if ($canReviewLeave)
                <a href="{{ route('admin.leaves.index') }}" class="btn btn-secondary">
                    Verifikasi Cuti ({{ $summary['pending_admin_leaves'] }})
                </a>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <x-ui.stat-card label="Anggota Tim" :value="$summary['total_employees']" icon="users" tone="indigo" tooltip="Bawahan di bawah wewenang Anda" />
        <x-ui.stat-card label="Hadir Hari Ini" :value="$summary['today_present']" icon="check-circle" tone="emerald" tooltip="Absensi tim tercatat hari ini" />
        <x-ui.stat-card label="Belum Absen / Alpha" :value="$alphaAlerts->count()" icon="warning" tone="rose" tooltip="Staf belum absen lewat batas 10:00 WIB" />
        <x-ui.stat-card label="Tugas Aktif" :value="$summary['active_tasks']" icon="clipboard" tone="sky" tooltip="Tugas tim yang masih berjalan" />
        <x-ui.stat-card label="Cuti Perlu Cek" :value="$summary['pending_admin_leaves']" icon="calendar" tone="amber" tooltip="Pengajuan cuti menunggu verifikasi" />
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2">
            <x-ui.attendance-chart :breakdown="$attendanceBreakdown" />
        </div>
        <div class="xl:col-span-1">
            <x-ui.whos-out :leaves="$whoIsOutToday" />
        </div>
    </div>

    @if ($expiringContracts->isNotEmpty())
        <x-ui.card title="Kontrak / Masa Magang &amp; PKL Berakhir (&le; 30 Hari)">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach ($expiringContracts as $staff)
                    <div class="rounded-lg border border-amber-200 dark:border-amber-500/30 bg-amber-50/60 dark:bg-amber-500/10 p-3 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-900 dark:text-white truncate">{{ $staff->name }}</p>
                            <p class="text-[11px] text-slate-600 dark:text-slate-300 truncate">{{ $staff->employment_type?->value }} &bull; {{ $staff->division_name }}</p>
                        </div>
                        <x-ui.badge tone="warning">{{ $staff->contract_ends_at?->format('d M Y') }}</x-ui.badge>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    @if ($alphaAlerts->isNotEmpty())
        <div id="alpha-alerts">
            <x-ui.card title="Notifikasi Staf Alpha / Belum Absen (Lewat 10:00 WIB)">
                <x-slot:actions>
                    <x-ui.badge tone="danger">{{ $alphaAlerts->count() }} Staf Tidak Hadir</x-ui.badge>
                </x-slot:actions>
                <div class="space-y-2.5">
                    @foreach ($alphaAlerts as $staff)
                        <div class="rounded-lg border border-rose-200 dark:border-rose-500/30 bg-rose-50/50 dark:bg-rose-500/10 p-3 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <x-ui.avatar :user="$staff" />
                                <div>
                                    <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $staff->name }}</p>
                                    <p class="text-xs text-slate-600 dark:text-slate-300">
                                        {{ $staff->display_job }} &bull; {{ $staff->division_name }}
                                        &mdash; <span class="font-semibold text-rose-700 dark:text-rose-300">Alpha (Belum absen melewati 10:00 WIB)</span>
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                @if ($canUnlock)
                                    <form method="POST" action="{{ route('admin.recaps.unlock', $staff) }}" data-confirm="Buka akses absen hari ini untuk {{ $staff->name }}?">
                                        @csrf
                                        <button type="submit" class="btn btn-soft-warning btn-sm">
                                            <x-ui.icon name="unlock" class="w-4 h-4" />
                                            Buka Akses Absen
                                        </button>
                                    </form>
                                @endif
                                <a href="{{ route('admin.recaps.attendance', $staff) }}" class="btn btn-secondary btn-sm">Lihat Rekap</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    @endif

    @if ($lockedLeaveStaff->isNotEmpty())
        <div id="locked-staff">
            <x-ui.card title="Staf Terkunci Absensi (Cuti Melebihi Batas Hari)">
                <div class="space-y-2.5">
                    @foreach ($lockedLeaveStaff as $staff)
                        <div class="rounded-lg border border-amber-200 dark:border-amber-500/30 bg-amber-50/60 dark:bg-amber-500/10 p-3 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <x-ui.avatar :user="$staff" />
                                <div>
                                    <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $staff->name }} ({{ $staff->division_name }})</p>
                                    <p class="text-xs text-amber-900 dark:text-amber-200">{{ $staff->attendance_locked_reason }}</p>
                                </div>
                            </div>
                            @if ($canUnlock)
                                <form method="POST" action="{{ route('admin.recaps.unlock', $staff) }}" data-confirm="Konfirmasi buka kunci absensi untuk {{ $staff->name }}?">
                                    @csrf
                                    <button type="submit" class="btn btn-soft-success btn-sm">
                                        <x-ui.icon name="unlock" class="w-4 h-4" />
                                        Konfirmasi Buka Absensi
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    @endif

    <x-ui.card :title="'Absensi Tim Hari Ini (' . now()->locale('id')->translatedFormat('d F Y') . ')'">
        <x-slot:actions>
            <a href="{{ route('admin.recaps.index') }}" class="btn btn-secondary btn-sm">Semua Rekap</a>
        </x-slot:actions>

        @if ($todayAttendances->isEmpty())
            <x-ui.empty-state title="Belum ada yang absen hari ini" description="Catatan absensi bawahan Anda pada hari ini akan tampil di sini." />
        @else
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Anggota</th>
                            <th>Mode</th>
                            <th>Jam Masuk</th>
                            <th>Jam Keluar</th>
                            <th>Ketepatan</th>
                            <th>Verifikasi</th>
                            @if ($canAssignTask)
                                <th class="text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($todayAttendances as $item)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <x-ui.avatar :user="$item->user" />
                                        <div>
                                            <p class="font-medium text-slate-900 dark:text-white">{{ $item->user->name }}</p>
                                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $item->user->display_job }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <x-ui.badge :tone="$item->work_mode?->badgeTone() ?? 'info'">{{ $item->work_mode?->value ?? 'WFO' }}</x-ui.badge>
                                </td>
                                <td class="tabular-nums">{{ $item->clock_in_short }}</td>
                                <td class="tabular-nums">{{ $item->clock_out_short ?? 'Belum Absen' }}</td>
                                <td>
                                    @if ($item->punctuality_status)
                                        <x-ui.badge :tone="$item->punctuality_status->badgeTone()">{{ $item->punctuality_status->value }}</x-ui.badge>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                                <td>
                                    <x-ui.badge :tone="$item->clock_in_status->badgeTone()">{{ $item->clock_in_status->value }}</x-ui.badge>
                                </td>
                                @if ($canAssignTask)
                                    <td class="text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <form method="POST" action="{{ route('admin.recaps.verify', $item) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="Disetujui">
                                                <button type="submit" class="btn btn-soft-success btn-sm">
                                                    <x-ui.icon name="check" class="w-3.5 h-3.5" />
                                                    Setujui
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.recaps.verify', $item) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="Ditolak">
                                                <button type="submit" class="btn btn-soft-danger btn-sm">
                                                    <x-ui.icon name="x" class="w-3.5 h-3.5" />
                                                    Tolak
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    @if ($canReviewLeave && $pendingLeaves->isNotEmpty())
        <x-ui.card title="Pengajuan Cuti Menunggu Verifikasi">
            <x-slot:actions>
                <a href="{{ route('admin.leaves.index') }}" class="btn btn-primary btn-sm">Proses Semua</a>
            </x-slot:actions>
            <div class="space-y-2.5">
                @foreach ($pendingLeaves as $leave)
                    <div class="rounded-lg border border-slate-200 dark:border-slate-800 p-3.5 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $leave->user->name }} &bull; {{ $leave->display_category }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $leave->date_range }} ({{ $leave->days_count }} hari) &mdash; {{ $leave->reason }}</p>
                        </div>
                        <a href="{{ route('admin.leaves.index') }}" class="btn btn-secondary btn-sm">Cek Validitas</a>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    @if (($assignedTasks ?? collect())->isNotEmpty())
        <x-ui.card title="Tugas Masuk dari Atasan">
            <x-slot:actions>
                <a href="{{ route('tasks.index') }}" class="btn btn-secondary btn-sm">Lihat Semua Tugas</a>
            </x-slot:actions>
            <div class="space-y-2.5">
                @foreach ($assignedTasks as $task)
                    <div class="rounded-lg border border-slate-200 dark:border-slate-800 p-3.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900 dark:text-white truncate">{{ $task->title }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Dari {{ $task->assigner?->name }} &bull; Deadline {{ $task->due_date->format('d M Y') }}</p>
                        </div>
                        <x-ui.badge :tone="$task->priority->badgeTone()">{{ $task->priority->value }}</x-ui.badge>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif
</x-layouts.app>
