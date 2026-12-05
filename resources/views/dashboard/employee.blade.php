<x-layouts.app title="Dashboard">
    <x-ui.page-header
        :title="'Halo, ' . auth()->user()->name"
        subtitle="Ringkasan absensi hari ini, tugas dari atasan, dan pengajuan cuti Anda."
    >
        <x-slot:actions>
            <a href="{{ route('attendance.index') }}" class="btn btn-primary">
                <x-ui.icon name="check-circle" class="w-4 h-4" />
                Halaman Absen
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    @if (! $availability['allowed'] && (! $summary['today_attendance'] || ! $summary['today_attendance']->clock_in))
        <div class="alert-banner alert-danger">
            <div class="flex items-center gap-2.5">
                <x-ui.icon name="lock" class="w-5 h-5 shrink-0" />
                <span>{{ $availability['reason'] }}</span>
            </div>
            <a href="{{ route('attendance.index') }}" class="btn btn-secondary btn-sm">Detail</a>
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.stat-card label="Kehadiran Bulan Ini" :value="$summary['month_attendance_count'] . ' Hari'" icon="calendar" tone="violet" tooltip="Jumlah hari masuk kerja tercatat bulan ini" />
        <x-ui.stat-card label="Total Jam Kerja Pada Hari Ini" :value="$summary['today_work_hours']" icon="clock" tone="emerald" tooltip="Akumulasi durasi kerja hari ini" />
        <x-ui.stat-card label="Tugas Aktif / Selesai" :value="$summary['ongoing_tasks'] . ' / ' . $summary['completed_tasks']" icon="clipboard" tone="sky" tooltip="Perbandingan tugas dalam proses dan tugas tuntas" />
        <x-ui.stat-card label="Cuti Dalam Proses" :value="$summary['pending_leaves'] . ' Ajuan'" icon="document" tone="amber" tooltip="Pengajuan cuti menunggu cek Admin / Boss" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-ui.card title="Tugas dari Atasan">
            <x-slot:actions>
                <a href="{{ route('tasks.index') }}" class="btn btn-secondary btn-sm">Semua Tugas</a>
            </x-slot:actions>

            @if ($activeTasks->isEmpty())
                <x-ui.empty-state title="Belum ada tugas" description="Tugas yang diberikan oleh manajer/supervisor akan muncul di sini." />
            @else
                <div class="space-y-3">
                    @foreach ($activeTasks as $task)
                        <div class="rounded-xl border border-slate-200 p-4 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900 truncate">{{ $task->title }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">Oleh {{ $task->assigner?->name }} &bull; Tenggat {{ $task->due_date->format('d M Y') }}</p>
                            </div>
                            <x-ui.badge :tone="$task->status->badgeTone()">{{ $task->status->label() }}</x-ui.badge>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>

        <x-ui.card title="Penugasan Lembur dari Manajer (Info)">
            @if ($assignedOvertimes->isEmpty())
                <x-ui.empty-state title="Tidak ada jadwal lembur" description="Jika manajer memberikan jam lembur, informasinya akan tampil di sini." />
            @else
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jam</th>
                                <th>Durasi</th>
                                <th>Agenda</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($assignedOvertimes as $ot)
                                <tr>
                                    <td class="whitespace-nowrap font-medium text-slate-900">{{ $ot->formatted_date }}</td>
                                    <td class="whitespace-nowrap">{{ $ot->started_short }} - {{ $ot->ended_short }}</td>
                                    <td><x-ui.badge tone="info">{{ $ot->duration_breakdown }}</x-ui.badge></td>
                                    <td>{{ $ot->agenda }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    </div>

    <x-ui.card title="Riwayat Absensi Terakhir">
        <x-slot:actions>
            <a href="{{ route('attendance.history') }}" class="btn btn-secondary btn-sm">Lihat Semua</a>
        </x-slot:actions>

        @if ($recentAttendances->isEmpty())
            <x-ui.empty-state title="Belum ada riwayat absensi" description="Lakukan absen masuk untuk mulai mencatat kehadiran." />
        @else
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Masuk</th>
                            <th>Keluar</th>
                            <th>Durasi</th>
                            <th>Ketepatan</th>
                            <th>Verifikasi</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentAttendances as $item)
                            <tr>
                                <td class="font-medium text-slate-900">{{ $item->formatted_date }}</td>
                                <td>{{ $item->clock_in_short }}</td>
                                <td>{{ $item->clock_out_short ?? 'Belum Absen' }}</td>
                                <td>{{ $item->duration_label }}</td>
                                <td>
                                    @if ($item->punctuality_status)
                                        <x-ui.badge :tone="$item->punctuality_status->badgeTone()">{{ $item->punctuality_status->value }}</x-ui.badge>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <x-ui.badge :tone="$item->clock_in_status->badgeTone()">
                                        {{ $item->clock_in_status->value }}
                                    </x-ui.badge>
                                </td>
                                <td class="max-w-xs truncate">{{ $item->note ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
</x-layouts.app>
