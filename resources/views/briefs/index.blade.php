@use('App\Enums\ClientBriefStatus')
@use('App\Enums\TaskPriority')

@php
    $user = auth()->user();
    $isMarketing = $user->isMarketing();
    $isGm = $user->isGeneralManager();
    $isManager = $user->role->value === 'manajer';
    $isSupervisor = $user->role->value === 'supervisor';

    $kanbanCols = [
        [
            'title' => '1–2. Pemasaran & Review GM',
            'statuses' => [ClientBriefStatus::PendingGm],
        ],
        [
            'title' => '3–4. Delegasi Manajer & SPV',
            'statuses' => [ClientBriefStatus::PendingManager, ClientBriefStatus::PendingSupervisor],
        ],
        [
            'title' => '5–6. Dikerjakan & Selesai',
            'statuses' => [ClientBriefStatus::AssignedToStaff, ClientBriefStatus::Completed],
        ],
    ];
@endphp

<x-layouts.app title="Alur Penugasan Klien">
    <x-ui.page-header
        title="Alur Penugasan Proyek Klien"
        subtitle="Rantai resmi: Klien &rarr; Pemasaran &rarr; General Manager &rarr; Manajer &rarr; Supervisor &rarr; Karyawan."
    >
        <x-slot:actions>
            <div class="segmented-tabs">
                <a href="{{ route('briefs.index', ['view' => 'table']) }}" @class(['segmented-tab', 'segmented-tab-active' => ($viewMode ?? 'table') === 'table'])>
                    <x-ui.icon name="table" class="w-3.5 h-3.5" />
                    Tabel
                </a>
                <a href="{{ route('briefs.index', ['view' => 'kanban']) }}" @class(['segmented-tab', 'segmented-tab-active' => ($viewMode ?? 'table') === 'kanban'])>
                    <x-ui.icon name="kanban" class="w-3.5 h-3.5" />
                    Kanban
                </a>
            </div>
            @if ($isMarketing)
                <button type="button" class="btn btn-primary" data-modal-open="create-brief-modal">
                    <x-ui.icon name="plus" class="w-4 h-4" />
                    Input Kesepakatan Klien
                </button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-[#111827] px-4 py-3 flex flex-wrap items-center gap-2 text-xs">
        <span class="font-semibold text-slate-700 dark:text-slate-200 mr-1">Rantai Alur:</span>
        <span class="chain-step chain-step-done">1. Klien</span>
        <span class="text-slate-400">&rarr;</span>
        <span class="chain-step chain-step-done">2. Pemasaran</span>
        <span class="text-slate-400">&rarr;</span>
        <span class="chain-step chain-step-active">3. General Manager</span>
        <span class="text-slate-400">&rarr;</span>
        <span class="chain-step chain-step-active">4. Manajer</span>
        <span class="text-slate-400">&rarr;</span>
        <span class="chain-step chain-step-active">5. Supervisor</span>
        <span class="text-slate-400">&rarr;</span>
        <span class="chain-step chain-step-done">6. Karyawan</span>
    </div>

    @if ($briefs->isEmpty())
        <x-ui.card>
            <x-ui.empty-state
                title="Belum ada brief / penugasan klien"
                description="Tim Pemasaran mencatat kesepakatan konsultasi klien di sini lalu meneruskannya ke General Manager."
            >
                @if ($isMarketing)
                    <button type="button" class="btn btn-primary btn-sm" data-modal-open="create-brief-modal">Input Kesepakatan Klien</button>
                @endif
            </x-ui.empty-state>
        </x-ui.card>
    @elseif (($viewMode ?? 'table') === 'kanban')
        <div class="kanban-board">
            @foreach ($kanbanCols as $col)
                @php
                    $items = $briefs->filter(fn ($b) => in_array($b->status, $col['statuses'], true));
                @endphp
                <div class="kanban-col">
                    <div class="flex items-center justify-between px-1 pb-1">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">{{ $col['title'] }}</h3>
                        <x-ui.badge tone="neutral">{{ $items->count() }}</x-ui.badge>
                    </div>
                    @forelse ($items as $brief)
                        <div class="kanban-card">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 truncate">{{ $brief->client_name }}</span>
                                <x-ui.badge :tone="$brief->priority->badgeTone()">{{ $brief->priority->value }}</x-ui.badge>
                            </div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $brief->title }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2">{{ $brief->description }}</p>
                            <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-slate-800 text-[11px]">
                                <x-ui.badge :tone="$brief->status->badgeTone()">Tahap {{ $brief->status->stepNumber() }}/6</x-ui.badge>
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" class="btn btn-secondary btn-sm" data-drawer-open="brief-drawer-{{ $brief->id }}">
                                        Detail ({{ $brief->comments->count() }})
                                    </button>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 text-center py-6">Kosong</p>
                    @endforelse
                </div>
            @endforeach
        </div>
    @else
        <x-ui.card>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Klien &amp; Proyek</th>
                            <th>Pelaksana &amp; Divisi</th>
                            <th>Deadline</th>
                            <th>Tahap Alur</th>
                            <th class="text-right">Aksi / Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($briefs as $brief)
                            <tr>
                                <td class="max-w-xs">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-indigo-600 dark:text-indigo-400">
                                        {{ $brief->client_name }}
                                    </p>
                                    <p class="font-semibold text-slate-900 dark:text-white truncate">{{ $brief->title }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ $brief->description }}</p>
                                </td>
                                <td class="text-xs">
                                    <p class="font-medium text-slate-800 dark:text-slate-200">{{ $brief->division?->name ?? 'Belum dipilih GM' }}</p>
                                    <p class="text-slate-500 dark:text-slate-400">
                                        {{ $brief->tasks->isNotEmpty() ? $brief->tasks->pluck('user.name')->filter()->unique()->join(', ') : ($brief->supervisor?->name ?? $brief->manager?->name ?? 'Menunggu penunjukan') }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap text-xs">
                                    <x-ui.badge :tone="$brief->priority->badgeTone()">{{ $brief->priority->value }}</x-ui.badge>
                                    <p class="text-slate-500 dark:text-slate-400 mt-1">{{ $brief->due_date->format('d M Y') }}</p>
                                </td>
                                <td>
                                    <x-ui.badge :tone="$brief->status->badgeTone()">
                                        Tahap {{ $brief->status->stepNumber() }}/6 &bull; {{ $brief->status->label() }}
                                    </x-ui.badge>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if ($isGm && $brief->status === ClientBriefStatus::PendingGm)
                                            <button
                                                type="button"
                                                class="btn btn-primary btn-sm"
                                                data-modal-open="gm-forward-modal"
                                                data-task-label="{{ $brief->title }} ({{ $brief->client_name }})"
                                                data-modal-action="{{ route('briefs.forward-manager', $brief) }}"
                                                data-modal-fill="{{ json_encode(['manager_id' => '', 'gm_note' => '']) }}"
                                            >
                                                Teruskan ke Manajer
                                            </button>
                                        @elseif ($isManager && $brief->status === ClientBriefStatus::PendingManager && ($brief->manager_id === $user->id || $brief->division_id === $user->division_id))
                                            <button
                                                type="button"
                                                class="btn btn-primary btn-sm"
                                                data-modal-open="manager-forward-modal"
                                                data-task-label="{{ $brief->title }} ({{ $brief->client_name }})"
                                                data-modal-action="{{ route('briefs.forward-supervisor', $brief) }}"
                                                data-modal-fill="{{ json_encode(['supervisor_id' => '', 'manager_note' => '']) }}"
                                            >
                                                Teruskan ke Supervisor
                                            </button>
                                        @elseif ($isSupervisor && in_array($brief->status, [ClientBriefStatus::PendingSupervisor, ClientBriefStatus::AssignedToStaff], true) && ($brief->supervisor_id === $user->id || $brief->division_id === $user->division_id))
                                            <button
                                                type="button"
                                                class="btn btn-soft-success btn-sm"
                                                data-modal-open="supervisor-assign-modal"
                                                data-task-label="{{ $brief->title }} ({{ $brief->client_name }})"
                                                data-modal-action="{{ route('briefs.assign-staff', $brief) }}"
                                                data-modal-fill="{{ json_encode(['user_id' => '', 'task_title' => '', 'supervisor_note' => '', 'due_date' => $brief->due_date->toDateString()]) }}"
                                            >
                                                {{ $brief->tasks->isNotEmpty() ? '+ Sub-Tugas Staf' : 'Tugaskan ke Karyawan' }}
                                            </button>
                                        @endif

                                        <button type="button" class="btn btn-secondary btn-sm" data-drawer-open="brief-drawer-{{ $brief->id }}">
                                            <x-ui.icon name="chat" class="w-3.5 h-3.5" />
                                            Detail ({{ $brief->comments->count() }})
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif

    @foreach ($briefs as $brief)
        <x-ui.drawer :id="'brief-drawer-' . $brief->id" :title="'Brief: ' . $brief->title">
            <div class="space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.badge :tone="$brief->status->badgeTone()">Tahap {{ $brief->status->stepNumber() }}/6 &bull; {{ $brief->status->label() }}</x-ui.badge>
                    <x-ui.badge :tone="$brief->priority->badgeTone()">{{ $brief->priority->value }}</x-ui.badge>
                </div>

                <div class="rounded-lg border border-slate-200 dark:border-slate-800 p-3.5 space-y-2 text-xs">
                    <p class="font-semibold text-slate-900 dark:text-white">{{ $brief->client_name }} {{ $brief->client_contact ? "({$brief->client_contact})" : '' }}</p>
                    <p class="text-slate-600 dark:text-slate-300 leading-relaxed">{{ $brief->description }}</p>
                    <p class="text-slate-400">Periode: {{ $brief->formatted_range }}</p>
                    @if ($brief->attachment_url)
                        <x-ui.file-button :url="$brief->attachment_url" :path="$brief->attachment" label="Lihat Dokumen Kesepakatan" title="Lampiran Brief Klien" />
                    @endif
                </div>

                <div class="space-y-2 text-xs">
                    <p class="font-semibold uppercase tracking-wider text-slate-400 text-[11px]">Rantai Penanggung Jawab</p>
                    <div class="rounded-lg bg-slate-50 dark:bg-slate-900/60 p-3 space-y-1.5">
                        <p><strong>1–2. Pemasaran:</strong> {{ $brief->creator?->name }}</p>
                        <p><strong>3. General Manager:</strong> {{ $brief->gm?->name ?? 'Menunggu' }} {{ $brief->gm_note ? "— \"{$brief->gm_note}\"" : '' }}</p>
                        <p><strong>4. Manajer ({{ $brief->division?->name ?? '-' }}):</strong> {{ $brief->manager?->name ?? 'Menunggu' }} {{ $brief->manager_note ? "— \"{$brief->manager_note}\"" : '' }}</p>
                        <p><strong>5. Supervisor:</strong> {{ $brief->supervisor?->name ?? 'Menunggu' }} {{ $brief->supervisor_note ? "— \"{$brief->supervisor_note}\"" : '' }}</p>
                    </div>
                </div>

                @if ($brief->tasks->isNotEmpty())
                    <div class="space-y-2 text-xs">
                        <p class="font-semibold uppercase tracking-wider text-slate-400 text-[11px]">Sub-Tugas Pelaksana ({{ $brief->tasks->count() }})</p>
                        @foreach ($brief->tasks as $t)
                            <div class="rounded-lg border border-slate-200 dark:border-slate-800 p-2.5 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-medium text-slate-900 dark:text-white truncate">{{ $t->title }}</p>
                                    <p class="text-slate-500">{{ $t->user?->name }} &bull; Deadline {{ $t->due_date->format('d M Y') }}</p>
                                </div>
                                <x-ui.badge :tone="$t->status->badgeTone()">{{ $t->status->label() }}</x-ui.badge>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="pt-3 border-t border-slate-200 dark:border-slate-800 space-y-3">
                    <p class="font-semibold uppercase tracking-wider text-slate-400 text-[11px]">Diskusi &amp; Catatan Revisi ({{ $brief->comments->count() }})</p>

                    <form method="POST" action="{{ route('briefs.comment', $brief) }}" class="space-y-2">
                        @csrf
                        <textarea name="body" rows="2" class="form-control" placeholder="Tambahkan catatan diskusi / revisi proyek..." required></textarea>
                        <div class="flex justify-end">
                            <button type="submit" class="btn btn-primary btn-sm">Kirim Catatan</button>
                        </div>
                    </form>

                    <div class="space-y-2 max-h-60 overflow-y-auto">
                        @forelse ($brief->comments as $comment)
                            <div class="rounded-lg bg-slate-50 dark:bg-slate-900/60 p-2.5 text-xs">
                                <div class="flex justify-between gap-2">
                                    <span class="font-semibold text-slate-900 dark:text-white">{{ $comment->user?->name }}</span>
                                    <span class="text-[10px] text-slate-400">{{ $comment->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="text-slate-600 dark:text-slate-300 mt-1">{{ $comment->body }}</p>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">Belum ada catatan diskusi.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </x-ui.drawer>
    @endforeach

    @if ($isMarketing)
        <x-ui.modal id="create-brief-modal" title="Input Kesepakatan Konsultasi Klien">
            <form method="POST" action="{{ route('briefs.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <x-form.field name="client_name" label="Nama Klien / Perusahaan" placeholder="Contoh: PT Nusantara Logistik" required />
                    <x-form.field name="client_contact" label="Kontak PIC Klien (Opsional)" placeholder="Nama PIC / No HP / Email" />
                </div>
                <x-form.field name="title" label="Judul Proyek / Kesepakatan" placeholder="Contoh: Portal Tracking Armada" required />
                <x-form.field name="description" label="Ringkasan Kesepakatan &amp; Kebutuhan Klien" type="textarea" rows="3" required />
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <x-form.field name="priority" label="Prioritas" type="select" :options="TaskPriority::options()" value="Sedang" required />
                    <x-form.field name="start_date" label="Tanggal Mulai" type="date" :value="today()->toDateString()" required />
                    <x-form.field name="due_date" label="Deadline Klien" type="date" :value="today()->addDays(7)->toDateString()" required />
                </div>
                <x-form.field name="attachment" label="Lampiran Dokumen / Foto Kesepakatan (Opsional)" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" />
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Kirim ke General Manager</button>
                </div>
            </form>
        </x-ui.modal>
    @endif

    @if ($isGm)
        @php
            $managerOptions = $managers->mapWithKeys(fn ($m) => [$m->id => "{$m->name} — {$m->division_name} ({$m->display_job})"])->all();
        @endphp
        <x-ui.modal id="gm-forward-modal" title="Teruskan Brief Klien ke Manajer Divisi">
            <form method="POST" class="space-y-4">
                @csrf @method('PATCH')
                <div class="rounded-lg bg-indigo-50 dark:bg-indigo-500/15 border border-indigo-200 dark:border-indigo-500/30 px-3.5 py-2.5 text-xs text-indigo-800 dark:text-indigo-200">
                    Brief: <strong data-task-label>-</strong>
                </div>
                <x-form.field name="manager_id" label="Pilih Manajer Divisi Tujuan" type="select" placeholder="-- Pilih Manajer --" :options="$managerOptions" required />
                <x-form.field name="gm_note" label="Arahan General Manager (Opsional)" type="textarea" rows="3" placeholder="Arahan diskusi dari General Manager ke Manajer..." />
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Teruskan ke Manajer</button>
                </div>
            </form>
        </x-ui.modal>
    @endif

    @if ($isManager)
        @php
            $supervisorOptions = $supervisors->mapWithKeys(fn ($s) => [$s->id => "{$s->name} ({$s->display_job})"])->all();
        @endphp
        <x-ui.modal id="manager-forward-modal" title="Delegasikan Brief Klien ke Supervisor">
            <form method="POST" class="space-y-4">
                @csrf @method('PATCH')
                <div class="rounded-lg bg-indigo-50 dark:bg-indigo-500/15 border border-indigo-200 dark:border-indigo-500/30 px-3.5 py-2.5 text-xs text-indigo-800 dark:text-indigo-200">
                    Brief: <strong data-task-label>-</strong>
                </div>
                <x-form.field name="supervisor_id" label="Pilih Supervisor Divisi" type="select" placeholder="-- Pilih Supervisor --" :options="$supervisorOptions" required />
                <x-form.field name="manager_note" label="Instruksi Manajer (Opsional)" type="textarea" rows="3" placeholder="Pecahan instruksi kerja untuk Supervisor..." />
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Teruskan ke Supervisor</button>
                </div>
            </form>
        </x-ui.modal>
    @endif

    @if ($isSupervisor)
        @php
            $staffOptions = $staffMembers->mapWithKeys(fn ($u) => [$u->id => "{$u->name} ({$u->display_job})"])->all();
        @endphp
        <x-ui.modal id="supervisor-assign-modal" title="Bagikan Tugas Klien ke Karyawan / Magang / PKL">
            <form method="POST" class="space-y-4">
                @csrf @method('PATCH')
                <div class="rounded-lg bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200 dark:border-emerald-500/30 px-3.5 py-2.5 text-xs text-emerald-800 dark:text-emerald-200">
                    Brief: <strong data-task-label>-</strong>
                </div>
                <x-form.field name="user_id" label="Pilih Pelaksana (Karyawan / Magang / PKL)" type="select" placeholder="-- Pilih Pelaksana --" :options="$staffOptions" required />
                <x-form.field name="task_title" label="Judul Sub-Tugas Khusus (Opsional)" placeholder="Kosongkan untuk pakai judul brief, atau isi misal: Integrasi API Backend" />
                <x-form.field name="due_date" label="Deadline Pelaksanaan" type="date" />
                <x-form.field name="supervisor_note" label="Arahan Teknis Supervisor (Opsional)" type="textarea" rows="3" placeholder="Langkah pengerjaan untuk karyawan pelaksana..." />
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-success">Buat &amp; Tugaskan ke Karyawan</button>
                </div>
            </form>
        </x-ui.modal>
    @endif
</x-layouts.app>
