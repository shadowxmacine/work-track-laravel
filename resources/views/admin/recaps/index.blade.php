@php
    $viewer = auth()->user();
    $canUnlock = in_array($viewer->role->value, ['manajer', 'general_manager', 'hrd'], true);
@endphp

<x-layouts.app title="Rekap Karyawan">
    <x-ui.page-header
        :title="($viewer->isBoss() || $viewer->role->isMultiDivisionLeader()) ? 'Rekap Karyawan Lintas Bidang' : 'Rekap Karyawan Bidang ' . $viewer->division_name"
        subtitle="Pilih karyawan untuk melihat histori detail, membuka kunci absensi, atau mengunduh laporan Excel."
    />

    @if (($alphaAlerts ?? collect())->isNotEmpty())
        <div class="alert-banner alert-danger">
            <div class="flex items-center gap-2">
                <x-ui.icon name="warning" class="w-5 h-5 shrink-0" />
                <span><strong>Perhatian Alpha:</strong> {{ $alphaAlerts->count() }} staf belum absen melewati batas 10:00 WIB ({{ $alphaAlerts->pluck('name')->join(', ') }}).</span>
            </div>
            <a href="{{ route('dashboard') }}#alpha-alerts" class="btn btn-secondary btn-sm">Tinjau di Dashboard</a>
        </div>
    @endif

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

            <span class="text-xs font-medium text-slate-500 dark:text-slate-400 ml-auto">Menampilkan {{ $employees->total() }} karyawan</span>
        </form>

        @if ($employees->isEmpty())
            <x-ui.empty-state
                title="Tidak ada data karyawan"
                description="Tidak ditemukan karyawan pada bidang/pencarian yang dipilih."
                guide-title="Pantauan Rekap &amp; Ekspor Excel"
                guide="Setiap anggota tim menampilkan ringkasan jumlah Absen, Lembur, Aktivitas, dan Tugas. Klik Absen, Lembur, atau Aktivitas untuk melihat histori per bulan dan ekspor Excel."
            />
        @else
            <div class="table-container">
                <table id="recaps-table" class="data-table">
                    <thead>
                        <tr>
                            <th>Karyawan</th>
                            <th>Bidang &amp; Jabatan</th>
                            <th>Ringkasan Rekap</th>
                            <th class="text-right">Lihat Detail / Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <x-ui.avatar :user="$employee" />
                                        <div>
                                            <p class="font-medium text-slate-900 dark:text-white">{{ $employee->name }}</p>
                                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $employee->employee_code ?: $employee->username }}</p>
                                            @if ($employee->attendance_locked_reason)
                                                <x-ui.badge tone="warning">Absensi Terkunci</x-ui.badge>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <p class="font-medium text-slate-800 dark:text-slate-200">{{ $employee->display_job }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $employee->division_name }}</p>
                                </td>
                                <td>
                                    <div class="flex flex-wrap gap-1.5 text-xs text-slate-600 dark:text-slate-300">
                                        <span class="rounded-md bg-slate-100 dark:bg-slate-800 px-2 py-0.5 font-medium">{{ $employee->attendances_count }} Absen</span>
                                        <span class="rounded-md bg-slate-100 dark:bg-slate-800 px-2 py-0.5 font-medium">{{ $employee->overtimes_count }} Lembur</span>
                                        <span class="rounded-md bg-slate-100 dark:bg-slate-800 px-2 py-0.5 font-medium">{{ $employee->activities_count }} Aktivitas</span>
                                        <span class="rounded-md bg-slate-100 dark:bg-slate-800 px-2 py-0.5 font-medium">{{ $employee->tasks_count }} Tugas</span>
                                    </div>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if ($canUnlock && ($employee->attendance_locked_reason || ($alphaAlerts ?? collect())->contains('id', $employee->id)))
                                            <form method="POST" action="{{ route('admin.recaps.unlock', $employee) }}" data-confirm="Buka akses absensi hari ini untuk {{ $employee->name }}?">
                                                @csrf
                                                <button type="submit" class="btn btn-soft-warning btn-sm" title="Buka Akses Absen">
                                                    <x-ui.icon name="unlock" class="w-3.5 h-3.5" />
                                                    Buka Absen
                                                </button>
                                            </form>
                                        @endif
                                        <a href="{{ route('admin.recaps.attendance', $employee) }}" class="btn btn-secondary btn-sm">Absen</a>
                                        <a href="{{ route('admin.recaps.overtime', $employee) }}" class="btn btn-secondary btn-sm">Lembur</a>
                                        <a href="{{ route('admin.recaps.activity', $employee) }}" class="btn btn-secondary btn-sm">Aktivitas</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-ui.pagination :paginator="$employees" />
        @endif
    </x-ui.card>
</x-layouts.app>
