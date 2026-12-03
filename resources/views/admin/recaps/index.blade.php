<x-layouts.app title="Rekap Karyawan">
    <x-ui.page-header
        :title="(auth()->user()->isBoss() || auth()->user()->isGeneralManager()) ? 'Rekap Karyawan Lintas Bidang' : 'Rekap Karyawan Bidang ' . auth()->user()->division_name"
        subtitle="Pilih karyawan untuk melihat histori detail atau mengunduh laporan Excel."
    />

    <x-ui.card>
        <form method="GET" class="filter-bar justify-between">
            <x-ui.search-input
                :value="$search"
                placeholder="Cari nama, jabatan, atau username..."
                class="max-w-sm"
                data-table-search="recaps-table"
            />

            @if ($divisions->isNotEmpty())
                <select name="division_id" class="form-control !w-auto min-w-52" data-auto-submit>
                    <option value="">Semua Bidang Divisi</option>
                    @foreach ($divisions as $div)
                        <option value="{{ $div->id }}" @selected((int) $selectedDivisionId === (int) $div->id)>{{ $div->name }}</option>
                    @endforeach
                </select>
            @endif

            @if ($search || $selectedDivisionId)
                <a href="{{ route('admin.recaps.index') }}" class="btn btn-secondary btn-sm">Reset</a>
            @endif

            <span class="text-xs font-medium text-slate-500 ml-auto">Menampilkan {{ $employees->count() }} karyawan</span>
        </form>

        @if ($employees->isEmpty())
            <x-ui.empty-state
                title="Tidak ada data karyawan"
                description="Tidak ditemukan karyawan pada bidang/pencarian yang dipilih."
                guide-title="Pantauan Rekap &amp; Ekspor Excel"
                guide="Setiap anggota tim di bawah wewenang Anda menampilkan ringkasan jumlah Absen, Lembur, Aktivitas, dan Tugas. Klik tombol Absen, Lembur, atau Aktivitas untuk melihat histori per bulan dan ekspor Excel."
            />
        @else
            <div class="table-container">
                <table id="recaps-table" class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Karyawan</th>
                            <th>Bidang</th>
                            <th>Jabatan</th>
                            <th>Total Rekap</th>
                            <th class="text-right">Lihat Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <x-ui.avatar :user="$employee" />
                                        <div>
                                            <p class="font-medium text-slate-900">{{ $employee->name }}</p>
                                            <p class="text-xs text-slate-500">{{ $employee->username }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-xs text-slate-600">{{ $employee->division_name }}</td>
                                <td>{{ $employee->display_job }}</td>
                                <td>
                                    <div class="flex flex-wrap gap-1.5">
                                        <x-ui.badge tone="success">{{ $employee->attendances_count }} Absen</x-ui.badge>
                                        <x-ui.badge tone="warning">{{ $employee->overtimes_count }} Lembur</x-ui.badge>
                                        <x-ui.badge tone="info">{{ $employee->activities_count }} Aktivitas</x-ui.badge>
                                        <x-ui.badge tone="purple">{{ $employee->tasks_count }} Tugas</x-ui.badge>
                                    </div>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('admin.recaps.attendance', $employee) }}" class="btn btn-success btn-sm" title="Rekap Absensi">
                                            <x-ui.icon name="calendar" class="w-4 h-4" />
                                            Absen
                                        </a>
                                        <a href="{{ route('admin.recaps.overtime', $employee) }}" class="btn btn-warning btn-sm" title="Rekap Lembur">
                                            <x-ui.icon name="clock" class="w-4 h-4" />
                                            Lembur
                                        </a>
                                        <a href="{{ route('admin.recaps.activity', $employee) }}" class="btn btn-primary btn-sm" title="Rekap Aktivitas">
                                            <x-ui.icon name="clipboard" class="w-4 h-4" />
                                            Aktivitas
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
</x-layouts.app>
