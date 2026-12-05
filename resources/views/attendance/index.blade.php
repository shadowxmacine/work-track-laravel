<x-layouts.app title="Absen Harian">
    <div class="clock-hero">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
            <div class="space-y-2.5">
                <p class="text-indigo-200 text-sm font-medium" data-live-date>{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
                <p class="text-4xl sm:text-5xl font-bold tracking-tight tabular-nums" data-live-clock>{{ now()->format('H:i:s') }}</p>
                <p class="text-indigo-100 text-sm">
                    @if ($todayRecord && $todayRecord->clock_in)
                        @if (! $todayRecord->clock_out)
                            Absen masuk tercatat pukul <strong>{{ $todayRecord->clock_in_short }} WIB</strong>
                            @if ($todayRecord->punctuality_status)
                                ({{ $todayRecord->punctuality_status->value }})
                            @endif. Jangan lupa absen keluar saat selesai bekerja!
                        @else
                            Absensi hari ini selesai ({{ $todayRecord->clock_in_short }} - {{ $todayRecord->clock_out_short }} WIB, durasi {{ $todayRecord->duration_label }}).
                        @endif
                    @elseif ($availability['allowed'])
                        @if ($availability['is_unlocked'])
                            Akses absen Anda dibuka oleh Manajer / HRD untuk hari ini. Silakan klik <strong>Absen Masuk</strong>.
                        @else
                            Jendela absensi aktif ({{ $availability['window_status']?->value ?? 'Terbuka' }}). Silakan lakukan absen masuk sebelum pukul 10:00 WIB.
                        @endif
                    @else
                        {{ $availability['reason'] }}
                    @endif
                </p>

                <div class="flex flex-wrap gap-1.5 pt-1 text-[11px]">
                    <span class="rounded-full bg-white/15 px-2.5 py-0.5 text-emerald-100 ring-1 ring-white/20">07:00–08:30 Tepat Waktu</span>
                    <span class="rounded-full bg-white/15 px-2.5 py-0.5 text-sky-100 ring-1 ring-white/20">08:31–09:00 Hadir</span>
                    <span class="rounded-full bg-white/15 px-2.5 py-0.5 text-amber-100 ring-1 ring-white/20">09:01–10:00 Terlambat</span>
                    <span class="rounded-full bg-rose-500/35 px-2.5 py-0.5 text-rose-100 ring-1 ring-rose-300/30">&gt;10:00 Ditutup (Alpha)</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <form method="POST" action="{{ route('attendance.clock-in') }}">
                    @csrf
                    <button type="submit" class="btn btn-success btn-lg" @disabled(! $availability['allowed'])>
                        <x-ui.icon name="check-circle" class="w-5 h-5" />
                        Absen Masuk
                    </button>
                </form>

                <button
                    type="button"
                    class="btn btn-danger btn-lg"
                    data-modal-open="clockout-modal"
                    @disabled(! $todayRecord || ! $todayRecord->clock_in || (bool) $todayRecord->clock_out)
                >
                    <x-ui.icon name="logout" class="w-5 h-5" />
                    Absen Keluar
                </button>
            </div>
        </div>
    </div>

    @if (! $availability['allowed'] && (! $todayRecord || ! $todayRecord->clock_in))
        <div class="alert-banner alert-danger">
            <div class="flex items-center gap-2.5">
                <x-ui.icon name="lock" class="w-5 h-5 shrink-0" />
                <span>{{ $availability['reason'] }}</span>
            </div>
        </div>
    @elseif ($availability['is_unlocked'] && ! auth()->user()->isDirector() && (! $todayRecord || ! $todayRecord->clock_in))
        <div class="alert-banner alert-success">
            <div class="flex items-center gap-2.5">
                <x-ui.icon name="unlock" class="w-5 h-5 shrink-0" />
                <span>Akses absensi hari ini telah dibuka khusus oleh Manajer / HRD.</span>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-ui.stat-card label="Kehadiran Bulan Ini" :value="$summary['month_attendance_count'] . ' Hari'" icon="calendar" tone="indigo" />
        <x-ui.stat-card label="Total Jam Kerja Pada Hari Ini" :value="$summary['today_work_hours']" icon="clock" tone="emerald" />
        <x-ui.stat-card
            :label="auth()->user()->isEmployee() ? 'Tugas Aktif dari Manajer' : 'Jabatan Aktif'"
            :value="auth()->user()->isEmployee() ? ($summary['ongoing_tasks'] . ' Tugas') : auth()->user()->display_job"
            icon="clipboard"
            tone="amber"
        />
    </div>

    @if (auth()->user()->isEmployee())
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <a href="{{ route('tasks.index') }}" class="card-interactive p-5 group">
                <p class="font-semibold text-slate-900 group-hover:text-indigo-600">Tugas dari Atasan</p>
                <p class="text-sm text-slate-500 mt-1">Lihat tabel tugas aktif, catat progres harian, atau tandai selesai dengan bukti.</p>
            </a>
            <a href="{{ route('activity.index') }}" class="card-interactive p-5 group">
                <p class="font-semibold text-slate-900 group-hover:text-indigo-600">Rekap Aktivitas</p>
                <p class="text-sm text-slate-500 mt-1">Lihat histori progres harian serta tugas yang sudah tuntas.</p>
            </a>
            <a href="{{ route('leaves.index') }}" class="card-interactive p-5 group">
                <p class="font-semibold text-slate-900 group-hover:text-indigo-600">Ajukan Cuti</p>
                <p class="text-sm text-slate-500 mt-1">Kirim permohonan cuti dan pantau validasi Manajer hingga persetujuan Bos.</p>
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <a href="{{ route('attendance.history') }}" class="card-interactive p-5 group">
                <p class="font-semibold text-slate-900 group-hover:text-indigo-600">Rekap Absen Saya</p>
                <p class="text-sm text-slate-500 mt-1">Lihat riwayat kehadiran pribadi, perbarui keterangan, dan ekspor Excel.</p>
            </a>
            <a href="{{ route('dashboard') }}" class="card-interactive p-5 group">
                <p class="font-semibold text-slate-900 group-hover:text-indigo-600">Kembali ke Dashboard</p>
                <p class="text-sm text-slate-500 mt-1">Pantau ringkasan tim, tugas, dan persetujuan cuti.</p>
            </a>
        </div>
    @endif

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
