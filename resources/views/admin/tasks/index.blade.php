@use('App\Enums\ActivityStatus')
@use('App\Enums\TaskPriority')

@php
    $isGeneralManager = auth()->user()->isGeneralManager();
    $pageTitle = $readOnly
        ? 'Pantau Tugas & Progres Semua Bidang'
        : ($isGeneralManager ? 'Beri & Pantau Tugas Lintas Divisi' : 'Beri & Pantau Tugas Bidang ' . auth()->user()->division_name);
    $pageSubtitle = $readOnly
        ? 'Monitoring seluruh tugas lintas bidang beserta status, prioritas, dan bukti penyelesaian.'
        : ($isGeneralManager ? 'Berikan tugas lintas bidang divisi untuk Level 1–4.' : 'Berikan dan pantau tugas karyawan bidang Anda.');
@endphp

<x-layouts.app :title="$readOnly ? 'Pantau Tugas Tim' : 'Beri & Pantau Tugas Karyawan'">
    <x-ui.page-header :title="$pageTitle" :subtitle="$pageSubtitle">
        <x-slot:actions>
            <div class="segmented-tabs">
                <a href="{{ request()->fullUrlWithQuery(['view' => 'table']) }}" @class(['segmented-tab', 'segmented-tab-active' => ($viewMode ?? 'table') === 'table'])>
                    <x-ui.icon name="table" class="w-3.5 h-3.5" />
                    Tabel
                </a>
                <a href="{{ request()->fullUrlWithQuery(['view' => 'kanban']) }}" @class(['segmented-tab', 'segmented-tab-active' => ($viewMode ?? 'table') === 'kanban'])>
                    <x-ui.icon name="kanban" class="w-3.5 h-3.5" />
                    Kanban
                </a>
            </div>
            @unless ($readOnly)
                <button type="button" class="btn btn-primary" data-modal-open="assign-task-modal">
                    <x-ui.icon name="plus" class="w-4 h-4" />
                    Beri Tugas Baru
                </button>
            @endunless
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        @php
            $employeeOptions = $employees->mapWithKeys(fn ($e) => [$e->id => "{$e->name} ({$e->display_job})"])->all();
        @endphp

        <form method="GET" class="filter-bar">
            <input type="hidden" name="view" value="{{ $viewMode ?? 'table' }}">
            <x-ui.search-input placeholder="Cari judul tugas atau penerima..." data-table-search="tasks-table" />

            @if ($divisions->isNotEmpty())
                <select name="division_id" class="form-control !w-auto min-w-48" data-auto-submit>
                    <option value="">Semua Bidang Divisi</option>
                    @foreach ($divisions as $div)
                        <option value="{{ $div->id }}" @selected((int) $selectedDivisionId === (int) $div->id)>{{ $div->name }}</option>
                    @endforeach
                </select>
            @endif

            <select name="employee_id" class="form-control !w-auto min-w-48" data-auto-submit>
                <option value="">{{ $readOnly ? 'Semua Karyawan' : 'Semua Karyawan (Aktif)' }}</option>
                @foreach ($employeeOptions as $id => $label)
                    <option value="{{ $id }}" @selected((int) $selectedEmployeeId === (int) $id)>{{ $label }}</option>
                @endforeach
            </select>

            <select name="status" class="form-control !w-auto min-w-40" data-auto-submit>
                @if ($readOnly)
                    <option value="">Semua Status</option>
                @else
                    <option value="">Otomatis</option>
                    <option value="all" @selected($selectedStatus === 'all')>Semua Status</option>
                @endif
                @foreach (ActivityStatus::options() as $val => $label)
                    <option value="{{ $val }}" @selected($selectedStatus === $val)>{{ $label }}</option>
                @endforeach
            </select>

            <select name="priority" class="form-control !w-auto min-w-36" data-auto-submit>
                <option value="">Semua Prioritas</option>
                @foreach (TaskPriority::options() as $val => $label)
                    <option value="{{ $val }}" @selected($selectedPriority === $val)>{{ $label }}</option>
                @endforeach
            </select>

            @if ($selectedEmployeeId || $selectedDivisionId || $selectedStatus || $selectedPriority)
                <a href="{{ url()->current() }}" class="btn btn-secondary btn-sm">Reset</a>
            @endif
        </form>

        @if ($tasks->isEmpty())
            <x-ui.empty-state
                title="Tidak ada tugas"
                description="Belum ada tugas yang sesuai dengan filter saat ini."
                guide-title="Alur Penugasan &amp; Monitoring Tugas"
                guide="Filter dropdown berubah otomatis tanpa tombol Filter. Saat tidak memilih karyawan, hanya tugas yang masih Dalam Proses yang ditampilkan agar daftar tetap ringkas."
            >
                @unless ($readOnly)
                    <button type="button" class="btn btn-primary btn-sm" data-modal-open="assign-task-modal">Beri Tugas Baru</button>
                @endunless
            </x-ui.empty-state>
        @elseif (($viewMode ?? 'table') === 'kanban')
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
                @foreach ([['status' => ActivityStatus::Process, 'label' => 'Dalam Proses', 'tone' => 'info'], ['status' => ActivityStatus::Completed, 'label' => 'Selesai', 'tone' => 'success']] as $col)
                    @php
                        $colItems = $tasks->getCollection()->where('status', $col['status']);
                    @endphp
                    <div class="kanban-col">
                        <div class="flex items-center justify-between px-1 pb-1">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">{{ $col['label'] }}</h3>
                            <x-ui.badge :tone="$col['tone']">{{ $colItems->count() }}</x-ui.badge>
                        </div>
                        @forelse ($colItems as $task)
                            <div class="kanban-card">
                                <div class="flex items-center justify-between gap-2">
                                    <x-ui.badge :tone="$task->priority->badgeTone()">{{ $task->priority->value }}</x-ui.badge>
                                    <span class="text-[11px] text-slate-400">{{ $task->due_date->format('d M Y') }}</span>
                                </div>
                                <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $task->title }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $task->user->name }} &bull; {{ $task->user->division_name }}</p>
                                <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                                    <button type="button" class="btn btn-secondary btn-sm" data-drawer-open="admin-task-drawer-{{ $task->id }}">Detail</button>
                                    @unless ($readOnly)
                                        <form method="POST" action="{{ route('admin.tasks.toggle', $task) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="btn btn-ghost btn-sm">{{ $task->isCompleted() ? 'Buka Kembali' : 'Tandai Selesai' }}</button>
                                        </form>
                                    @endunless
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 text-center py-6">Kosong</p>
                        @endforelse
                    </div>
                @endforeach
            </div>
            <x-ui.pagination :paginator="$tasks" />
        @else
            <div class="table-container">
                <table id="tasks-table" class="data-table">
                    <thead>
                        <tr>
                            <th>Tugas</th>
                            <th>Penerima</th>
                            <th>Prioritas</th>
                            <th>Deadline</th>
                            <th>Status</th>
                            <th>Progres</th>
                            <th class="text-right">Aksi / Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tasks as $task)
                            @php
                                $progressCount = $task->activities->count();
                                $barWidth = $task->isCompleted()
                                    ? 'w-full'
                                    : match (true) {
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
                                    <p class="font-medium text-slate-900 dark:text-white">{{ $task->user->name }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $readOnly ? $task->user->division_name : $task->user->display_job }}</p>
                                </td>
                                <td>
                                    <x-ui.badge :tone="$task->priority->badgeTone()">{{ $task->priority->value }}</x-ui.badge>
                                </td>
                                <td class="whitespace-nowrap text-xs">
                                    <p @class(['font-semibold text-rose-600 dark:text-rose-400' => $task->due_date->isPast() && ! $task->isCompleted(), 'text-slate-600 dark:text-slate-300' => ! $task->due_date->isPast() || $task->isCompleted()])>
                                        {{ $task->due_date->format('d M Y') }}
                                    </p>
                                </td>
                                <td>
                                    <x-ui.badge :tone="$task->status->badgeTone()">{{ $task->status->label() }}</x-ui.badge>
                                </td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ $progressCount }}</span>
                                        <div class="progress-track">
                                            <div class="progress-fill {{ $barWidth }}"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" class="btn btn-secondary btn-sm" data-drawer-open="admin-task-drawer-{{ $task->id }}">
                                            Detail
                                        </button>
                                        @unless ($readOnly)
                                            <form method="POST" action="{{ route('admin.tasks.toggle', $task) }}">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="btn btn-ghost btn-sm">
                                                    {{ $task->isCompleted() ? 'Buka Kembali' : 'Tandai Selesai' }}
                                                </button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-ui.pagination :paginator="$tasks" />
        @endif
    </x-ui.card>

    @foreach ($tasks as $task)
        <x-ui.drawer :id="'admin-task-drawer-' . $task->id" :title="$task->title">
            <div class="space-y-4 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.badge :tone="$task->status->badgeTone()">{{ $task->status->label() }}</x-ui.badge>
                    <x-ui.badge :tone="$task->priority->badgeTone()">{{ $task->priority->value }}</x-ui.badge>
                    <span class="text-slate-400">{{ $task->formatted_range }}</span>
                </div>
                <div class="rounded-lg border border-slate-200 dark:border-slate-800 p-3.5 space-y-2">
                    <p class="font-semibold text-slate-900 dark:text-white">Penerima: {{ $task->user->name }} ({{ $task->user->division_name }})</p>
                    <p class="text-slate-600 dark:text-slate-300 leading-relaxed whitespace-pre-line">{{ $task->description }}</p>
                    <div class="flex flex-wrap gap-2 pt-1">
                        @if ($task->attachment_url)
                            <x-ui.file-button :url="$task->attachment_url" :path="$task->attachment" label="Lihat Foto Tugas" title="Foto Referensi Tugas" />
                        @endif
                        @if ($task->proof_file_url)
                            <x-ui.file-button :url="$task->proof_file_url" :path="$task->proof_file" label="Buka Lampiran Bukti" title="Bukti Penyelesaian Tugas" />
                        @endif
                    </div>
                    @if ($task->completion_proof)
                        <p class="text-emerald-700 dark:text-emerald-300 font-medium pt-1">Bukti Penyelesaian: {{ $task->completion_proof }}</p>
                    @endif
                </div>
                <div class="space-y-2">
                    <p class="font-semibold uppercase tracking-wider text-slate-400 text-[11px]">Progres Harian ({{ $task->activities->count() }})</p>
                    @forelse ($task->activities as $act)
                        <div class="rounded-lg bg-slate-50 dark:bg-slate-900/60 p-3 space-y-1">
                            <div class="flex justify-between gap-2">
                                <span class="font-semibold text-slate-900 dark:text-white">{{ $act->title }}</span>
                                <span class="text-slate-400">{{ $act->formatted_logged_date }}</span>
                            </div>
                            <p class="text-slate-600 dark:text-slate-300">{{ $act->detail }}</p>
                        </div>
                    @empty
                        <p class="text-slate-400 italic">Belum ada progres harian.</p>
                    @endforelse
                </div>
            </div>
        </x-ui.drawer>
    @endforeach

    @unless ($readOnly)
        <x-ui.modal id="assign-task-modal" title="Beri Tugas ke Karyawan">
            @php
                $employeeOptions = $employees->mapWithKeys(fn ($e) => [$e->id => "{$e->name} ({$e->display_job} - {$e->division_name})"])->all();
                $assigneeLabel = 'Pilih Penerima Tugas (' . (auth()->user()->isGeneralManager() ? 'Lintas Divisi' : auth()->user()->division_name) . ')';
            @endphp
            <form method="POST" action="{{ route('admin.tasks.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <x-form.field name="user_id" :label="$assigneeLabel" type="select" placeholder="-- Pilih Penerima Tugas --" :options="$employeeOptions" required />
                <x-form.field name="title" label="Judul Tugas" placeholder="Contoh: Perbaikan Modul Export Laporan" required />
                <x-form.field name="description" label="Instruksi / Deskripsi Tugas" type="textarea" rows="3" required />
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <x-form.field name="priority" label="Prioritas" type="select" :options="TaskPriority::options()" value="Sedang" required />
                    <x-form.field name="start_date" label="Tanggal Mulai" type="date" :value="today()->toDateString()" required />
                    <x-form.field name="due_date" label="Tenggat / Deadline" type="date" :value="today()->addDays(3)->toDateString()" required />
                </div>
                <x-form.field name="attachment" label="Foto Referensi Tugas (Opsional)" type="file" accept=".jpg,.jpeg,.png,.webp" />
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Kirim Tugas</button>
                </div>
            </form>
        </x-ui.modal>
    @endunless
</x-layouts.app>
