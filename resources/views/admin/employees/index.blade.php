@use('App\Enums\EmploymentType')
@use('App\Enums\UserRole')

@php
    $viewer = auth()->user();
    $canManageAccounts = $viewer->isEmployeeManager();
    $pageTitle = match (true) {
        $viewer->isBoss() => 'Data Akun, Struktur Role &amp; Jabatan',
        $viewer->isHrd() => 'HRD: Rekrutmen, Profil &amp; Data Staf (Level 1–4)',
        $viewer->isGeneralManager() => 'Anggota Tim (Lintas Divisi)',
        default => 'Anggota Tim (' . $viewer->division_name . ')',
    };
    $pageSubtitle = match (true) {
        $viewer->isBoss() => 'Filter berdasarkan level role (Level 1–7), bidang divisi, atau jabatan. Direksi mengelola Level 1–5; Owner hingga Direksi.',
        $viewer->isHrd() => 'HRD mengelola rekrutmen, pengisian profil kepegawaian (NIP, kontrak, kuota cuti), mutasi, dan pemberhentian staf (Level 1–4).',
        default => 'Daftar anggota tim yang berada di bawah wewenang Anda.',
    };
@endphp

<x-layouts.app :title="$canManageAccounts ? 'Manajemen Staf &amp; Profil' : 'Data Tim'">
    <x-ui.page-header :title="$pageTitle" :subtitle="$pageSubtitle">
        <x-slot:actions>
            @if ($viewer->isBoss())
                <a href="{{ route('boss.positions.index') }}" class="btn btn-secondary">Kelola Bidang &amp; Jabatan</a>
            @endif
            @if ($canManageAccounts)
                <button
                    type="button"
                    class="btn btn-primary"
                    data-modal-open="employee-modal"
                    data-modal-title="{{ $viewer->isHrd() ? 'Rekrut &amp; Isi Profil Karyawan Baru' : 'Tambah Akun Baru' }}"
                    data-modal-action="{{ route('admin.employees.store') }}"
                    data-modal-method="POST"
                    data-modal-fill="{{ json_encode([
                        'employee_code' => '',
                        'name' => '',
                        'username' => '',
                        'email' => '',
                        'gender' => 'L',
                        'phone' => '',
                        'employment_type' => 'Tetap',
                        'joined_at' => today()->toDateString(),
                        'contract_ends_at' => '',
                        'annual_leave_quota' => 12,
                        'role' => 'karyawan',
                        'division_id' => '',
                        'job_position_id' => '',
                        'password' => '',
                        'avatar' => '',
                    ]) }}"
                >
                    <x-ui.icon name="plus" class="w-4 h-4" />
                    {{ $viewer->isHrd() ? 'Rekrut Staf Baru' : 'Tambah Akun' }}
                </button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($expiringContracts->isNotEmpty())
        <div class="alert-banner alert-danger">
            <div class="flex items-center gap-2.5">
                <x-ui.icon name="warning" class="w-5 h-5 shrink-0" />
                <span>
                    <strong>Pengingat HRD:</strong> {{ $expiringContracts->count() }} kontrak / masa PKL berakhir dalam 30 hari
                    ({{ $expiringContracts->pluck('name')->join(', ') }}).
                </span>
            </div>
        </div>
    @endif

    <x-ui.card>
        @if ($canManageAccounts)
            <form method="GET" class="filter-bar">
                <x-ui.search-input :value="$search" placeholder="Cari nama, NIP, username, atau email..." data-table-search="employees-table" />

                <select name="role" class="form-control !w-auto min-w-44" data-auto-submit>
                    <option value="">{{ $viewer->isBoss() ? 'Semua Role (L1–7)' : 'Semua Role Staf (L1–4)' }}</option>
                    @foreach ($manageableRoles as $val => $label)
                        <option value="{{ $val }}" @selected($selectedRole === $val)>{{ $label }}</option>
                    @endforeach
                </select>

                <select name="division_id" class="form-control !w-auto min-w-44" data-auto-submit>
                    <option value="">Semua Bidang Divisi</option>
                    @foreach ($divisions as $div)
                        <option value="{{ $div->id }}" @selected((int) $selectedDivisionId === (int) $div->id)>{{ $div->name }}</option>
                    @endforeach
                </select>

                <select name="job_position_id" class="form-control !w-auto min-w-48" data-auto-submit>
                    <option value="">Semua Jabatan</option>
                    @foreach ($filterJobPositions as $pos)
                        <option value="{{ $pos->id }}" @selected((int) $selectedPositionId === (int) $pos->id)>
                            {{ $pos->name }} ({{ $pos->role->label() }})
                        </option>
                    @endforeach
                </select>

                @if ($search || $selectedRole || $selectedDivisionId || $selectedPositionId)
                    <a href="{{ route('admin.employees.index') }}" class="btn btn-secondary btn-sm">Reset</a>
                @endif
            </form>
        @else
            <div class="filter-bar justify-between">
                <x-ui.search-input :value="$search" placeholder="Cari nama, jabatan, atau username..." class="max-w-sm" data-table-search="employees-table" />
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Total: {{ $employees->total() }} anggota tim</span>
            </div>
        @endif

        @if ($employees->isEmpty())
            <x-ui.empty-state
                title="Tidak ada data staf / akun"
                description="Coba ubah filter pencarian atau tambahkan karyawan baru."
                guide-title="Aturan Hierarki Akun &amp; Jabatan"
                guide="Saat menambahkan akun baru, pilih Role &amp; Bidang Divisi terlebih dahulu maka daftar Jabatan otomatis tersaring sesuai bidangnya. HRD berwenang mengelola Level 1–4; Direksi Level 1–5; Owner hingga Level 7."
            />
        @else
            <div class="table-container">
                <table id="employees-table" class="data-table">
                    <thead>
                        <tr>
                            <th>Profil &amp; NIP</th>
                            <th>Bidang / Divisi</th>
                            <th>Jabatan &amp; Status</th>
                            <th>Role</th>
                            <th>Kontak &amp; Kuota</th>
                            @if ($canManageAccounts)
                                <th class="text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <x-ui.avatar :user="$employee" size="md" />
                                        <div>
                                            <p class="font-medium text-slate-900 dark:text-white">{{ $employee->name }}</p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                                {{ $employee->employee_code ?: $employee->username }} &bull; {{ $employee->isFemale() ? 'Perempuan' : 'Laki-laki' }}
                                            </p>
                                            @if ($employee->attendance_locked_reason)
                                                <x-ui.badge tone="warning">Absen Terkunci</x-ui.badge>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="text-xs text-slate-700 dark:text-slate-300">{{ $employee->division_name }}</td>
                                <td>
                                    <p class="font-medium text-slate-900 dark:text-white">{{ $employee->display_job }}</p>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-1">
                                        @if ($employee->employment_type)
                                            <x-ui.badge :tone="$employee->employment_type->badgeTone()">{{ $employee->employment_type->value }}</x-ui.badge>
                                        @endif
                                        @if ($employee->contract_ends_at)
                                            <span class="text-[11px] text-amber-600 dark:text-amber-400">s/d {{ $employee->contract_ends_at->format('d M Y') }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <x-ui.badge :tone="$employee->role->badgeTone()">{{ $employee->role->label() }}</x-ui.badge>
                                </td>
                                <td class="text-xs">
                                    <p class="font-medium text-slate-800 dark:text-slate-200">{{ $employee->username }}</p>
                                    <p class="text-slate-500 dark:text-slate-400">{{ $employee->email }}</p>
                                    <p class="text-[11px] text-slate-400">Kuota Cuti: {{ $employee->annual_leave_quota ?? 12 }} hr</p>
                                </td>
                                @if ($canManageAccounts)
                                    <td class="text-right whitespace-nowrap">
                                        @if ($viewer->role->canManageRole($employee->role))
                                            <div class="inline-flex items-center gap-1.5">
                                                @if ($viewer->isHrd() && $employee->attendance_locked_reason)
                                                    <form method="POST" action="{{ route('admin.recaps.unlock', $employee) }}" data-confirm="Buka akses absen hari ini untuk {{ $employee->name }}?">
                                                        @csrf
                                                        <button type="submit" class="btn btn-soft-warning btn-sm" title="Buka Kunci Absensi">
                                                            <x-ui.icon name="unlock" class="w-4 h-4" />
                                                        </button>
                                                    </form>
                                                @endif

                                                <button
                                                    type="button"
                                                    class="btn btn-secondary btn-sm"
                                                    title="Ubah Profil, Foto & Jabatan"
                                                    data-modal-open="employee-modal"
                                                    data-modal-title="Ubah Profil, Foto &amp; Jabatan"
                                                    data-modal-action="{{ route('admin.employees.update', $employee) }}"
                                                    data-modal-method="PUT"
                                                    data-modal-fill="{{ json_encode([
                                                        'employee_code' => $employee->employee_code ?? '',
                                                        'name' => $employee->name,
                                                        'username' => $employee->username,
                                                        'email' => $employee->email,
                                                        'gender' => $employee->gender ?? 'L',
                                                        'phone' => $employee->phone ?? '',
                                                        'employment_type' => $employee->employment_type?->value ?? 'Tetap',
                                                        'joined_at' => $employee->joined_at?->toDateString() ?? '',
                                                        'contract_ends_at' => $employee->contract_ends_at?->toDateString() ?? '',
                                                        'annual_leave_quota' => $employee->annual_leave_quota ?? 12,
                                                        'role' => $employee->role->value,
                                                        'division_id' => $employee->division_id ?? '',
                                                        'job_position_id' => $employee->job_position_id ?? '',
                                                        'password' => '',
                                                        'avatar' => '',
                                                    ]) }}"
                                                >
                                                    <x-ui.icon name="pencil" class="w-3.5 h-3.5" />
                                                    Edit
                                                </button>

                                                @if (auth()->id() !== $employee->id)
                                                    <form method="POST" action="{{ route('admin.employees.destroy', $employee) }}" data-confirm="Yakin ingin memberhentikan / menghapus data {{ $employee->name }}?">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-soft-danger btn-sm" title="Pecat / Hapus Staf">
                                                            <x-ui.icon name="trash" class="w-3.5 h-3.5" />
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
            <x-ui.pagination :paginator="$employees" />
        @endif
    </x-ui.card>

    @if ($canManageAccounts)
        <x-ui.modal id="employee-modal" title="Kelola Profil &amp; Akun" wide>
            <form method="POST" action="{{ route('admin.employees.store') }}" enctype="multipart/form-data" class="space-y-4" data-position-cascade>
                @csrf
                <input type="hidden" name="_method" value="POST">

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <x-form.field name="employee_code" label="Kode / NIP (Opsional)" placeholder="Otomatis jika kosong" />
                    <div class="sm:col-span-2">
                        <x-form.field name="name" label="Nama Lengkap" required />
                    </div>
                    <x-form.field
                        name="gender"
                        label="Jenis Kelamin"
                        type="select"
                        :options="['L' => 'Laki-laki', 'P' => 'Perempuan']"
                        required
                    />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <x-form.field name="username" label="Username" required />
                    <x-form.field name="email" label="Email" type="email" required />
                    <x-form.field name="phone" label="No. HP (Opsional)" placeholder="08xx-xxxx-xxxx" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <x-form.field name="employment_type" label="Status Kerja" type="select" :options="EmploymentType::options()" value="Tetap" />
                    <x-form.field name="joined_at" label="Tgl Masuk" type="date" />
                    <x-form.field name="contract_ends_at" label="Akhir Kontrak / PKL" type="date" />
                    <x-form.field name="annual_leave_quota" label="Kuota Cuti / Thn" type="number" value="12" />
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
                                <option value="{{ $div->id }}" data-division-scope="{{ $div->scope ?? 'operational' }}">{{ $div->name }}</option>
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

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <x-form.field name="avatar" label="Foto Profil Akun (Opsional)" type="file" accept=".jpg,.jpeg,.png,.webp" />
                    <x-form.field
                        name="password"
                        label="Password"
                        type="password"
                        hint="(Kosongkan jika tidak mengubah)"
                        data-password-hint
                    />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </x-ui.modal>
    @endif
</x-layouts.app>
