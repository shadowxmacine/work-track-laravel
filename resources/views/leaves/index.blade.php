@use('App\Enums\LeaveType')

@php
    $user = auth()->user();
    $isDirector = $user->isDirector();
    $annualDetails = LeaveType::ANNUAL_DETAILS;
    $specialDetails = LeaveType::detailOptionsFor(LeaveType::Special, $user->gender);
@endphp

<x-layouts.app :title="$isDirector ? 'Izin & Pemberitahuan Cuti Direksi' : 'Pengajuan Cuti'">
    <x-ui.page-header
        :title="$isDirector ? 'Izin &amp; Pemberitahuan Cuti Direksi' : 'Pengajuan Cuti Karyawan'"
        :subtitle="$isDirector ? 'Direksi tidak dibatasi penguncian hari cuti seperti staf, cukup kirim pemberitahuan resmi kepada Owner.' : 'Pilih jenis cuti. Pengajuan akan diperiksa Manajer / HRD lalu diteruskan ke Direksi / Owner.'"
    />

    @if ($user->attendance_locked_reason && ! $isDirector)
        <div class="alert-banner alert-danger">
            <div class="flex items-center gap-2.5">
                <x-ui.icon name="lock" class="w-5 h-5 shrink-0" />
                <span>{{ $user->attendance_locked_reason }}</span>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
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

                <div class="form-group hidden rounded-xl border border-indigo-200 bg-indigo-50/60 p-3.5" data-leave-annual-box>
                    <label for="leave_detail_annual" class="form-label">Keterangan Cuti Tahunan / Hari Raya</label>
                    <select id="leave_detail_annual" name="leave_detail" class="form-control" data-leave-annual-select>
                        <option value="">-- Pilih Keterangan Hari Raya / Reguler --</option>
                        @foreach ($annualDetails as $val => $label)
                            <option value="{{ $val }}" @selected(old('leave_detail') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-indigo-700 mt-1.5">
                        Cuti Hari Raya (Lebaran, Imlek, Natal, Waisak, Nyepi) masing-masing maksimal 7 hari. Jika &gt; 7 hari, absensi Level 1–5 terkunci hingga dikonfirmasi Manajer.
                    </p>
                </div>

                <div class="hidden rounded-xl border border-amber-200 bg-amber-50/70 p-3 text-xs text-amber-900" data-leave-sick-notice>
                    Izin Sakit berlaku maksimal <strong>7 hari</strong>. Untuk pemulihan operasi atau sakit jangka panjang (&plusmn; 2 bulan), pilih <strong>Cuti Khusus &rarr; Sakit Berkepanjangan</strong>.
                </div>

                <div class="hidden space-y-3 rounded-xl border border-violet-200 bg-violet-50/60 p-3.5" data-leave-special-box>
                    <div class="form-group">
                        <label for="leave_detail_special" class="form-label">Kategori Cuti Khusus</label>
                        <select id="leave_detail_special" name="leave_detail" class="form-control" data-leave-special-select>
                            <option value="">-- Pilih Kategori Khusus --</option>
                            @foreach ($specialDetails as $val => $label)
                                <option value="{{ $val }}" @selected(old('leave_detail') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @if (! $user->isFemale())
                            <p class="text-[11px] text-slate-500 mt-1">Catatan: Opsi Cuti Melahirkan hanya tampil untuk akun perempuan.</p>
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

                <div class="hidden rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800" data-leave-limit-warning>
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
                                <th>Alasan</th>
                                <th>Status</th>
                                <th>Catatan Admin / Boss</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($leaves as $leave)
                                <tr>
                                    <td class="whitespace-nowrap">
                                        <p class="font-semibold text-slate-900">{{ $leave->display_category }}</p>
                                        <p class="text-xs text-slate-500">{{ $leave->date_range }}</p>
                                        @if ($leave->exceeds_limit)
                                            <x-ui.badge tone="warning">Melebihi Batas Hari</x-ui.badge>
                                        @endif
                                        @if ($leave->is_director_notice)
                                            <x-ui.badge tone="purple">Pemberitahuan Direksi</x-ui.badge>
                                        @endif
                                    </td>
                                    <td>{{ $leave->days_count }} Hari</td>
                                    <td class="max-w-xs text-xs space-y-1">
                                        <p>{{ $leave->reason }}</p>
                                        @if ($leave->special_note)
                                            <p class="text-indigo-700 font-medium">Ket. Khusus: {{ $leave->special_note }}</p>
                                        @endif
                                        @if ($leave->attachment_url)
                                            <x-ui.file-button :url="$leave->attachment_url" :path="$leave->attachment" label="Lihat Lampiran" title="Lampiran Pengajuan Cuti" />
                                        @endif
                                    </td>
                                    <td>
                                        <x-ui.leave-stepper :leave="$leave" />
                                    </td>
                                    <td class="text-xs space-y-1 max-w-xs">
                                        @if ($leave->admin_note)
                                            <p><span class="font-semibold">Admin:</span> {{ $leave->admin_note }}</p>
                                        @endif
                                        @if ($leave->boss_note)
                                            <p><span class="font-semibold">Boss:</span> {{ $leave->boss_note }}</p>
                                        @endif
                                        @if (! $leave->admin_note && ! $leave->boss_note)
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    </div>
</x-layouts.app>
