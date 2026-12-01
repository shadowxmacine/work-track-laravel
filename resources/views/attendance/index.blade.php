<x-layouts.app title="Absen Harian">
    <div class="clock-hero">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
            <div class="space-y-2">
                <p class="text-indigo-200 text-sm font-medium" data-live-date>{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
                <p class="text-4xl sm:text-5xl font-bold tracking-tight tabular-nums" data-live-clock>{{ now()->format('H:i:s') }}</p>
                <p class="text-indigo-100 text-sm">
                    @if (! $todayRecord)
                        Anda belum melakukan absen masuk hari ini.
                    @elseif (! $todayRecord->clock_out)
                        Absen masuk tercatat pukul <strong>{{ $todayRecord->clock_in_short }} WIB</strong>. Jangan lupa absen keluar saat selesai bekerja!
                    @else
                        Absensi hari ini selesai ({{ $todayRecord->clock_in_short }} - {{ $todayRecord->clock_out_short }} WIB, durasi {{ $todayRecord->duration_label }}).
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <form method="POST" action="{{ route('attendance.clock-in') }}">
                    @csrf
                    <button type="submit" class="btn btn-success btn-lg" @disabled((bool) $todayRecord)>
                        <x-ui.icon name="check-circle" class="w-5 h-5" />
                        Absen Masuk
                    </button>
                </form>

                <button
                    type="button"
                    class="btn btn-danger btn-lg"
                    data-modal-open="clockout-modal"
                    @disabled(! $todayRecord || (bool) $todayRecord->clock_out)
                >
                    <x-ui.icon name="logout" class="w-5 h-5" />
                    Absen Keluar
                </button>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-ui.stat-card label="Kehadiran Bulan Ini" :value="$summary['month_attendance_count'] . ' Hari'" icon="calendar" tone="indigo" />
        <x-ui.stat-card label="Total Jam Kerja Pada Hari Ini" :value="$summary['today_work_hours']" icon="clock" tone="emerald" />
        <x-ui.stat-card label="Tugas Aktif dari Manajer" :value="$summary['ongoing_tasks'] . ' Tugas'" icon="clipboard" tone="amber" />
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <a href="{{ route('tasks.index') }}" class="card p-5 hover:border-indigo-300 group">
            <p class="font-semibold text-slate-900 group-hover:text-indigo-600">Tugas dari Manajer</p>
            <p class="text-sm text-slate-500 mt-1">Lihat daftar tugas yang diberikan Project Manajer dan laporkan progres harian.</p>
        </a>
        <a href="{{ route('activity.create') }}" class="card p-5 hover:border-indigo-300 group">
            <p class="font-semibold text-slate-900 group-hover:text-indigo-600">Catat Aktivitas</p>
            <p class="text-sm text-slate-500 mt-1">Input progres harian sesuai tugas yang sedang berjalan (otomatis dalam proses).</p>
        </a>
        <a href="{{ route('leaves.index') }}" class="card p-5 hover:border-indigo-300 group">
            <p class="font-semibold text-slate-900 group-hover:text-indigo-600">Ajukan Cuti</p>
            <p class="text-sm text-slate-500 mt-1">Kirim permohonan cuti dan pantau validasi Admin hingga persetujuan Boss.</p>
        </a>
    </div>

    <x-ui.modal id="clockout-modal" title="Konfirmasi Absen Keluar">
        <form method="POST" action="{{ route('attendance.clock-out') }}" class="space-y-4">
            @csrf
            <x-form.field
                name="note"
                label="Keterangan / Progres Hari Ini"
                type="textarea"
                placeholder="Ringkasan pekerjaan hari ini (opsional)..."
                rows="3"
            />
            <div class="flex justify-end gap-2">
                <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-danger">Simpan &amp; Absen Keluar</button>
            </div>
        </form>
    </x-ui.modal>
</x-layouts.app>
