@use('App\Enums\CareerLevel')
@use('App\Enums\UserRole')
@use('App\Models\Division')

<x-layouts.app title="Kelola Bidang & Jabatan">
    <x-ui.page-header
        title="Kartu Bidang Divisi &amp; Role Jabatan"
        subtitle="Setiap divisi dikelompokkan dalam kartu per role agar jabatan IT, Accounting, Pemasaran, HRD, Direksi, dan Owner tetap sesuai bidangnya."
    >
        <x-slot:actions>
            <button type="button" class="btn btn-secondary" data-modal-open="create-division-modal">
                <x-ui.icon name="plus" class="w-4 h-4" />
                Tambah Divisi
            </button>
            <button type="button" class="btn btn-primary" data-modal-open="create-position-modal">
                <x-ui.icon name="plus" class="w-4 h-4" />
                Tambah Jabatan
            </button>
            <a href="{{ route('admin.employees.index') }}" class="btn btn-ghost">Data Akun</a>
        </x-slot:actions>
    </x-ui.page-header>

    <form method="GET" class="filter-bar justify-between">
        <x-ui.search-input placeholder="Cari kartu divisi, role, atau nama jabatan..." class="max-w-sm" data-card-search="division-cards" />

        <select name="division_id" class="form-control !w-auto min-w-56" data-auto-submit>
            <option value="">Semua Bidang / Divisi</option>
            @foreach ($allDivisions as $div)
                <option value="{{ $div->id }}" @selected((int) $selectedDivisionId === (int) $div->id)>{{ $div->name }}</option>
            @endforeach
        </select>

        <select name="role" class="form-control !w-auto min-w-52" data-auto-submit>
            <option value="">Semua Role</option>
            @foreach (UserRole::options() as $val => $label)
                <option value="{{ $val }}" @selected($selectedRole === $val)>{{ $label }}</option>
            @endforeach
        </select>

        @if ($selectedDivisionId || $selectedRole)
            <a href="{{ route('boss.positions.index') }}" class="btn btn-secondary btn-sm">Reset</a>
        @endif

        <span class="text-xs font-medium text-slate-500 ml-auto">
            {{ $totalPositions }} jabatan pada {{ $divisions->count() }} divisi
        </span>
    </form>

    @if ($totalPositions === 0 && $divisions->isEmpty())
        <x-ui.empty-state
            title="Belum ada divisi atau jabatan"
            description="Tambahkan divisi baru lalu tambahkan jabatan sesuai rolenya."
        />
    @else
        <div id="division-cards" class="space-y-6">
            @foreach ($divisions as $division)
                @php
                    $groupedByRole = $division->jobPositions->groupBy(fn ($pos) => $pos->role->value);
                @endphp
                <div class="division-card" data-searchable-card>
                    <div class="division-card-header">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-bold text-slate-900">{{ $division->name }}</h2>
                                <x-ui.badge tone="info">{{ Division::SCOPES[$division->scope ?? 'operational'] ?? 'Operasional' }}</x-ui.badge>
                            </div>
                            @if ($division->description)
                                <p class="text-xs text-slate-500 mt-0.5">{{ $division->description }}</p>
                            @endif
                        </div>

                        <span class="text-xs font-semibold text-indigo-700 bg-indigo-50 px-3 py-1 rounded-full ring-1 ring-indigo-100">
                            {{ $division->jobPositions->count() }} Jabatan Terdaftar
                        </span>
                    </div>

                    <div class="p-5">
                        @if ($division->jobPositions->isEmpty())
                            <p class="text-xs text-slate-500 italic">Belum ada jabatan yang cocok pada divisi ini.</p>
                        @else
                            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                                @foreach ($groupedByRole as $roleValue => $rolePositions)
                                    @php
                                        $roleEnum = UserRole::from($roleValue);
                                    @endphp
                                    <div class="role-subcard">
                                        <div class="flex items-center justify-between gap-2 border-b border-slate-200/80 pb-2.5">
                                            <x-ui.badge :tone="$roleEnum->badgeTone()">
                                                Level {{ $roleEnum->level() }} &bull; {{ $roleEnum->label() }}
                                            </x-ui.badge>
                                            <span class="text-[11px] font-medium text-slate-500">{{ $rolePositions->count() }} posisi</span>
                                        </div>

                                        <ul class="space-y-2">
                                            @foreach ($rolePositions as $pos)
                                                <li class="flex items-center justify-between gap-2 rounded-lg bg-white px-3 py-2 border border-slate-100 shadow-2xs">
                                                    <div class="min-w-0">
                                                        <p class="text-sm font-medium text-slate-900 truncate">{{ $pos->name }}</p>
                                                        <p class="text-[11px] text-slate-500">{{ $pos->users_count }} akun aktif</p>
                                                    </div>

                                                    @if ($pos->users_count === 0)
                                                        <form method="POST" action="{{ route('boss.positions.destroy', $pos) }}" data-confirm="Hapus jabatan {{ $pos->name }}?">
                                                            @csrf @method('DELETE')
                                                            <button type="submit" class="btn btn-danger btn-sm !p-1.5" title="Hapus Jabatan">
                                                                <x-ui.icon name="trash" class="w-3.5 h-3.5" />
                                                            </button>
                                                        </form>
                                                    @else
                                                        <span class="text-[11px] font-medium text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md">Aktif</span>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <x-ui.modal id="create-division-modal" title="Tambah Bidang / Divisi Baru">
        <form method="POST" action="{{ route('boss.divisions.store') }}" class="space-y-4">
            @csrf
            <x-form.field name="name" label="Nama Bidang / Divisi" placeholder="Contoh: Riset & Pengembangan" required />
            <x-form.field
                name="scope"
                label="Kelompok Role yang Diizinkan"
                type="select"
                :options="Division::SCOPES"
                value="operational"
                required
            />
            <x-form.field name="description" label="Deskripsi Singkat (Opsional)" placeholder="Cakupan pekerjaan bidang ini..." />
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Divisi</button>
            </div>
        </form>
    </x-ui.modal>

    <x-ui.modal id="create-position-modal" title="Tambah Jabatan Baru">
        <form method="POST" action="{{ route('boss.positions.store') }}" class="space-y-4" data-division-role-guard>
            @csrf

            <div class="form-group">
                <label for="pos_division_id" class="form-label">Pilih Bidang / Divisi</label>
                <select id="pos_division_id" name="division_id" class="form-control" data-division-select required>
                    <option value="">-- Pilih Divisi Terlebih Dahulu --</option>
                    @foreach ($allDivisions as $div)
                        <option value="{{ $div->id }}" data-division-scope="{{ $div->scope ?? 'operational' }}">{{ $div->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="pos_role" class="form-label">Tingkat Role (Otomatis Sesuai Divisi)</label>
                <select id="pos_role" name="role" class="form-control" data-role-select disabled required>
                    <option value="">-- Pilih Role --</option>
                    @foreach (UserRole::options() as $val => $label)
                        <option value="{{ $val }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="pos_level" class="form-label">Jenjang Jabatan (Level 1–7)</label>
                <select id="pos_level" name="career_level" class="form-control" data-level-select disabled required>
                    <option value="">-- Pilih Level Jabatan --</option>
                    @foreach (CareerLevel::options() as $val => $label)
                        <option value="{{ $val }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <x-form.field name="name" label="Nama Jabatan Baru" placeholder="Contoh: DevOps / Cloud Engineer" required />

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-success">Simpan Jabatan</button>
            </div>
        </form>
    </x-ui.modal>
</x-layouts.app>
