<x-layouts.app title="Rekap Aktivitas">
    <x-ui.page-header
        :title="$isAdminView ? 'Rekap Aktivitas - ' . $employee->name : 'Rekap Aktivitas & Tugas Tuntas'"
        subtitle="Daftar progres harian dan tugas yang sudah selesai. Aktivitas atau tugas yang tuntas tidak dapat diedit kembali."
    >
        <x-slot:actions>
            <x-ui.month-filter
                :selected="$selectedMonth"
                :export-url="route('exports.activity', $employee)"
                :back-url="$isAdminView ? route('admin.recaps.index') : route('tasks.index')"
            />
        </x-slot:actions>
    </x-ui.page-header>

    @forelse ($groupedActivities as $month => $items)
        <x-ui.card :title="$month">
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal Progres</th>
                            <th>Tugas Terkait</th>
                            <th>Progres &amp; Detail</th>
                            <th>Status</th>
                            <th>Bukti Selesai / Riwayat Edit</th>
                            @unless ($isAdminView)
                                <th class="text-right">Aksi</th>
                            @endunless
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            @php
                                $locked = $item->isCompleted() || ($item->task?->isCompleted() ?? false);
                            @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="whitespace-nowrap">{{ $item->formatted_logged_date }}</td>
                                <td class="font-medium text-slate-900">{{ $item->task?->title ?? '-' }}</td>
                                <td class="max-w-sm space-y-1">
                                    <p class="font-semibold text-slate-900">{{ $item->title }}</p>
                                    <p class="text-xs text-slate-600">{{ $item->detail }}</p>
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
                                        @if ($locked)
                                            <x-ui.badge tone="neutral">Tuntas</x-ui.badge>
                                        @else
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
                                        @endif
                                    </td>
                                @endunless
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @empty
        <x-ui.empty-state title="Belum ada catatan aktivitas" description="Catat progres atau selesaikan tugas di halaman Tugas Manajer untuk melihat riwayatnya di sini." />
    @endforelse

    @unless ($isAdminView)
        <x-ui.modal id="edit-activity-modal" title="Edit Aktivitas & Detail">
            <form method="POST" class="space-y-4">
                @csrf @method('PATCH')
                <x-form.field name="title" label="Judul Progres" required />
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
    @endunless
</x-layouts.app>
