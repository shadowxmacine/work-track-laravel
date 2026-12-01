@use('App\Enums\LeaveStatus')

<x-layouts.app title="Verifikasi Cuti">
    <x-ui.page-header
        title="Verifikasi Pengajuan Cuti Karyawan"
        subtitle="Periksa validitas cuti karyawan. Pengajuan yang dinyatakan valid akan diteruskan ke Boss untuk keputusan akhir."
    />

    <x-ui.card>
        @if ($leaves->isEmpty())
            <x-ui.empty-state title="Belum ada pengajuan cuti" description="Pengajuan cuti dari karyawan akan muncul di sini untuk diverifikasi." />
        @else
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Karyawan</th>
                            <th>Jenis &amp; Tanggal</th>
                            <th>Alasan &amp; Lampiran</th>
                            <th>Status</th>
                            <th>Catatan</th>
                            <th class="text-right">Aksi Admin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($leaves as $leave)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <x-ui.avatar :user="$leave->user" />
                                        <div>
                                            <p class="font-medium text-slate-900">{{ $leave->user->name }}</p>
                                            <p class="text-xs text-slate-500">{{ $leave->user->display_job }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap">
                                    <p class="font-medium text-slate-900">{{ $leave->leave_type->value }}</p>
                                    <p class="text-xs text-slate-500">{{ $leave->date_range }} ({{ $leave->days_count }} hari)</p>
                                </td>
                                <td class="max-w-xs text-xs space-y-1">
                                    <p>{{ $leave->reason }}</p>
                                    @if ($leave->attachment_url)
                                        <a href="{{ $leave->attachment_url }}" target="_blank" class="text-indigo-600 hover:underline inline-block">Buka Lampiran</a>
                                    @endif
                                </td>
                                <td>
                                    <x-ui.badge :tone="$leave->status->badgeTone()">{{ $leave->status->label() }}</x-ui.badge>
                                </td>
                                <td class="text-xs max-w-xs">
                                    {{ $leave->admin_note ?: ($leave->boss_note ?: '-') }}
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    @if ($leave->status === LeaveStatus::PendingAdmin)
                                        <div class="inline-flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                class="btn btn-success btn-sm"
                                                data-modal-open="review-leave-modal"
                                                data-modal-title="Valid &amp; Teruskan ke Boss"
                                                data-modal-action="{{ route('admin.leaves.verify', $leave) }}"
                                                data-modal-fill="{{ json_encode(['decision' => 'approve', 'note' => '']) }}"
                                            >
                                                <x-ui.icon name="check" class="w-4 h-4" />
                                                Valid (Teruskan)
                                            </button>
                                            <button
                                                type="button"
                                                class="btn btn-danger btn-sm"
                                                data-modal-open="review-leave-modal"
                                                data-modal-title="Tolak Pengajuan Cuti"
                                                data-modal-action="{{ route('admin.leaves.verify', $leave) }}"
                                                data-modal-fill="{{ json_encode(['decision' => 'reject', 'note' => '']) }}"
                                            >
                                                <x-ui.icon name="x" class="w-4 h-4" />
                                                Tolak
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400">Sudah diproses</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <x-ui.modal id="review-leave-modal" title="Verifikasi Cuti">
        <form method="POST" class="space-y-4">
            @csrf @method('PATCH')
            <input type="hidden" name="decision" value="approve">
            <x-form.field
                name="note"
                label="Catatan Verifikasi Admin"
                type="textarea"
                rows="3"
                placeholder="Catatan validasi untuk Boss atau alasan penolakan (wajib diisi jika menolak)..."
            />
            <div class="flex justify-end gap-2">
                <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary">Kirim Keputusan</button>
            </div>
        </form>
    </x-ui.modal>
</x-layouts.app>
