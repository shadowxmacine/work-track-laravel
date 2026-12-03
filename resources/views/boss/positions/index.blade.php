@use('App\Enums\CareerLevel')
@use('App\Enums\UserRole')

<x-layouts.app title="Kelola Bidang & Jabatan">
    <x-ui.page-header
        title="Kelola Bidang Divisi &amp; Jabatan"
        subtitle="Kelola daftar bidang divisi beserta jenjang jabatan (Level 1–7) untuk seluruh struktur organisasi."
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

    <x-ui.card>
        <form method="GET" class="filter-bar justify-between">
            <x-ui.search-input placeholder="Cari nama jabatan, divisi, atau level..." class="max-w-sm" data-table-search="positions-table" />

            <select name="division_id" class="form-control !w-auto min-w-60" data-auto-submit>
                <option value="">Semua Bidang / Divisi</option>
                @foreach ($divisions as $div)
                    <option value="{{ $div->id }}" @selected((int) $selectedDivisionId === (int) $div->id)>{{ $div->name }}</option>
                @endforeach
            </select>

            @if ($selectedDivisionId)
                <a href="{{ route('boss.positions.index') }}" class="btn btn-secondary btn-sm">Reset</a>
            @endif

            <span class="text-xs font-medium text-slate-500 ml-auto">Total: {{ $positions->count() }} jabatan pada {{ $divisions->count() }} divisi</span>
        </form>

        @if ($positions->isEmpty())
            <x-ui.empty-state
                title="Belum ada jabatan"
                description="Klik tombol Tambah Jabatan untuk membuat jabatan baru pada divisi yang dipilih."
                guide-title="Struktur Bidang Divisi &amp; Jenjang Jabatan"
                guide="Tambahkan divisi terlebih dahulu bila diperlukan, lalu klik Tambah Jabatan. Pilihan Role dan Jenjang Level 1–7 akan aktif setelah Anda memilih Bidang / Divisi tujuan."
            >
                <button type="button" class="btn btn-primary btn-sm" data-modal-open="create-position-modal">Tambah Jabatan</button>
            </x-ui.empty-state>
        @else
            <div class="table-container">
                <table id="positions-table" class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Bidang / Divisi</th>
                            <th>Nama Jabatan</th>
                            <th>Jenjang Level</th>
                            <th>Role</th>
                            <th>Pengguna</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($positions as $pos)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="font-medium text-slate-800">{{ $pos->division->name }}</td>
                                <td class="font-semibold text-slate-900">{{ $pos->name }}</td>
                                <td class="text-xs text-slate-600">{{ $pos->career_level?->shortLabel() ?? '-' }}</td>
                                <td>
                                    <x-ui.badge :tone="$pos->role->badgeTone()">{{ $pos->role->label() }}</x-ui.badge>
                                </td>
                                <td>{{ $pos->users_count }} akun</td>
                                <td class="text-right">
                                    @if ($pos->users_count === 0)
                                        <form method="POST" action="{{ route('boss.positions.destroy', $pos) }}" data-confirm="Hapus jabatan {{ $pos->name }}?">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" title="Hapus Jabatan">
                                                <x-ui.icon name="trash" class="w-4 h-4" />
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">Dipakai</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <x-ui.modal id="create-division-modal" title="Tambah Bidang / Divisi Baru">
        <form method="POST" action="{{ route('boss.divisions.store') }}" class="space-y-4">
            @csrf
            <x-form.field name="name" label="Nama Bidang / Divisi" placeholder="Contoh: Marketing & Desain" required />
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
                    @foreach ($divisions as $div)
                        <option value="{{ $div->id }}">{{ $div->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="pos_role" class="form-label">Tingkat Role</label>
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
