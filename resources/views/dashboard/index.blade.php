<x-layouts.app title="Dashboard Pimpinan">
    @php
        $user = auth()->user();
        $canReviewLeave = in_array($user->role->value, ['manajer', 'general_manager'], true);
        $scopeSubtitle = $user->isGeneralManager()
            ? 'Lintas Divisi — Pantau kehadiran hari ini, beri tugas, atur lembur, dan verifikasi cuti.'
            : 'Bidang: ' . $user->division_name . ' — Pantau absensi hari ini dan kelola tugas tim Anda.';
    @endphp

    <x-ui.page-header
        :title="'Dashboard ' . $user->display_job"
        :subtitle="$scopeSubtitle"
    >
        <x-slot:actions>
            <a href="{{ route('admin.tasks.index') }}" class="btn btn-primary">
                <x-ui.icon name="plus" class="w-4 h-4" />
                Beri Tugas Tim
            </a>
            @if ($canReviewLeave)
                <a href="{{ route('admin.leaves.index') }}" class="btn btn-secondary">
                    Verifikasi Cuti ({{ $summary['pending_admin_leaves'] }})
                </a>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <x-ui.stat-card label="Anggota Tim" :value="$summary['total_employees']" icon="users" tone="violet" tooltip="Bawahan di bawah wewenang Anda" />
        <x-ui.stat-card label="Hadir Hari Ini" :value="$summary['today_present']" icon="check-circle" tone="emerald" tooltip="Absensi tim tercatat hari ini" />
        <x-ui.stat-card label="Absen Perlu Aksi" :value="$summary['today_pending']" icon="warning" tone="amber" tooltip="Menunggu persetujuan atau penolakan Anda" />
        <x-ui.stat-card label="Tugas Aktif" :value="$summary['active_tasks']" icon="clipboard" tone="sky" tooltip="Tugas tim yang masih berjalan" />
        <x-ui.stat-card label="Cuti Perlu Cek" :value="$summary['pending_admin_leaves']" icon="calendar" tone="rose" tooltip="Pengajuan cuti menunggu verifikasi Admin/GM" />
    </div>

    <x-ui.card :title="'Absensi Tim Hari Ini (' . now()->locale('id')->translatedFormat('d F Y') . ')'">
        <x-slot:actions>
            <a href="{{ route('admin.recaps.index') }}" class="btn btn-secondary btn-sm">Semua Rekap</a>
        </x-slot:actions>

        @if ($todayAttendances->isEmpty())
            <x-ui.empty-state title="Belum ada yang absen hari ini" description="Catatan absensi bawahan Anda pada hari ini akan tampil di sini untuk Anda setujui atau tolak." />
        @else
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Anggota</th>
                            <th>Jam Masuk</th>
                            <th>Jam Keluar</th>
                            <th>Durasi</th>
                            <th>Keterangan</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($todayAttendances as $item)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <x-ui.avatar :user="$item->user" />
                                        <div>
                                            <p class="font-medium text-slate-900">{{ $item->user->name }}</p>
                                            <p class="text-xs text-slate-500">{{ $item->user->display_job }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $item->clock_in_short }}</td>
                                <td>{{ $item->clock_out_short ?? 'Belum Absen' }}</td>
                                <td>{{ $item->duration_label }}</td>
                                <td class="max-w-xs">{{ $item->note ?: '-' }}</td>
                                <td>
                                    <x-ui.badge :tone="$item->clock_in_status->badgeTone()">
                                        {{ $item->clock_in_status->value }}
                                    </x-ui.badge>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <form method="POST" action="{{ route('admin.recaps.verify', $item) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="status" value="Disetujui">
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <x-ui.icon name="check" class="w-4 h-4" />
                                                Setujui
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.recaps.verify', $item) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="status" value="Ditolak">
                                            <button type="submit" class="btn btn-danger btn-sm">
                                                <x-ui.icon name="x" class="w-4 h-4" />
                                                Tolak
                                            </button>
                                        </form>
                                    </div>
                                </td>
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
            <div class="space-y-3">
                @foreach ($pendingLeaves as $leave)
                    <div class="rounded-xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $leave->user->name }} &bull; {{ $leave->leave_type->value }}</p>
                            <p class="text-xs text-slate-500">{{ $leave->date_range }} ({{ $leave->days_count }} hari) &mdash; {{ $leave->reason }}</p>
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
            <div class="space-y-3">
                @foreach ($assignedTasks as $task)
                    <div class="rounded-xl border border-slate-200 p-4 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-900 truncate">{{ $task->title }}</p>
                            <p class="text-xs text-slate-500 mt-0.5">Dari {{ $task->assigner?->name }} &bull; Deadline {{ $task->due_date->format('d M Y') }}</p>
                        </div>
                        <x-ui.badge :tone="$task->priority->badgeTone()">{{ $task->priority->value }}</x-ui.badge>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif
</x-layouts.app>
