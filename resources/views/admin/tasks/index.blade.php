@use('App\Enums\TaskPriority')

<x-layouts.app :title="$readOnly ? 'Pantau Tugas Tim' : 'Beri & Pantau Tugas Karyawan'">
    <x-ui.page-header
        :title="$readOnly ? 'Pantau Tugas & Progres Karyawan' : 'Beri & Pantau Tugas Karyawan'"
        :subtitle="$readOnly ? 'Monitoring seluruh tugas yang diberikan manajer beserta laporan aktivitas dan bukti selesai karyawan.' : 'Berikan penugasan kerja kepada karyawan dan pantau progres aktivitas harian masing-masing tugas.'"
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

        <form method="GET" class="flex flex-wrap items-center gap-2.5 mb-5">
            <select name="employee_id" class="form-control !w-auto min-w-56">
                <option value="">Semua Karyawan</option>
                @foreach ($employeeOptions as $id => $label)
                    <option value="{{ $id }}" @selected((int) $selectedEmployeeId === (int) $id)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">Filter Karyawan</button>
            @if ($selectedEmployeeId)
                <a href="{{ url()->current() }}" class="btn btn-ghost btn-sm">Reset</a>
            @endif
        </form>

        @forelse ($tasks as $task)
            <div class="rounded-2xl border border-slate-200 p-5 mb-4 last:mb-0 space-y-4">
                <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-bold text-slate-900">{{ $task->title }}</h3>
                            <x-ui.badge :tone="$task->priority->badgeTone()">Prioritas {{ $task->priority->value }}</x-ui.badge>
                            <x-ui.badge :tone="$task->status->badgeTone()">{{ $task->status->label() }}</x-ui.badge>
                        </div>
                        <p class="text-sm text-slate-600">{{ $task->description }}</p>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 pt-1">
                            <span>Karyawan: <strong class="text-slate-800">{{ $task->user->name }}</strong> ({{ $task->user->display_job }})</span>
                            <span>&bull; Manajer: <strong>{{ $task->assigner?->name }}</strong></span>
                            <span>&bull; Tenggat: {{ $task->formatted_range }}</span>
                        </div>
                    </div>

                    @unless ($readOnly)
                        <form method="POST" action="{{ route('admin.tasks.toggle', $task) }}" class="shrink-0">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn btn-secondary btn-sm">
                                {{ $task->isCompleted() ? 'Buka Kembali' : 'Tandai Selesai' }}
                            </button>
                        </form>
                    @endunless
                </div>

                @if ($task->activities->isNotEmpty())
                    <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-4 space-y-2.5">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Progres &amp; Bukti Karyawan ({{ $task->activities->count() }} catatan)
                        </p>
                        @foreach ($task->activities as $act)
                            <div class="border-b border-slate-200/70 last:border-b-0 pb-2 last:pb-0 flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                                <div class="space-y-0.5 text-xs">
                                    <p class="font-semibold text-slate-800">{{ $act->title }} <span class="font-normal text-slate-500">({{ $act->formatted_logged_date }})</span></p>
                                    <p class="text-slate-600">{{ $act->detail }}</p>
                                    @if ($act->edit_reason)
                                        <p class="text-amber-700">Alasan Edit: {{ $act->edit_reason }}</p>
                                    @endif
                                    @if ($act->completion_proof)
                                        <p class="text-emerald-700 font-medium">Bukti Selesai: {{ $act->completion_proof }}</p>
                                    @endif
                                    @if ($act->proof_file_url)
                                        <a href="{{ $act->proof_file_url }}" target="_blank" class="text-indigo-600 hover:underline inline-block">Buka File Bukti</a>
                                    @endif
                                </div>
                                <x-ui.badge :tone="$act->status->badgeTone()">{{ $act->status->label() }}</x-ui.badge>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-400 italic">Belum ada progres aktivitas yang dilaporkan karyawan untuk tugas ini.</p>
                @endif
            </div>
        @empty
            <x-ui.empty-state title="Belum ada tugas" description="Tugas yang diberikan kepada karyawan akan muncul beserta progresnya di sini." />
        @endforelse
    </x-ui.card>

    @unless ($readOnly)
        <x-ui.modal id="assign-task-modal" title="Beri Tugas ke Karyawan">
            @php
                $employeeOptions = $employees->mapWithKeys(fn ($e) => [$e->id => "{$e->name} ({$e->display_job})"])->all();
            @endphp
            <form method="POST" action="{{ route('admin.tasks.store') }}" class="space-y-4">
                @csrf
                <x-form.field name="user_id" label="Pilih Karyawan" type="select" placeholder="-- Pilih Karyawan --" :options="$employeeOptions" required />
                <x-form.field name="title" label="Judul Tugas" placeholder="Contoh: Perbaikan Modul Export Laporan" required />
                <x-form.field name="description" label="Instruksi / Deskripsi Tugas" type="textarea" rows="3" required />
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <x-form.field name="priority" label="Prioritas" type="select" :options="TaskPriority::options()" value="Sedang" required />
                    <x-form.field name="start_date" label="Mulai" type="date" :value="today()->toDateString()" required />
                    <x-form.field name="due_date" label="Deadline" type="date" :value="today()->addDays(3)->toDateString()" required />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Kirim Tugas</button>
                </div>
            </form>
        </x-ui.modal>
    @endunless
</x-layouts.app>
