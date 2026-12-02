<x-layouts.app title="Tugas dari Manajer">
    <x-ui.page-header
        title="Daftar Tugas Aktif dari Manajer"
        subtitle="Daftar tugas yang sedang berjalan. Catat progres harian melalui pop-up atau tandai Selesai jika sudah tuntas."
    >
        <x-slot:actions>
            <a href="{{ route('activity.index') }}" class="btn btn-secondary">Lihat Rekap Aktivitas &amp; Tugas Tuntas</a>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        @if ($tasks->isEmpty())
            <x-ui.empty-state
                title="Tidak ada tugas aktif"
                description="Semua tugas Anda telah selesai (tersimpan di Rekap Aktivitas) atau belum ada penugasan baru dari Manajer."
            />
        @else
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tugas &amp; Deskripsi</th>
                            <th>Pemberi Tugas</th>
                            <th>Prioritas</th>
                            <th>Tenggat / Deadline</th>
                            <th>Progres Tercatat</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tasks as $task)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="max-w-sm space-y-1">
                                    <p class="font-semibold text-slate-900">{{ $task->title }}</p>
                                    <p class="text-xs text-slate-600">{{ $task->description }}</p>
                                    @if ($task->attachment_url)
                                        <a href="{{ $task->attachment_url }}" target="_blank" class="text-xs text-indigo-600 hover:underline inline-block">Lihat Foto Referensi Tugas</a>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">
                                    <p class="font-medium text-slate-900">{{ $task->assigner?->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $task->assigner?->display_job }}</p>
                                </td>
                                <td>
                                    <x-ui.badge :tone="$task->priority->badgeTone()">{{ $task->priority->value }}</x-ui.badge>
                                </td>
                                <td class="whitespace-nowrap text-xs text-slate-600">{{ $task->formatted_range }}</td>
                                <td class="max-w-xs">
                                    @if ($task->activities->isEmpty())
                                        <span class="text-xs text-slate-400 italic">Belum ada catatan</span>
                                    @else
                                        <div class="space-y-1">
                                            <x-ui.badge tone="info">{{ $task->activities->count() }} Progres</x-ui.badge>
                                            <p class="text-xs text-slate-600 truncate">Terakhir: {{ $task->activities->first()->title }}</p>
                                        </div>
                                    @endif
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            class="btn btn-primary btn-sm"
                                            data-modal-open="progress-modal"
                                            data-task-label="{{ $task->title }}"
                                            data-modal-fill="{{ json_encode([
                                                'task_id' => $task->id,
                                                'title' => '',
                                                'detail' => '',
                                            ]) }}"
                                        >
                                            <x-ui.icon name="plus" class="w-4 h-4" />
                                            Catat Progres
                                        </button>

                                        <button
                                            type="button"
                                            class="btn btn-success btn-sm"
                                            data-modal-open="complete-task-modal"
                                            data-task-label="{{ $task->title }}"
                                            data-modal-action="{{ route('tasks.complete', $task) }}"
                                            data-modal-fill="{{ json_encode(['completion_proof' => '', 'proof_file' => '']) }}"
                                        >
                                            <x-ui.icon name="check" class="w-4 h-4" />
                                            Selesai
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <x-ui.modal id="progress-modal" title="Catat Progres Tugas Hari Ini">
        <form method="POST" action="{{ route('activity.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="task_id" value="">

            <div class="rounded-xl bg-indigo-50 border border-indigo-200 px-3.5 py-2.5 text-xs text-indigo-800">
                Tugas: <strong data-task-label>-</strong> &bull; Dicatat untuk hari ini ({{ now()->locale('id')->translatedFormat('d M Y') }}) &bull; Status: <strong>Dalam Proses</strong>
            </div>

            <x-form.field
                name="title"
                label="Judul Progres Hari Ini"
                placeholder="Contoh: Membuat endpoint & validasi data"
                required
            />

            <x-form.field
                name="detail"
                label="Catatan Progres Pekerjaan Hari Ini"
                type="textarea"
                rows="4"
                placeholder="Uraikan apa saja yang sudah dikerjakan hari ini pada tugas tersebut..."
                required
            />

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Progres Hari Ini</button>
            </div>
        </form>
    </x-ui.modal>

    <x-ui.modal id="complete-task-modal" title="Selesaikan Tugas dengan Bukti">
        <form method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf @method('PATCH')

            <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs text-emerald-800">
                Tugas: <strong data-task-label>-</strong>. Setelah selesai, tugas otomatis dipindahkan ke Rekap Aktivitas dan tidak dapat diedit lagi.
            </div>

            <x-form.field
                name="completion_proof"
                label="Bukti Penyelesaian (Wajib)"
                type="textarea"
                rows="3"
                placeholder="Tuliskan bukti nyata tugas sudah tuntas (link hasil, catatan verifikasi, ringkasan output)..."
                required
            />

            <x-form.field
                name="proof_file"
                label="Lampiran File / Foto Bukti (Opsional)"
                type="file"
                accept=".jpg,.jpeg,.png,.webp,.pdf"
            />

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-success">Selesai &amp; Kirim Bukti</button>
            </div>
        </form>
    </x-ui.modal>
</x-layouts.app>
