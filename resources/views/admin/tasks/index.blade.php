@use('App\Enums\ActivityStatus')
@use('App\Enums\TaskPriority')

@php
    $isGeneralManager = auth()->user()->isGeneralManager();
    $pageTitle = $readOnly
        ? 'Pantau Tugas & Progres Semua Bidang'
        : ($isGeneralManager ? 'Beri & Pantau Tugas Lintas Divisi' : 'Beri & Pantau Tugas Bidang ' . auth()->user()->division_name);
    $pageSubtitle = $readOnly
        ? 'Monitoring seluruh tugas lintas bidang beserta status, prioritas, dan bukti penyelesaian.'
        : ($isGeneralManager ? 'Berikan tugas lintas bidang divisi untuk Level 1–4. Jika tidak memilih karyawan, hanya tugas Dalam Proses yang ditampilkan.' : 'Berikan tugas ke karyawan bidang Anda. Jika tidak memilih karyawan, hanya tugas yang masih Dalam Proses yang ditampilkan.');
@endphp

<x-layouts.app :title="$readOnly ? 'Pantau Tugas Tim' : 'Beri & Pantau Tugas Karyawan'">
    <x-ui.page-header
        :title="$pageTitle"
        :subtitle="$pageSubtitle"
    >
        <x-slot:actions>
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
            <x-ui.search-input placeholder="Cari judul tugas atau penerima..." data-table-search="tasks-table" />

            @if ($divisions->isNotEmpty())
                <select name="division_id" class="form-control !w-auto min-w-52" data-auto-submit>
                    <option value="">Semua Bidang Divisi</option>
                    @foreach ($divisions as $div)
                        <option value="{{ $div->id }}" @selected((int) $selectedDivisionId === (int) $div->id)>{{ $div->name }}</option>
                    @endforeach
                </select>
            @endif

            <select name="employee_id" class="form-control !w-auto min-w-52" data-auto-submit>
                <option value="">{{ $readOnly ? 'Semua Karyawan' : 'Semua Karyawan (Aktif Saja)' }}</option>
                @foreach ($employeeOptions as $id => $label)
                    <option value="{{ $id }}" @selected((int) $selectedEmployeeId === (int) $id)>{{ $label }}</option>
                @endforeach
            </select>

            <select name="status" class="form-control !w-auto min-w-44" data-auto-submit>
                @if ($readOnly)
                    <option value="">Semua Status</option>
                @else
                    <option value="">Otomatis (Proses / Semua per Karyawan)</option>
                    <option value="all" @selected($selectedStatus === 'all')>Semua Status</option>
                @endif
                @foreach (ActivityStatus::options() as $val => $label)
                    <option value="{{ $val }}" @selected($selectedStatus === $val)>{{ $label }}</option>
                @endforeach
            </select>

            <select name="priority" class="form-control !w-auto min-w-40" data-auto-submit>
                <option value="">Semua Prioritas</option>
                @foreach (TaskPriority::options() as $val => $label)
                    <option value="{{ $val }}" @selected($selectedPriority === $val)>Prioritas {{ $label }}</option>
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
        @else
            <div class="table-container">
                <table id="tasks-table" class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tugas &amp; Deskripsi</th>
                            <th>Karyawan</th>
                            <th>Prioritas</th>
                            <th>Deadline</th>
                            <th>Status</th>
                            <th>Progres &amp; Bukti</th>
                            @unless ($readOnly)
                                <th class="text-right">Aksi</th>
                            @endunless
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
                                $latestTooltip = $progressCount > 0
                                    ? $task->activities->first()->title . ' (' . $task->activities->first()->formatted_logged_date . ')'
                                    : 'Belum ada progres harian tercatat';
                            @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="max-w-xs space-y-1.5">
                                    <p class="font-semibold text-slate-900">{{ $task->title }}</p>
                                    <p class="text-xs text-slate-600">{{ $task->description }}</p>
                                    @if ($task->attachment_url)
                                        <x-ui.file-button :url="$task->attachment_url" :path="$task->attachment" label="Lihat Foto Tugas" title="Foto Referensi Tugas" />
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">
                                    <p class="font-medium text-slate-900">{{ $task->user->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $task->user->display_job }}</p>
                                    @if ($readOnly)
                                        <p class="text-[11px] text-indigo-600">{{ $task->user->division_name }}</p>
                                    @endif
                                </td>
                                <td>
                                    <x-ui.badge :tone="$task->priority->badgeTone()">{{ $task->priority->value }}</x-ui.badge>
                                </td>
                                <td class="whitespace-nowrap text-xs text-slate-600" data-tooltip="Rentang pengerjaan {{ $task->formatted_range }}">
                                    <p>{{ $task->formatted_range }}</p>
                                    <p @class(['text-[11px]', 'text-rose-600 font-semibold' => $task->due_date->isPast() && ! $task->isCompleted(), 'text-slate-400' => ! $task->due_date->isPast() || $task->isCompleted()])>
                                        Deadline: {{ $task->due_date->format('d M Y') }}
                                    </p>
                                </td>
                                <td>
                                    <x-ui.badge :tone="$task->status->badgeTone()">{{ $task->status->label() }}</x-ui.badge>
                                </td>
                                <td class="max-w-xs text-xs space-y-1.5">
                                    <div class="flex items-center gap-2" data-tooltip="{{ $latestTooltip }}">
                                        <span class="font-semibold text-slate-700">{{ $progressCount }} Progres</span>
                                        <div class="progress-track">
                                            <div class="progress-fill {{ $barWidth }}"></div>
                                        </div>
                                    </div>
                                    @if ($progressCount > 0)
                                        <p class="text-slate-600">{{ $task->activities->first()->title }} ({{ $task->activities->first()->formatted_logged_date }})</p>
                                    @else
                                        <span class="text-slate-400 italic">Belum ada progres</span>
                                    @endif
                                    @if ($task->completion_proof)
                                        <p class="text-emerald-700 font-medium">Bukti: {{ $task->completion_proof }}</p>
                                    @endif
                                    @if ($task->proof_file_url)
                                        <x-ui.file-button :url="$task->proof_file_url" :path="$task->proof_file" label="Buka Lampiran Bukti" title="Bukti Penyelesaian Tugas" />
                                    @endif
                                </td>
                                @unless ($readOnly)
                                    <td class="text-right whitespace-nowrap">
                                        <form method="POST" action="{{ route('admin.tasks.toggle', $task) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="btn btn-secondary btn-sm">
                                                {{ $task->isCompleted() ? 'Buka Kembali' : 'Tandai Selesai' }}
                                            </button>
                                        </form>
                                    </td>
                                @endunless
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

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
