@use('App\Enums\WorkMode')

<x-layouts.app title="Absen Harian">
    <div class="clock-hero">
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-6">
            <div class="space-y-3">
                <p class="text-slate-300 text-xs font-medium uppercase tracking-wider" data-live-date>{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
                <p class="text-4xl sm:text-5xl font-bold tracking-tight tabular-nums font-display" data-live-clock>{{ now()->format('H:i:s') }}</p>
                <p class="text-slate-300 text-sm max-w-xl">
                    @if ($todayRecord && $todayRecord->clock_in)
                        @if (! $todayRecord->clock_out)
                            Absen masuk tercatat pukul <strong class="text-white">{{ $todayRecord->clock_in_short }} WIB</strong>
                            ({{ $todayRecord->work_mode?->value ?? 'WFO' }} &bull; {{ $todayRecord->punctuality_status?->value ?? 'Hadir' }}).
                            Jangan lupa absen keluar saat selesai bekerja.
                        @else
                            Absensi hari ini selesai ({{ $todayRecord->clock_in_short }} - {{ $todayRecord->clock_out_short }} WIB &bull; durasi {{ $todayRecord->duration_label }}).
                        @endif
                    @elseif ($availability['allowed'])
                        @if ($availability['is_unlocked'])
                            Akses absen Anda dibuka oleh Manajer / HRD untuk hari ini. Silakan klik <strong class="text-white">Absen Masuk</strong>.
                        @else
                            Jendela absensi aktif ({{ $availability['window_status']?->value ?? 'Terbuka' }}). Silakan lakukan absen masuk sebelum pukul 10:00 WIB.
                        @endif
                    @else
                        {{ $availability['reason'] }}
                    @endif
                </p>

                <div class="flex flex-wrap gap-1.5 pt-1 text-[11px]">
                    <span class="rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-emerald-200 ring-1 ring-emerald-400/30">07:00–08:30 Tepat Waktu</span>
                    <span class="rounded-full bg-sky-500/15 px-2.5 py-0.5 text-sky-200 ring-1 ring-sky-400/30">08:31–09:00 Hadir</span>
                    <span class="rounded-full bg-amber-500/15 px-2.5 py-0.5 text-amber-200 ring-1 ring-amber-400/30">09:01–10:00 Terlambat</span>
                    <span class="rounded-full bg-rose-500/20 px-2.5 py-0.5 text-rose-200 ring-1 ring-rose-400/30">&gt;10:00 Ditutup (Alpha)</span>
                </div>
            </div>

            <div class="flex flex-col gap-3 lg:items-end shrink-0">
                <form method="POST" action="{{ route('attendance.clock-in') }}" class="space-y-3" data-geo-form>
                    @csrf
                    <input type="hidden" name="latitude" value="">
                    <input type="hidden" name="longitude" value="">

                    <div class="flex flex-wrap gap-1.5" role="radiogroup" aria-label="Pilih Mode Kerja">
                        @foreach (WorkMode::cases() as $mode)
                            <label class="cursor-pointer">
                                <input type="radio" name="work_mode" value="{{ $mode->value }}" class="peer sr-only" @checked($mode === WorkMode::Wfo) @disabled(! $availability['allowed'])>
                                <span class="inline-flex items-center rounded-lg border border-white/15 bg-white/5 px-3 py-1.5 text-xs font-medium text-slate-300 peer-checked:bg-indigo-600 peer-checked:text-white peer-checked:border-indigo-400 hover:bg-white/10">
                                    {{ $mode->value }}
                                </span>
                            </label>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <input
                            type="text"
                            name="location_label"
                            placeholder="Lokasi kerja (opsional, misal Kantor Pusat / WFH)"
                            class="w-full sm:w-56 rounded-lg border border-white/15 bg-white/10 px-3 py-1.5 text-xs text-white placeholder:text-slate-400 focus:border-indigo-400 focus:outline-none"
                            @disabled(! $availability['allowed'])
                        >
                        <button
                            type="button"
                            data-geo-btn
                            class="inline-flex items-center gap-1 rounded-lg border border-white/15 bg-white/10 px-2.5 py-1.5 text-xs font-medium text-slate-200 hover:bg-white/20 disabled:opacity-50"
                            @disabled(! $availability['allowed'])
                        >
                            <x-ui.icon name="map-pin" class="w-3.5 h-3.5" />
                            GPS
                        </button>
                    </div>
                    <p class="text-[11px] text-slate-400" data-geo-status></p>

                    <div class="flex flex-wrap items-center gap-2.5 pt-1">
                        <button type="submit" class="btn btn-success btn-lg" @disabled(! $availability['allowed'])>
                            <x-ui.icon name="check-circle" class="w-5 h-5" />
                            Absen Masuk
                        </button>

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
                </form>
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
        <x-ui.stat-card label="Total Jam Kerja Hari Ini" :value="$summary['today_work_hours']" icon="clock" tone="emerald" />
        <x-ui.stat-card
            :label="auth()->user()->isEmployee() ? 'Tugas Aktif dari Atasan' : 'Jabatan Aktif'"
            :value="auth()->user()->isEmployee() ? ($summary['ongoing_tasks'] . ' Tugas') : auth()->user()->display_job"
            icon="clipboard"
            tone="amber"
        />
    </div>

    @if (isset($breakdown))
        <x-ui.attendance-chart :breakdown="$breakdown" title="Tren Presensi Saya (30 Hari Terakhir)" />
    @endif

    @if (auth()->user()->isEmployee())
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <a href="{{ route('tasks.index') }}" class="card-interactive p-5 group">
                <p class="font-semibold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400">Tugas dari Atasan</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Lihat tugas aktif, catat progres harian, atau tandai selesai dengan bukti.</p>
            </a>
            <a href="{{ route('activity.index') }}" class="card-interactive p-5 group">
                <p class="font-semibold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400">Rekap Aktivitas</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Lihat histori progres harian serta tugas yang sudah tuntas.</p>
            </a>
            <a href="{{ route('leaves.index') }}" class="card-interactive p-5 group">
                <p class="font-semibold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400">Ajukan Cuti</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Cek sisa kuota, kalender tim, dan kirim permohonan cuti.</p>
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <a href="{{ route('attendance.history') }}" class="card-interactive p-5 group">
                <p class="font-semibold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400">Rekap Absen Saya</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Lihat riwayat kehadiran pribadi, perbarui keterangan, dan ekspor Excel.</p>
            </a>
            <a href="{{ route('dashboard') }}" class="card-interactive p-5 group">
                <p class="font-semibold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400">Kembali ke Dashboard</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Pantau ringkasan tim, tugas, analitik, dan persetujuan cuti.</p>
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
