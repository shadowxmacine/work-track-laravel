<x-layouts.app title="Dashboard Direksi & Owner">
    <x-ui.page-header
        :title="'Dashboard ' . auth()->user()->display_job"
        subtitle="Pengawasan eksekutif seluruh divisi, persetujuan cuti final, struktur organisasi, dan kinerja perusahaan."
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
        <x-ui.stat-card label="Total Tim Operasional" :value="$summary['total_employees']" icon="users" tone="violet" tooltip="Total anggota Level 1–5 lintas divisi" />
        <x-ui.stat-card label="Hadir Hari Ini" :value="$summary['today_present']" icon="check-circle" tone="emerald" tooltip="Absen masuk tercatat hari ini" />
        <x-ui.stat-card label="Tugas Aktif" :value="$summary['active_tasks']" icon="clipboard" tone="sky" tooltip="Tugas dalam status Proses lintas divisi" />
        <x-ui.stat-card label="Tugas Selesai" :value="$summary['completed_tasks']" icon="check" tone="indigo" tooltip="Tugas yang sudah berstatus Tuntas" />
        <x-ui.stat-card label="Cuti Menunggu Keputusan" :value="$summary['pending_boss_leaves']" icon="warning" tone="amber" tooltip="Pengajuan cuti siap diputuskan Direksi / Owner" />
    </div>

    <x-ui.card title="Pengajuan Cuti Menunggu Keputusan Direksi / Owner">
        <x-slot:actions>
            <a href="{{ route('boss.leaves.index') }}" class="btn btn-secondary btn-sm">Lihat Semua Cuti</a>
        </x-slot:actions>

        @if ($pendingLeaves->isEmpty())
            <x-ui.empty-state title="Tidak ada pengajuan cuti menunggu" description="Pengajuan cuti yang sudah divalidasi Manajer akan muncul di sini." />
        @else
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Pemohon</th>
                            <th>Jenis &amp; Tanggal</th>
                            <th>Alasan</th>
                            <th>Validasi Manajer</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pendingLeaves as $leave)
                            <tr>
                                <td class="font-medium text-slate-900">{{ $leave->user->name }}</td>
                                <td>{{ $leave->leave_type->value }} ({{ $leave->date_range }} / {{ $leave->days_count }} hr)</td>
                                <td class="max-w-xs">{{ $leave->reason }}</td>
                                <td class="text-xs text-slate-600">{{ $leave->admin_note ?: ($leave->verifier ? 'Valid' : 'Langsung Level 5') }} ({{ $leave->verifier?->name ?? 'GM' }})</td>
                                <td class="text-right">
                                    <a href="{{ route('boss.leaves.index') }}" class="btn btn-primary btn-sm">Putuskan</a>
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
                                <th>Masuk</th>
                                <th>Keluar</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($todayAttendances as $item)
                                <tr>
                                    <td class="font-medium text-slate-900">{{ $item->user->name }}</td>
                                    <td>{{ $item->clock_in_short }}</td>
                                    <td>{{ $item->clock_out_short ?? 'Belum' }}</td>
                                    <td>
                                        <x-ui.badge :tone="$item->clock_in_status->badgeTone()">
                                            {{ $item->clock_in_status->value }}
                                        </x-ui.badge>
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
                                    <td class="font-medium text-slate-900">{{ $task->title }}</td>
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
