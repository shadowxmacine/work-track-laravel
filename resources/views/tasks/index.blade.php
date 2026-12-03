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
                description="Semua tugas Anda telah selesai (tersimpan di Rekap Aktivitas) atau belum ada penugasan baru dari atasan."
                guide-title="Cara Kerja Tugas &amp; Progres Harian"
                guide="1) Tugas aktif dari atasan tampil di tabel ini. 2) Klik Catat Progres untuk mencatat kemajuan harian hari ini via pop-up. 3) Klik Selesai beserta bukti jika pekerjaan tuntas — tugas otomatis pindah &amp; terkunci di Rekap Aktivitas."
            >
                <a href="{{ route('activity.index') }}" class="btn btn-secondary btn-sm">Lihat Rekap Aktivitas</a>
            </x-ui.empty-state>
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
                            @php
                                $progressCount = $task->activities->count();
                                $barWidth = match (true) {
                                    $progressCount >= 4 => 'w-full',
                                    $progressCount === 3 => 'w-3/4',
                                    $progressCount === 2 => 'w-1/2',
                                    $progressCount === 1 => 'w-1/4',
                                    default => 'w-0',
                                };
                                $latestNote = $progressCount > 0
                                    ? 'Progres terakhir (' . $task->activities->first()->formatted_logged_date . '): ' . $task->activities->first()->title
                                    : 'Belum ada progres harian tercatat pada tugas ini.';
                            @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="max-w-sm space-y-1.5">
                                    <p class="font-semibold text-slate-900">{{ $task->title }}</p>
                                    <p class="text-xs text-slate-600">{{ $task->description }}</p>
                                    @if ($task->attachment_url)
                                        <x-ui.file-button :url="$task->attachment_url" :path="$task->attachment" label="Lihat Foto Referensi Tugas" title="Foto Referensi Tugas" />
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">
                                    <p class="font-medium text-slate-900">{{ $task->assigner?->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $task->assigner?->display_job }}</p>
                                </td>
                                <td>
                                    <x-ui.badge :tone="$task->priority->badgeTone()">{{ $task->priority->value }}</x-ui.badge>
                                </td>
                                <td class="whitespace-nowrap text-xs text-slate-600" data-tooltip="Rentang pengerjaan {{ $task->formatted_range }}">
                                    <p>{{ $task->formatted_range }}</p>
                                    <p @class(['text-[11px]', 'text-rose-600 font-semibold' => $task->due_date->isPast(), 'text-slate-400' => ! $task->due_date->isPast()])>
                                        Deadline: {{ $task->due_date->format('d M Y') }}
                                    </p>
                                </td>
                                <td class="max-w-xs">
                                    <div class="space-y-1.5" data-tooltip="{{ $latestNote }}">
                                        <div class="flex items-center gap-2">
                                            <x-ui.badge :tone="$progressCount > 0 ? 'info' : 'neutral'">{{ $progressCount }} Progres</x-ui.badge>
                                            <div class="progress-track">
                                                <div class="progress-fill {{ $barWidth }}"></div>
                                            </div>
                                        </div>
                                        @if ($progressCount > 0)
                                            <p class="text-xs text-slate-600 truncate">Terakhir: {{ $task->activities->first()->title }}</p>
                                        @else
                                            <span class="text-xs text-slate-400 italic">Belum ada catatan</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            class="btn btn-primary btn-sm"
                                            data-tooltip="Tambah catatan progres kerja hari ini"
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
