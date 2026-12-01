<x-layouts.app title="Rekap Aktivitas">
    <x-ui.page-header
        :title="$isAdminView ? 'Rekap Aktivitas - ' . $employee->name : 'Rekap Aktivitas Saya'"
        subtitle="Daftar progres pekerjaan yang terhubung dengan tugas, alasan perubahan, serta bukti penyelesaian."
    >
        <x-slot:actions>
            <x-ui.month-filter
                :selected="$selectedMonth"
                :export-url="route('exports.activity', $employee)"
                :back-url="$isAdminView ? route('admin.recaps.index') : null"
            />
            @unless ($isAdminView)
                <a href="{{ route('activity.create') }}" class="btn btn-primary btn-sm">
                    <x-ui.icon name="plus" class="w-4 h-4" />
                    Tambah Aktivitas
                </a>
            @endunless
        </x-slot:actions>
    </x-ui.page-header>

    @forelse ($groupedActivities as $month => $items)
        <x-ui.card :title="$month">
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Tugas Terkait</th>
                            <th>Aktivitas &amp; Detail</th>
                            <th>Status</th>
                            <th>Bukti Selesai / Riwayat Edit</th>
                            @unless ($isAdminView)
                                <th class="text-right">Aksi</th>
                            @endunless
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="whitespace-nowrap">{{ $item->formatted_logged_date }}</td>
                                <td class="font-medium text-slate-900">{{ $item->task?->title ?? '-' }}</td>
                                <td class="max-w-sm space-y-1">
                                    <p class="font-semibold text-slate-900">{{ $item->title }}</p>
                                    <p class="text-xs text-slate-600">{{ $item->detail }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $item->start_date->format('d M Y') }} - {{ $item->end_date->format('d M Y') }}</p>
                                </td>
                                <td>
                                    <x-ui.badge :tone="$item->status->badgeTone()">
                                        {{ $item->status->label() }}
                                    </x-ui.badge>
                                </td>
                                <td class="max-w-xs space-y-1 text-xs">
                                    @if ($item->completion_proof)
                                        <p class="text-emerald-700 font-medium">Bukti: {{ $item->completion_proof }}</p>
                                    @endif
                                    @if ($item->proof_file_url)
                                        <a href="{{ $item->proof_file_url }}" target="_blank" class="text-indigo-600 hover:underline inline-block">Lihat Lampiran Bukti</a>
                                    @endif
                                    @if ($item->edit_reason)
                                        <p class="text-amber-700">Alasan Edit: {{ $item->edit_reason }}</p>
                                    @endif
                                    @if (! $item->completion_proof && ! $item->edit_reason)
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                @unless ($isAdminView)
                                    <td class="text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                class="btn btn-secondary btn-sm"
                                                data-modal-open="edit-activity-modal"
                                                data-modal-action="{{ route('activity.update', $item) }}"
                                                data-modal-fill="{{ json_encode(['title' => $item->title, 'detail' => $item->detail, 'edit_reason' => '']) }}"
                                            >
                                                <x-ui.icon name="pencil" class="w-4 h-4" />
                                                Edit
                                            </button>

                                            @unless ($item->isCompleted())
                                                <button
                                                    type="button"
                                                    class="btn btn-success btn-sm"
                                                    data-modal-open="complete-activity-modal"
                                                    data-modal-action="{{ route('activity.complete', $item) }}"
                                                    data-has-task="{{ $item->task_id ? '1' : '0' }}"
                                                    data-modal-fill="{{ json_encode(['completion_proof' => '', 'proof_file' => '', 'complete_task' => true]) }}"
                                                >
                                                    <x-ui.icon name="check" class="w-4 h-4" />
                                                    Selesai
                                                </button>
                                            @endunless
                                        </div>
                                    </td>
                                @endunless
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @empty
        <x-ui.empty-state title="Belum ada catatan aktivitas" description="Aktivitas kerja yang ditambahkan akan muncul di sini." />
    @endforelse

    @unless ($isAdminView)
        <x-ui.modal id="edit-activity-modal" title="Edit Aktivitas & Detail">
            <form method="POST" class="space-y-4">
                @csrf @method('PATCH')
                <x-form.field name="title" label="Judul Aktivitas" required />
                <x-form.field name="detail" label="Detail Pekerjaan" type="textarea" rows="3" required />
                <x-form.field
                    name="edit_reason"
                    label="Alasan Perubahan"
                    type="textarea"
                    rows="2"
                    placeholder="Jelaskan alasan kenapa aktivitas/detail ini diubah..."
                    required
                />
                <div class="flex justify-end gap-2">
                    <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </x-ui.modal>

        <x-ui.modal id="complete-activity-modal" title="Tandai Aktivitas Selesai">
            <form method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf @method('PATCH')
                <x-form.field
                    name="completion_proof"
                    label="Bukti Penyelesaian (Wajib)"
                    type="textarea"
                    rows="3"
                    placeholder="Tuliskan bukti bahwa pekerjaan memang sudah selesai (mis. link PR, hasil output, ringkasan verifikasi)..."
                    required
                />
                <x-form.field
                    name="proof_file"
                    label="Lampiran File / Foto Bukti (Opsional)"
                    type="file"
                    accept=".jpg,.jpeg,.png,.webp,.pdf"
                />
                <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer" data-task-complete-wrap>
                    <input type="checkbox" name="complete_task" value="1" checked class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span>Tandai juga tugas terkait dari Manajer sebagai Selesai</span>
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-success">Selesai &amp; Kirim Bukti</button>
                </div>
            </form>
        </x-ui.modal>
    @endunless
</x-layouts.app>
