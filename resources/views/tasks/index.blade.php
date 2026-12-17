<x-layouts.app title="Tugas dari Manajer">
    <x-ui.page-header
        title="Daftar Tugas Aktif dari Atasan"
        subtitle="Pantau tugas yang sedang berjalan, catat progres harian via pop-up, atau tandai Selesai dengan bukti."
    >
        <x-slot:actions>
            <div class="segmented-tabs">
                <a href="{{ route('tasks.index', ['view' => 'table']) }}" @class(['segmented-tab', 'segmented-tab-active' => ($viewMode ?? 'table') === 'table'])>
                    <x-ui.icon name="table" class="w-3.5 h-3.5" />
                    Tabel
                </a>
                <a href="{{ route('tasks.index', ['view' => 'kanban']) }}" @class(['segmented-tab', 'segmented-tab-active' => ($viewMode ?? 'table') === 'kanban'])>
                    <x-ui.icon name="kanban" class="w-3.5 h-3.5" />
                    Kanban
                </a>
            </div>
            <a href="{{ route('activity.index') }}" class="btn btn-secondary">Rekap Aktivitas</a>
        </x-slot:actions>
    </x-ui.page-header>

    @if (($viewMode ?? 'table') === 'kanban')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
            <div class="kanban-col">
                <div class="flex items-center justify-between px-1 pb-1">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">Dalam Proses</h3>
                    <x-ui.badge tone="info">{{ $tasks->count() }}</x-ui.badge>
                </div>
                @forelse ($tasks as $task)
                    <div class="kanban-card">
                        <div class="flex items-center justify-between gap-2">
                            <x-ui.badge :tone="$task->priority->badgeTone()">{{ $task->priority->value }}</x-ui.badge>
                            <span class="text-[11px] text-slate-400">Deadline {{ $task->due_date->format('d M Y') }}</span>
                        </div>
                        <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $task->title }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2">{{ $task->description }}</p>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <button type="button" class="btn btn-secondary btn-sm" data-drawer-open="my-task-drawer-{{ $task->id }}">Detail</button>
                            <div class="inline-flex gap-1.5">
                                <button
                                    type="button"
                                    class="btn btn-primary btn-sm"
                                    data-modal-open="progress-modal"
                                    data-task-label="{{ $task->title }}"
                                    data-modal-fill="{{ json_encode(['task_id' => $task->id, 'title' => '', 'detail' => '']) }}"
                                >
                                    Progres
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-soft-success btn-sm"
                                    data-modal-open="complete-task-modal"
                                    data-task-label="{{ $task->title }}"
                                    data-modal-action="{{ route('tasks.complete', $task) }}"
                                    data-modal-fill="{{ json_encode(['completion_proof' => '', 'proof_file' => '']) }}"
                                >
                                    Selesai
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 text-center py-6">Tidak ada tugas aktif.</p>
                @endforelse
            </div>

            <div class="kanban-col">
                <div class="flex items-center justify-between px-1 pb-1">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">Selesai Terbaru</h3>
                    <x-ui.badge tone="success">{{ ($completedTasks ?? collect())->count() }}</x-ui.badge>
                </div>
                @forelse ($completedTasks ?? collect() as $done)
                    <div class="kanban-card">
                        <div class="flex items-center justify-between gap-2">
                            <x-ui.badge tone="success">Selesai</x-ui.badge>
                            <span class="text-[11px] text-slate-400">{{ $done->completed_at?->format('d M Y') }}</span>
                        </div>
                        <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $done->title }}</p>
                        @if ($done->completion_proof)
                            <p class="text-xs text-emerald-700 dark:text-emerald-300 line-clamp-2">Bukti: {{ $done->completion_proof }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-slate-400 text-center py-6">Belum ada tugas selesai.</p>
                @endforelse
            </div>
        </div>
    @else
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
                                <th>Tugas</th>
                                <th>Pemberi Tugas</th>
                                <th>Prioritas</th>
                                <th>Deadline</th>
                                <th>Progres</th>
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
                                @endphp
                                <tr>
                                    <td class="max-w-xs">
                                        <p class="font-semibold text-slate-900 dark:text-white truncate">{{ $task->title }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ $task->description }}</p>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <p class="font-medium text-slate-900 dark:text-white">{{ $task->assigner?->name }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $task->assigner?->display_job }}</p>
                                    </td>
                                    <td>
                                        <x-ui.badge :tone="$task->priority->badgeTone()">{{ $task->priority->value }}</x-ui.badge>
                                    </td>
                                    <td class="whitespace-nowrap text-xs">
                                        <p @class(['font-semibold text-rose-600 dark:text-rose-400' => $task->due_date->isPast(), 'text-slate-600 dark:text-slate-300' => ! $task->due_date->isPast()])>
                                            {{ $task->due_date->format('d M Y') }}
                                        </p>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <x-ui.badge :tone="$progressCount > 0 ? 'info' : 'neutral'">{{ $progressCount }}</x-ui.badge>
                                            <div class="progress-track">
                                                <div class="progress-fill {{ $barWidth }}"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" class="btn btn-secondary btn-sm" data-drawer-open="my-task-drawer-{{ $task->id }}">
                                                Detail
                                            </button>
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
                                                <x-ui.icon name="plus" class="w-3.5 h-3.5" />
                                                Catat Progres
                                            </button>

                                            <button
                                                type="button"
                                                class="btn btn-soft-success btn-sm"
                                                data-modal-open="complete-task-modal"
                                                data-task-label="{{ $task->title }}"
                                                data-modal-action="{{ route('tasks.complete', $task) }}"
                                                data-modal-fill="{{ json_encode(['completion_proof' => '', 'proof_file' => '']) }}"
                                            >
                                                <x-ui.icon name="check" class="w-3.5 h-3.5" />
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
    @endif

    @foreach ($tasks as $task)
        <x-ui.drawer :id="'my-task-drawer-' . $task->id" :title="$task->title">
            <div class="space-y-4 text-xs">
                <div class="flex items-center gap-2">
                    <x-ui.badge :tone="$task->priority->badgeTone()">{{ $task->priority->value }}</x-ui.badge>
                    <x-ui.badge tone="info">{{ $task->formatted_range }}</x-ui.badge>
                </div>
                <div class="rounded-lg border border-slate-200 dark:border-slate-800 p-3.5 space-y-2">
                    <p class="font-semibold text-slate-900 dark:text-white">Deskripsi / Instruksi Tugas</p>
                    <p class="text-slate-600 dark:text-slate-300 leading-relaxed whitespace-pre-line">{{ $task->description }}</p>
                    @if ($task->attachment_url)
                        <x-ui.file-button :url="$task->attachment_url" :path="$task->attachment" label="Lihat Foto Referensi Tugas" title="Foto Referensi Tugas" />
                    @endif
                </div>
                <div class="space-y-2">
                    <p class="font-semibold uppercase tracking-wider text-slate-400 text-[11px]">Riwayat Progres ({{ $task->activities->count() }})</p>
                    @forelse ($task->activities as $act)
                        <div class="rounded-lg bg-slate-50 dark:bg-slate-900/60 p-3 space-y-1">
                            <div class="flex justify-between gap-2">
                                <span class="font-semibold text-slate-900 dark:text-white">{{ $act->title }}</span>
                                <span class="text-slate-400">{{ $act->formatted_logged_date }}</span>
                            </div>
                            <p class="text-slate-600 dark:text-slate-300">{{ $act->detail }}</p>
                        </div>
                    @empty
                        <p class="text-slate-400 italic">Belum ada catatan progres harian.</p>
                    @endforelse
                </div>
            </div>
        </x-ui.drawer>
    @endforeach

    <x-ui.modal id="progress-modal" title="Catat Progres Tugas Hari Ini">
        <form method="POST" action="{{ route('activity.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="task_id" value="">

            <div class="rounded-lg bg-indigo-50 dark:bg-indigo-500/15 border border-indigo-200 dark:border-indigo-500/30 px-3.5 py-2.5 text-xs text-indigo-800 dark:text-indigo-200">
                Tugas: <strong data-task-label>-</strong> &bull; Dicatat untuk hari ini ({{ now()->locale('id')->translatedFormat('d M Y') }})
            </div>

            <x-form.field name="title" label="Judul Progres Hari Ini" placeholder="Contoh: Membuat endpoint & validasi data" required />
            <x-form.field name="detail" label="Catatan Progres Pekerjaan Hari Ini" type="textarea" rows="4" placeholder="Uraikan apa saja yang sudah dikerjakan hari ini..." required />

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Progres</button>
            </div>
        </form>
    </x-ui.modal>

    <x-ui.modal id="complete-task-modal" title="Selesaikan Tugas dengan Bukti">
        <form method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf @method('PATCH')

            <div class="rounded-lg bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200 dark:border-emerald-500/30 px-3.5 py-2.5 text-xs text-emerald-800 dark:text-emerald-200">
                Tugas: <strong data-task-label>-</strong>. Setelah selesai, tugas otomatis dipindahkan ke Rekap Aktivitas dan terkunci.
            </div>

            <x-form.field name="completion_proof" label="Bukti Penyelesaian (Wajib)" type="textarea" rows="3" placeholder="Tuliskan ringkasan bukti tugas tuntas..." required />
            <x-form.field name="proof_file" label="Lampiran File / Foto Bukti (Opsional)" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" />

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-success">Selesai &amp; Kirim Bukti</button>
            </div>
        </form>
    </x-ui.modal>
</x-layouts.app>
