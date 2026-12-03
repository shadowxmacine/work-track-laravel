@use('App\Enums\UserRole')

<x-layouts.app :title="auth()->user()->isBoss() ? 'Data Akun & Jabatan' : 'Data Tim'">
    @php
        $viewer = auth()->user();
        $pageTitle = $viewer->isBoss()
            ? 'Data Akun, Struktur Role &amp; Jabatan'
            : ($viewer->isGeneralManager() ? 'Anggota Tim (Lintas Divisi)' : 'Anggota Tim (' . $viewer->division_name . ')');
    @endphp
    <x-ui.page-header
        :title="$pageTitle"
        :subtitle="$viewer->isBoss() ? 'Filter berdasarkan level role (Level 1–7), bidang divisi, atau jabatan. Direksi dapat mengelola Level 1–5; Owner berwenang penuh hingga Direksi.' : 'Daftar anggota tim yang berada di bawah wewenang Anda.'"
    >
        <x-slot:actions>
            @if (auth()->user()->isBoss())
                <a href="{{ route('boss.positions.index') }}" class="btn btn-secondary">
                    Kelola Bidang &amp; Jabatan
                </a>
                <button
                    type="button"
                    class="btn btn-primary"
                    data-modal-open="employee-modal"
                    data-modal-title="Tambah Akun Baru"
                    data-modal-action="{{ route('admin.employees.store') }}"
                    data-modal-method="POST"
                    data-modal-fill="{{ json_encode(['name' => '', 'username' => '', 'email' => '', 'role' => 'karyawan', 'division_id' => '', 'job_position_id' => '', 'password' => '', 'avatar' => '']) }}"
                >
                    <x-ui.icon name="plus" class="w-4 h-4" />
                    Tambah Akun
                </button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        @if (auth()->user()->isBoss())
            <form method="GET" class="filter-bar">
                <x-ui.search-input
                    :value="$search"
                    placeholder="Cari nama, username, atau email..."
                    data-table-search="employees-table"
                />

                <select name="role" class="form-control !w-auto min-w-48" data-auto-submit>
                    <option value="">Semua Role (Level 1–7)</option>
                    @foreach (UserRole::options() as $val => $label)
                        <option value="{{ $val }}" @selected($selectedRole === $val)>{{ $label }}</option>
                    @endforeach
                </select>

                <select name="division_id" class="form-control !w-auto min-w-48" data-auto-submit>
                    <option value="">Semua Bidang Divisi</option>
                    @foreach ($divisions as $div)
                        <option value="{{ $div->id }}" @selected((int) $selectedDivisionId === (int) $div->id)>{{ $div->name }}</option>
                    @endforeach
                </select>

                <select name="job_position_id" class="form-control !w-auto min-w-52" data-auto-submit>
                    <option value="">Semua Jabatan</option>
                    @foreach ($filterJobPositions as $pos)
                        <option value="{{ $pos->id }}" @selected((int) $selectedPositionId === (int) $pos->id)>
                            {{ $pos->name }} ({{ $pos->role->label() }})
                        </option>
                    @endforeach
                </select>

                @if ($search || $selectedRole || $selectedDivisionId || $selectedPositionId)
                    <a href="{{ route('admin.employees.index') }}" class="btn btn-secondary btn-sm">Reset Filter</a>
                @endif
            </form>
        @else
            <div class="filter-bar justify-between">
                <x-ui.search-input
                    :value="$search"
                    placeholder="Cari nama, jabatan, atau username..."
                    class="max-w-sm"
                    data-table-search="employees-table"
                />
                <span class="text-xs font-medium text-slate-500">Total: {{ $employees->count() }} anggota tim</span>
            </div>
        @endif

        @if ($employees->isEmpty())
            <x-ui.empty-state
                title="Tidak ada data akun"
                description="Coba ubah filter pencarian atau tambahkan akun baru."
                guide-title="Aturan Hierarki Akun &amp; Jabatan"
                guide="Saat menambahkan akun baru, pilih Role &amp; Bidang Divisi terlebih dahulu maka daftar Jabatan otomatis aktif dan tersaring sesuai divisi yang dipilih. Direksi mengelola Level 1–5; Owner berwenang hingga Level 7."
            />
        @else
            <div class="table-container">
                <table id="employees-table" class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Profil</th>
                            <th>Bidang / Divisi</th>
                            <th>Jabatan &amp; Level</th>
                            <th>Role</th>
                            <th>Username</th>
                            <th>Email</th>
                            @if (auth()->user()->isBoss())
                                <th class="text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <x-ui.avatar :user="$employee" size="md" />
                                        <span class="font-medium text-slate-900">{{ $employee->name }}</span>
                                    </div>
                                </td>
                                <td class="text-slate-700">{{ $employee->division_name }}</td>
                                <td>
                                    <p class="font-medium text-slate-800">{{ $employee->display_job }}</p>
                                    @if ($employee->level_label)
                                        <p class="text-[11px] text-slate-500">{{ $employee->level_label }}</p>
                                    @endif
                                </td>
                                <td>
                                    <x-ui.badge :tone="$employee->role->badgeTone()">
                                        {{ $employee->role->label() }}
                                    </x-ui.badge>
                                </td>
                                <td>{{ $employee->username }}</td>
                                <td>{{ $employee->email }}</td>
                                @if (auth()->user()->isBoss())
                                    <td class="text-right whitespace-nowrap">
                                        @if (auth()->user()->role->canManageRole($employee->role))
                                            <div class="inline-flex items-center gap-1.5">
                                                <button
                                                    type="button"
                                                    class="btn btn-success btn-sm"
                                                    title="Ubah Akun, Foto & Jabatan"
                                                    data-modal-open="employee-modal"
                                                    data-modal-title="Ubah Akun, Foto & Jabatan"
                                                    data-modal-action="{{ route('admin.employees.update', $employee) }}"
                                                    data-modal-method="PUT"
                                                    data-modal-fill="{{ json_encode([
                                                        'name' => $employee->name,
                                                        'username' => $employee->username,
                                                        'email' => $employee->email,
                                                        'role' => $employee->role->value,
                                                        'division_id' => $employee->division_id ?? '',
                                                        'job_position_id' => $employee->job_position_id ?? '',
                                                        'password' => '',
                                                        'avatar' => '',
                                                    ]) }}"
                                                >
                                                    <x-ui.icon name="pencil" class="w-4 h-4" />
                                                </button>

                                                @if (auth()->id() !== $employee->id)
                                                    <form method="POST" action="{{ route('admin.employees.destroy', $employee) }}" data-confirm="Yakin ingin menghapus akun {{ $employee->name }}?">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-danger btn-sm" title="Hapus Akun">
                                                            <x-ui.icon name="trash" class="w-4 h-4" />
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-xs text-slate-400">Terbatas</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    @if (auth()->user()->isBoss())
        <x-ui.modal id="employee-modal" title="Kelola Akun">
            <form method="POST" action="{{ route('admin.employees.store') }}" enctype="multipart/form-data" class="space-y-4" data-position-cascade>
                @csrf
                <input type="hidden" name="_method" value="POST">

                <x-form.field name="name" label="Nama Lengkap" required />
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <x-form.field name="username" label="Username" required />
                    <x-form.field name="email" label="Email" type="email" required />
                </div>

                <x-form.field
                    name="role"
                    label="Role Akses"
                    type="select"
                    :options="$manageableRoles"
                    data-role-select
                    required
                />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="form-group">
                        <label for="division_id" class="form-label">Bidang / Divisi</label>
                        <select id="division_id" name="division_id" class="form-control" data-division-select required>
                            <option value="">-- Pilih Bidang Terlebih Dahulu --</option>
                            @foreach ($divisions as $div)
                                <option value="{{ $div->id }}">{{ $div->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="job_position_id" class="form-label">Jabatan Pekerjaan</label>
                        <select id="job_position_id" name="job_position_id" class="form-control" data-position-select disabled required>
                            <option value="">-- Pilih Jabatan --</option>
                            @foreach ($jobPositions as $pos)
                                <option value="{{ $pos->id }}" data-role="{{ $pos->role->value }}" data-division="{{ $pos->division_id }}">
                                    {{ $pos->name }} ({{ $pos->career_level?->shortLabel() }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <x-form.field name="avatar" label="Foto Profil Akun (Opsional)" type="file" accept=".jpg,.jpeg,.png,.webp" />
                <x-form.field
                    name="password"
                    label="Password"
                    type="password"
                    hint="(Kosongkan jika tidak ingin mengubah)"
                    data-password-hint
                />

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </x-ui.modal>
    @endif
</x-layouts.app>
