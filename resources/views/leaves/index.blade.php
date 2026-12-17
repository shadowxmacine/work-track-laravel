@use('App\Enums\LeaveType')

@php
    $user = auth()->user();
    $isDirector = $user->isDirector();
    $annualDetails = LeaveType::ANNUAL_DETAILS;
    $specialDetails = LeaveType::detailOptionsFor(LeaveType::Special, $user->gender);
@endphp

<x-layouts.app :title="$isDirector ? 'Izin & Pemberitahuan Cuti Direksi' : 'Pengajuan Cuti'">
    <x-ui.page-header
        :title="$isDirector ? 'Izin &amp; Pemberitahuan Cuti Direksi' : 'Pengajuan Cuti &amp; Kalender Tim'"
        :subtitle="$isDirector ? 'Direksi tidak dibatasi penguncian hari cuti seperti staf, cukup kirim pemberitahuan resmi kepada Owner.' : 'Pilih jenis cuti, pantau saldo kuota tahunan, dan hindari bentrok jadwal tim.'"
    >
        <x-slot:actions>
            <div class="segmented-tabs">
                <a href="{{ route('leaves.index', ['view' => 'list']) }}" @class(['segmented-tab', 'segmented-tab-active' => ($viewMode ?? 'list') === 'list'])>
                    <x-ui.icon name="table" class="w-3.5 h-3.5" />
                    Daftar
                </a>
                <a href="{{ route('leaves.index', ['view' => 'calendar']) }}" @class(['segmented-tab', 'segmented-tab-active' => ($viewMode ?? 'list') === 'calendar'])>
                    <x-ui.icon name="calendar" class="w-3.5 h-3.5" />
                    Kalender Tim
                </a>
            </div>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($user->attendance_locked_reason && ! $isDirector)
        <div class="alert-banner alert-danger">
            <div class="flex items-center gap-2.5">
                <x-ui.icon name="lock" class="w-5 h-5 shrink-0" />
                <span>{{ $user->attendance_locked_reason }}</span>
            </div>
        </div>
    @endif

    @unless ($isDirector)
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="card p-4 flex items-center justify-between gap-4 md:col-span-2">
                <div class="min-w-0 flex-1 space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-slate-700 dark:text-slate-200">Kuota Cuti Tahunan {{ now()->year }}</span>
                        <span class="font-bold text-indigo-600 dark:text-indigo-400 tabular-nums">
                            Sisa {{ $quotaSummary['remaining'] }} dari {{ $quotaSummary['quota'] }} hari kerja
                        </span>
                    </div>
                    <div class="progress-track !w-full">
                        @php
                            $qWidth = match (true) {
                                $quotaSummary['percent'] >= 80 => 'w-4/5',
                                $quotaSummary['percent'] >= 50 => 'w-1/2',
                                $quotaSummary['percent'] >= 25 => 'w-1/4',
                                $quotaSummary['used'] > 0 => 'w-1/6',
                                default => 'w-0',
                            };
                        @endphp
                        <div class="progress-fill {{ $qWidth }}"></div>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        Hari libur nasional &amp; akhir pekan otomatis tidak mengurangi hari kerja cuti tahunan.
                    </p>
                </div>
            </div>

            <div class="card p-4 space-y-1.5">
                <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">Libur Nasional Terdekat</p>
                @forelse ($upcomingHolidays ?? collect() as $holiday)
                    <p class="text-[11px] text-slate-600 dark:text-slate-300 flex justify-between gap-2">
                        <span class="truncate">{{ $holiday->name }}</span>
                        <span class="font-medium text-rose-600 dark:text-rose-400 shrink-0">{{ $holiday->holiday_date->format('d M') }}</span>
                    </p>
                @empty
                    <p class="text-[11px] text-slate-400">Belum ada tanggal merah terdekat.</p>
                @endforelse
            </div>
        </div>
    @endunless

    @if (($viewMode ?? 'list') === 'calendar' && $calendarMatrix)
        <x-ui.team-calendar :matrix="$calendarMatrix" :base-url="route('leaves.index')" />
    @else
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <x-ui.card :title="$isDirector ? 'Formulir Pemberitahuan Direksi' : 'Formulir Ajukan Cuti'" class="lg:col-span-1">
                <form
                    method="POST"
                    action="{{ route('leaves.store') }}"
                    enctype="multipart/form-data"
                    class="space-y-4"
                    data-leave-form
                    data-is-director="{{ $isDirector ? '1' : '0' }}"
                >
                    @csrf

                    <x-form.field
                        name="leave_type"
                        label="Jenis Cuti"
                        type="select"
                        placeholder="-- Pilih Jenis Cuti --"
                        :options="LeaveType::options()"
                        required
                    />

                    <div class="form-group hidden rounded-xl border border-indigo-200 dark:border-indigo-500/30 bg-indigo-50/50 dark:bg-indigo-500/10 p-3.5" data-leave-annual-box>
                        <label for="leave_detail_annual" class="form-label">Keterangan Cuti Tahunan / Hari Raya</label>
                        <select id="leave_detail_annual" name="leave_detail" class="form-control" data-leave-annual-select>
                            <option value="">-- Pilih Keterangan Hari Raya / Reguler --</option>
                            @foreach ($annualDetails as $val => $label)
                                <option value="{{ $val }}" @selected(old('leave_detail') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-indigo-700 dark:text-indigo-300 mt-1.5">
                            Cuti Hari Raya maksimal 7 hari. Jika &gt; 7 hari, absensi Level 1–5 terkunci hingga dikonfirmasi Manajer.
                        </p>
                    </div>

                    <div class="hidden rounded-xl border border-amber-200 dark:border-amber-500/30 bg-amber-50/60 dark:bg-amber-500/10 p-3 text-xs text-amber-900 dark:text-amber-200" data-leave-sick-notice>
                        Izin Sakit berlaku maksimal <strong>7 hari</strong>. Untuk pasca operasi / sakit jangka panjang (&plusmn; 2 bulan), pilih <strong>Cuti Khusus &rarr; Sakit Berkepanjangan</strong>.
                    </div>

                    <div class="hidden space-y-3 rounded-xl border border-violet-200 dark:border-violet-500/30 bg-violet-50/50 dark:bg-violet-500/10 p-3.5" data-leave-special-box>
                        <div class="form-group">
                            <label for="leave_detail_special" class="form-label">Kategori Cuti Khusus</label>
                            <select id="leave_detail_special" name="leave_detail" class="form-control" data-leave-special-select>
                                <option value="">-- Pilih Kategori Khusus --</option>
                                @foreach ($specialDetails as $val => $label)
                                    <option value="{{ $val }}" @selected(old('leave_detail') === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @if (! $user->isFemale())
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Catatan: Opsi Cuti Melahirkan hanya tampil untuk akun perempuan.</p>
                            @endif
                        </div>

                        <div class="hidden" data-leave-special-note-box>
                            <x-form.field
                                name="special_note"
                                label="Keterangan Khusus (Wajib bila memilih Other)"
                                type="textarea"
                                rows="2"
                                placeholder="Tuliskan detail khusus (misal jadwal operasi / situasi keluarga / detail izin)..."
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <x-form.field name="start_date" label="Tanggal Mulai" type="date" :value="today()->toDateString()" required />
                        <x-form.field name="end_date" label="Tanggal Selesai" type="date" :value="today()->toDateString()" required />
                    </div>

                    <div class="hidden rounded-xl border border-rose-200 dark:border-rose-500/30 bg-rose-50 dark:bg-rose-500/10 p-3 text-xs text-rose-800 dark:text-rose-200" data-leave-limit-warning>
                        <strong>Perhatian:</strong> Durasi yang Anda pilih melebihi batas 7 hari. Pengajuan tetap terkirim, tetapi absensi Anda (Level 1–5) akan terkunci sampai Manajer / HRD mengonfirmasi pembukaan akses.
                    </div>

                    <x-form.field
                        name="reason"
                        label="Alasan / Deskripsi Cuti"
                        type="textarea"
                        rows="3"
                        placeholder="Jelaskan alasan pengajuan cuti dengan jelas..."
                        required
                    />

                    <x-form.field
                        name="attachment"
                        label="Lampiran Pendukung / Surat Dokter (Opsional)"
                        type="file"
                        accept=".jpg,.jpeg,.png,.webp,.pdf"
                    />

                    <button type="submit" class="btn btn-primary w-full">
                        {{ $isDirector ? 'Kirim Pemberitahuan ke Owner' : 'Kirim Pengajuan Cuti' }}
                    </button>
                </form>
            </x-ui.card>

            <x-ui.card title="Riwayat Pengajuan Cuti Saya" class="lg:col-span-2">
                @if ($leaves->isEmpty())
                    <x-ui.empty-state title="Belum ada pengajuan cuti" description="Pengajuan cuti atau pemberitahuan yang Anda kirim akan tampil beserta status verifikasinya." />
                @else
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Jenis &amp; Tanggal</th>
                                    <th>Durasi</th>
                                    <th>Status</th>
                                    <th class="text-right">Detail</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($leaves as $leave)
                                    <tr>
                                        <td>
                                            <p class="font-semibold text-slate-900 dark:text-white">{{ $leave->display_category }}</p>
                                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $leave->date_range }}</p>
                                            <div class="mt-1 flex flex-wrap gap-1">
                                                @if ($leave->exceeds_limit)
                                                    <x-ui.badge tone="warning">Melebihi Batas Hari</x-ui.badge>
                                                @endif
                                                @if ($leave->is_director_notice)
                                                    <x-ui.badge tone="purple">Pemberitahuan Direksi</x-ui.badge>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap">
                                            <p class="font-medium text-slate-900 dark:text-white">{{ $leave->days_count }} Hari</p>
                                            @if ($leave->working_days_count !== null)
                                                <p class="text-[11px] text-slate-400">({{ $leave->working_days_count }} hr kerja)</p>
                                            @endif
                                        </td>
                                        <td>
                                            <x-ui.leave-stepper :leave="$leave" />
                                        </td>
                                        <td class="text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                @if ($leave->attachment_url)
                                                    <x-ui.file-button :url="$leave->attachment_url" :path="$leave->attachment" label="Lampiran" title="Lampiran Pengajuan Cuti" />
                                                @endif
                                                <button
                                                    type="button"
                                                    class="btn btn-secondary btn-sm"
                                                    data-drawer-open="leave-detail-drawer"
                                                    data-drawer-fill="{{ json_encode([
                                                        'category' => $leave->display_category,
                                                        'dates' => $leave->date_range . ' (' . $leave->days_count . ' hari)',
                                                        'status' => $leave->status->value,
                                                        'reason' => $leave->reason,
                                                        'special_note' => $leave->special_note ?: '-',
                                                        'admin_note' => $leave->admin_note ?: '-',
                                                        'boss_note' => $leave->boss_note ?: '-',
                                                    ]) }}"
                                                >
                                                    Detail
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <x-ui.pagination :paginator="$leaves" />
                @endif
            </x-ui.card>
        </div>
    @endif

    <x-ui.drawer id="leave-detail-drawer" title="Detail Pengajuan Cuti">
        <div class="space-y-4 text-sm">
            <div>
                <p class="text-xs text-slate-500 dark:text-slate-400">Kategori</p>
                <p class="font-semibold text-slate-900 dark:text-white mt-0.5" data-drawer-field="category">-</p>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Tanggal &amp; Durasi</p>
                    <p class="font-medium text-slate-800 dark:text-slate-200 mt-0.5" data-drawer-field="dates">-</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Status</p>
                    <p class="font-medium text-indigo-600 dark:text-indigo-400 mt-0.5" data-drawer-field="status">-</p>
                </div>
            </div>
            <div>
                <p class="text-xs text-slate-500 dark:text-slate-400">Alasan</p>
                <p class="text-slate-700 dark:text-slate-300 mt-0.5" data-drawer-field="reason">-</p>
            </div>
            <div>
                <p class="text-xs text-slate-500 dark:text-slate-400">Keterangan Khusus</p>
                <p class="text-slate-700 dark:text-slate-300 mt-0.5" data-drawer-field="special_note">-</p>
            </div>
            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 space-y-2">
                <div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Catatan Verifikasi Admin</p>
                    <p class="text-slate-700 dark:text-slate-300 mt-0.5" data-drawer-field="admin_note">-</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Catatan Keputusan Boss</p>
                    <p class="text-slate-700 dark:text-slate-300 mt-0.5" data-drawer-field="boss_note">-</p>
                </div>
            </div>
        </div>
    </x-ui.drawer>
</x-layouts.app>
