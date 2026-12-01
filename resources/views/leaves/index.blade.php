@use('App\Enums\LeaveType')

<x-layouts.app title="Pengajuan Cuti">
    <x-ui.page-header
        title="Pengajuan Cuti Karyawan"
        subtitle="Ajukan permohonan cuti. Pengajuan akan diperiksa Admin terlebih dahulu lalu diteruskan ke Boss untuk persetujuan."
    />

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <x-ui.card title="Formulir Ajukan Cuti" class="lg:col-span-1">
            <form method="POST" action="{{ route('leaves.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <x-form.field
                    name="leave_type"
                    label="Jenis Cuti"
                    type="select"
                    placeholder="-- Pilih Jenis Cuti --"
                    :options="LeaveType::options()"
                    required
                />

                <div class="grid grid-cols-2 gap-3">
                    <x-form.field name="start_date" label="Tanggal Mulai" type="date" :value="today()->toDateString()" required />
                    <x-form.field name="end_date" label="Tanggal Selesai" type="date" :value="today()->toDateString()" required />
                </div>

                <x-form.field
                    name="reason"
                    label="Alasan Cuti"
                    type="textarea"
                    rows="3"
                    placeholder="Jelaskan alasan pengajuan cuti dengan jelas..."
                    required
                />

                <x-form.field
                    name="attachment"
                    label="Lampiran Pendukung (Opsional)"
                    type="file"
                    accept=".jpg,.jpeg,.png,.webp,.pdf"
                />

                <button type="submit" class="btn btn-primary w-full">Kirim Pengajuan Cuti</button>
            </form>
        </x-ui.card>

        <x-ui.card title="Riwayat Pengajuan Cuti Saya" class="lg:col-span-2">
            @if ($leaves->isEmpty())
                <x-ui.empty-state title="Belum ada pengajuan cuti" description="Pengajuan cuti yang Anda kirim akan tampil beserta status verifikasinya." />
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
                                        <p class="font-semibold text-slate-900">{{ $leave->leave_type->value }}</p>
                                        <p class="text-xs text-slate-500">{{ $leave->date_range }}</p>
                                    </td>
                                    <td>{{ $leave->days_count }} Hari</td>
                                    <td class="max-w-xs text-xs">
                                        <p>{{ $leave->reason }}</p>
                                        @if ($leave->attachment_url)
                                            <a href="{{ $leave->attachment_url }}" target="_blank" class="text-indigo-600 hover:underline">Lihat Lampiran</a>
                                        @endif
                                    </td>
                                    <td>
                                        <x-ui.badge :tone="$leave->status->badgeTone()">{{ $leave->status->label() }}</x-ui.badge>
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
