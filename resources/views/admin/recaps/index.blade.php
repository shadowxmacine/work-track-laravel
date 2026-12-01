<x-layouts.app title="Rekap Karyawan">
    <x-ui.page-header
        title="Rekap Absensi, Lembur & Aktivitas"
        subtitle="Pilih karyawan untuk melihat histori detail atau mengunduh laporan Excel."
    />

    <x-ui.card>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <form method="GET" class="flex items-center gap-2 max-w-sm w-full">
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama, jabatan, atau username..."
                    class="form-control"
                    data-table-search="recaps-table"
                >
                <button type="submit" class="btn btn-secondary">Cari</button>
            </form>
            <span class="text-xs text-slate-500">Menampilkan {{ $employees->count() }} karyawan</span>
        </div>

        @if ($employees->isEmpty())
            <x-ui.empty-state title="Tidak ada data karyawan" description="Tambahkan akun karyawan terlebih dahulu di menu Data Akun." />
        @else
            <div class="table-container">
                <table id="recaps-table" class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Karyawan</th>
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
