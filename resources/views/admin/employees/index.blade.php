@use('App\Enums\UserRole')

<x-layouts.app :title="auth()->user()->isSuperAdmin() ? 'Kelola Akun, Foto & Jabatan' : 'Data Karyawan'">
    <x-ui.page-header
        :title="auth()->user()->isSuperAdmin() ? 'Kelola Akun, Foto & Jabatan' : 'Daftar Karyawan'"
        :subtitle="auth()->user()->isSuperAdmin() ? 'Atur akun login, foto profil, role akses, dan nama jabatan sesuai posisi kerja.' : 'Daftar akun karyawan aktif beserta nama jabatan masing-masing.'"
    >
        <x-slot:actions>
            @if (auth()->user()->isSuperAdmin())
                <button
                    type="button"
                    class="btn btn-primary"
                    data-modal-open="employee-modal"
                    data-modal-title="Tambah Akun & Jabatan Baru"
                    data-modal-action="{{ route('admin.employees.store') }}"
                    data-modal-method="POST"
                    data-modal-fill="{{ json_encode(['name' => '', 'username' => '', 'email' => '', 'role' => 'karyawan', 'job_title' => '', 'password' => '', 'avatar' => '']) }}"
                >
                    <x-ui.icon name="plus" class="w-4 h-4" />
                    Tambah Akun
                </button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <form method="GET" class="flex items-center gap-2 max-w-sm w-full">
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama, jabatan, atau username..."
                    class="form-control"
                    data-table-search="employees-table"
                >
                <button type="submit" class="btn btn-secondary">Cari</button>
            </form>
            <span class="text-xs text-slate-500">Total: {{ $employees->count() }} akun</span>
        </div>

        @if ($employees->isEmpty())
            <x-ui.empty-state title="Tidak ada data akun" description="Coba ubah kata kunci pencarian atau tambah akun baru." />
        @else
            <div class="table-container">
                <table id="employees-table" class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Profil</th>
                            <th>Jabatan</th>
                            <th>Role Sistem</th>
                            <th>Username</th>
                            <th>Email</th>
                            @if (auth()->user()->isSuperAdmin())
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
                                <td class="font-medium text-slate-800">{{ $employee->display_job }}</td>
                                <td>
                                    <x-ui.badge :tone="$employee->role->badgeTone()">
                                        {{ $employee->role->label() }}
                                    </x-ui.badge>
                                </td>
                                <td>{{ $employee->username }}</td>
                                <td>{{ $employee->email }}</td>
                                @if (auth()->user()->isSuperAdmin())
                                    <td class="text-right whitespace-nowrap">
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
                                                    'job_title' => $employee->job_title ?? $employee->role->label(),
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
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    @if (auth()->user()->isSuperAdmin())
        <x-ui.modal id="employee-modal" title="Kelola Akun">
            <form method="POST" action="{{ route('admin.employees.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="_method" value="POST">

                <x-form.field name="name" label="Nama Lengkap" required />
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <x-form.field name="username" label="Username" required />
                    <x-form.field name="email" label="Email" type="email" required />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <x-form.field name="role" label="Role Akses" type="select" :options="UserRole::options()" required />
                    <x-form.field name="job_title" label="Nama Jabatan" placeholder="Misal: Project Manajer / Manajer Accounting" required />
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
