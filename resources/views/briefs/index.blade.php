@use('App\Enums\ClientBriefStatus')
@use('App\Enums\TaskPriority')

@php
    $user = auth()->user();
    $isMarketing = $user->isMarketing();
    $isGm = $user->isGeneralManager();
    $isManager = $user->role->value === 'manajer';
    $isSupervisor = $user->role->value === 'supervisor';
@endphp

<x-layouts.app title="Alur Penugasan Klien">
    <x-ui.page-header
        title="Alur Penugasan Proyek Klien"
        subtitle="Alur resmi: Klien &rarr; Pemasaran &rarr; General Manager &rarr; Manajer &rarr; Supervisor &rarr; Karyawan."
    >
        <x-slot:actions>
            @if ($isMarketing)
                <button type="button" class="btn btn-primary" data-modal-open="create-brief-modal">
                    <x-ui.icon name="plus" class="w-4 h-4" />
                    Input Kesepakatan Klien
                </button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="rounded-2xl border border-indigo-100 bg-white/95 p-4 flex flex-wrap items-center gap-2 text-xs">
        <span class="font-semibold text-slate-700 mr-1">Rantai Alur:</span>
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

    <x-ui.card>
        @if ($briefs->isEmpty())
            <x-ui.empty-state
                title="Belum ada brief / penugasan klien"
                description="Tim Pemasaran mencatat kesepakatan konsultasi klien di sini lalu meneruskannya ke General Manager."
            >
                @if ($isMarketing)
                    <button type="button" class="btn btn-primary btn-sm" data-modal-open="create-brief-modal">Input Kesepakatan Klien</button>
                @endif
            </x-ui.empty-state>
        @else
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Klien &amp; Kesepakatan</th>
                            <th>Pihak Terlibat &amp; Rantai Alur</th>
                            <th>Deadline</th>
                            <th>Status Alur</th>
                            <th class="text-right">Tindak Lanjut</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($briefs as $brief)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="max-w-xs space-y-1">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-indigo-700">
                                        Klien: {{ $brief->client_name }}
                                    </p>
                                    <p class="font-semibold text-slate-900">{{ $brief->title }}</p>
                                    <p class="text-xs text-slate-600">{{ $brief->description }}</p>
                                    @if ($brief->attachment_url)
                                        <x-ui.file-button :url="$brief->attachment_url" :path="$brief->attachment" label="Dokumen Brief" title="Lampiran Kesepakatan Klien" />
                                    @endif
                                </td>
                                <td class="text-xs space-y-1">
                                    <p><span class="font-semibold text-slate-700">Pemasaran:</span> {{ $brief->creator?->name }}</p>
                                    <p><span class="font-semibold text-slate-700">GM:</span> {{ $brief->gm?->name ?? 'Menunggu' }}</p>
                                    <p><span class="font-semibold text-slate-700">Manajer ({{ $brief->division?->name ?? '-' }}):</span> {{ $brief->manager?->name ?? 'Menunggu' }}</p>
                                    <p><span class="font-semibold text-slate-700">Supervisor:</span> {{ $brief->supervisor?->name ?? 'Menunggu' }}</p>
                                    <p><span class="font-semibold text-slate-700">Pelaksana:</span> {{ $brief->task?->user?->name ?? 'Menunggu' }}</p>
                                </td>
                                <td class="whitespace-nowrap text-xs">
                                    <x-ui.badge :tone="$brief->priority->badgeTone()">{{ $brief->priority->value }}</x-ui.badge>
                                    <p class="text-slate-600 mt-1">{{ $brief->formatted_range }}</p>
                                </td>
                                <td>
                                    <x-ui.badge :tone="$brief->status->badgeTone()">
                                        Tahap {{ $brief->status->stepNumber() }}/6 &bull; {{ $brief->status->label() }}
                                    </x-ui.badge>
                                </td>
                                <td class="text-right whitespace-nowrap">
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
                                    @elseif ($isSupervisor && $brief->status === ClientBriefStatus::PendingSupervisor && ($brief->supervisor_id === $user->id || $brief->division_id === $user->division_id))
                                        <button
                                            type="button"
                                            class="btn btn-success btn-sm"
                                            data-modal-open="supervisor-assign-modal"
                                            data-task-label="{{ $brief->title }} ({{ $brief->client_name }})"
                                            data-modal-action="{{ route('briefs.assign-staff', $brief) }}"
                                            data-modal-fill="{{ json_encode(['user_id' => '', 'supervisor_note' => '', 'due_date' => $brief->due_date->toDateString()]) }}"
                                        >
                                            Tugaskan ke Karyawan
                                        </button>
                                    @else
                                        <span class="text-xs text-slate-400">
                                            {{ $brief->task ? 'Sudah menjadi Tugas Aktif' : 'Menunggu tahap berikut' }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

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
                <div class="rounded-xl bg-indigo-50 border border-indigo-200 px-3.5 py-2.5 text-xs text-indigo-800">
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
                <div class="rounded-xl bg-indigo-50 border border-indigo-200 px-3.5 py-2.5 text-xs text-indigo-800">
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
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs text-emerald-800">
                    Brief: <strong data-task-label>-</strong>
                </div>
                <x-form.field name="user_id" label="Pilih Pelaksana (Karyawan / Magang / PKL)" type="select" placeholder="-- Pilih Pelaksana --" :options="$staffOptions" required />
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
