@use('App\Enums\LeaveStatus')

<x-layouts.app title="Persetujuan Cuti Boss">
    <x-ui.page-header
        title="Cek &amp; Persetujuan Izin Cuti (Boss)"
        subtitle="Tinjau pengajuan cuti staf yang telah divalidasi serta pemberitahuan cuti Direksi."
    />

    <x-ui.card>
        @if ($leaves->isEmpty())
            <x-ui.empty-state title="Belum ada pengajuan cuti" description="Daftar izin cuti karyawan akan tampil di sini untuk Anda cek." />
        @else
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Pemohon</th>
                            <th>Jenis &amp; Tanggal</th>
                            <th>Alasan &amp; Keterangan</th>
                            <th>Validasi / Jalur</th>
                            <th>Status</th>
                            <th class="text-right">Keputusan Boss</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($leaves as $leave)
                            @php
                                $canAct = $leave->status === LeaveStatus::PendingBoss
                                    && auth()->id() !== $leave->user_id
                                    && (! $leave->is_director_notice || auth()->user()->isOwner());
                            @endphp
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
                                    <p class="font-medium text-slate-900">{{ $leave->display_category }}</p>
                                    <p class="text-xs text-slate-500">{{ $leave->date_range }} ({{ $leave->days_count }} hari)</p>
                                    @if ($leave->exceeds_limit)
                                        <x-ui.badge tone="warning">Melebihi Batas Hari</x-ui.badge>
                                    @endif
                                </td>
                                <td class="max-w-xs text-xs space-y-1">
                                    <p>{{ $leave->reason }}</p>
                                    @if ($leave->special_note)
                                        <p class="text-indigo-700 font-medium">Ket. Khusus: {{ $leave->special_note }}</p>
                                    @endif
                                    @if ($leave->attachment_url)
                                        <x-ui.file-button :url="$leave->attachment_url" :path="$leave->attachment" label="Lihat Lampiran" title="Lampiran Pengajuan Cuti" />
                                    @endif
                                </td>
                                <td class="text-xs max-w-xs">
                                    @if ($leave->is_director_notice)
                                        <span class="text-violet-700 font-semibold">Pemberitahuan Direksi (Wajib Info ke Owner)</span>
                                    @elseif ($leave->verifier)
                                        <p class="font-medium text-slate-700">{{ $leave->verifier->name }}</p>
                                        <p class="text-slate-500">{{ $leave->admin_note ?: 'Dinyatakan valid' }}</p>
                                    @elseif ($leave->status === LeaveStatus::PendingBoss)
                                        <span class="text-indigo-600 font-medium">Langsung ke Direksi / Owner (Level 5)</span>
                                    @else
                                        <span class="text-slate-400">Menunggu cek Admin</span>
                                    @endif
                                </td>
                                <td>
                                    <x-ui.leave-stepper :leave="$leave" />
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    @if ($canAct)
                                        <div class="inline-flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                class="btn btn-success btn-sm"
                                                data-modal-open="boss-leave-modal"
                                                data-modal-title="{{ $leave->is_director_notice ? 'Catat Pemberitahuan Direksi' : 'Setujui Izin Cuti' }}"
                                                data-modal-action="{{ route('boss.leaves.decide', $leave) }}"
                                                data-modal-fill="{{ json_encode(['decision' => 'approve', 'note' => '']) }}"
                                            >
                                                <x-ui.icon name="check" class="w-4 h-4" />
                                                {{ $leave->is_director_notice ? 'Diketahui / Setujui' : 'Izinkan' }}
                                            </button>
                                            @unless ($leave->is_director_notice)
                                                <button
                                                    type="button"
                                                    class="btn btn-danger btn-sm"
                                                    data-modal-open="boss-leave-modal"
                                                    data-modal-title="Tolak Izin Cuti"
                                                    data-modal-action="{{ route('boss.leaves.decide', $leave) }}"
                                                    data-modal-fill="{{ json_encode(['decision' => 'reject', 'note' => '']) }}"
                                                >
                                                    <x-ui.icon name="x" class="w-4 h-4" />
                                                    Tolak
                                                </button>
                                            @endunless
                                        </div>
                                    @elseif ($leave->status === LeaveStatus::PendingBoss && $leave->is_director_notice)
                                        <span class="text-xs text-slate-400">Khusus Owner</span>
                                    @else
                                        <span class="text-xs text-slate-400">{{ $leave->boss_note ?: '-' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <x-ui.modal id="boss-leave-modal" title="Keputusan Izin Cuti">
        <form method="POST" class="space-y-4">
            @csrf @method('PATCH')
            <input type="hidden" name="decision" value="approve">
            <x-form.field
                name="note"
                label="Catatan Boss"
                type="textarea"
                rows="3"
                placeholder="Catatan persetujuan atau alasan penolakan (wajib jika menolak)..."
            />
            <div class="flex justify-end gap-2">
                <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Keputusan</button>
            </div>
        </form>
    </x-ui.modal>
</x-layouts.app>
