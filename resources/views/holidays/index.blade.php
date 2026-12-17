<x-layouts.app title="Kalender Libur Nasional">
    <x-ui.page-header
        title="Hari Libur Nasional &amp; Cuti Bersama"
        subtitle="Tanggal merah yang terdaftar otomatis dikecualikan dari perhitungan hari kerja pada pengajuan cuti."
    >
        <x-slot:actions>
            <button type="button" class="btn btn-primary" data-modal-open="create-holiday-modal">
                <x-ui.icon name="plus" class="w-4 h-4" />
                Tambah Hari Libur
            </button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <form method="GET" class="filter-bar justify-between">
            <div class="flex items-center gap-2">
                <label for="holiday_year" class="text-xs font-medium text-slate-600 dark:text-slate-300">Tahun:</label>
                <select id="holiday_year" name="year" class="form-control !w-auto min-w-28" data-auto-submit>
                    @for ($y = now()->year - 1; $y <= now()->year + 2; $y++)
                        <option value="{{ $y }}" @selected((int) $selectedYear === $y)>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <span class="text-xs text-slate-500 dark:text-slate-400">{{ $holidays->total() }} tanggal merah terdaftar</span>
        </form>

        @if ($holidays->isEmpty())
            <x-ui.empty-state title="Belum ada jadwal libur tahun {{ $selectedYear }}" description="Tambahkan tanggal merah nasional atau cuti bersama perusahaan." />
        @else
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Nama Hari Libur</th>
                            <th>Jenis</th>
                            <th>Keterangan</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($holidays as $holiday)
                            <tr>
                                <td class="whitespace-nowrap font-semibold text-slate-900 dark:text-white">
                                    {{ $holiday->holiday_date->locale('id')->translatedFormat('l, d F Y') }}
                                </td>
                                <td class="font-medium">{{ $holiday->name }}</td>
                                <td>
                                    <x-ui.badge :tone="$holiday->is_national ? 'danger' : 'purple'">
                                        {{ $holiday->is_national ? 'Libur Nasional' : 'Libur Perusahaan' }}
                                    </x-ui.badge>
                                </td>
                                <td class="text-xs text-slate-500 dark:text-slate-400">{{ $holiday->description ?: '-' }}</td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('holidays.destroy', $holiday) }}" data-confirm="Hapus hari libur {{ $holiday->name }}?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-soft-danger btn-sm" title="Hapus">
                                            <x-ui.icon name="trash" class="w-4 h-4" />
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-ui.pagination :paginator="$holidays" />
        @endif
    </x-ui.card>

    <x-ui.modal id="create-holiday-modal" title="Tambah Tanggal Merah / Hari Libur">
        <form method="POST" action="{{ route('holidays.store') }}" class="space-y-4">
            @csrf
            <x-form.field name="holiday_date" label="Tanggal Libur" type="date" required />
            <x-form.field name="name" label="Nama Hari Libur" placeholder="Contoh: Hari Raya Idul Fitri" required />
            <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                <input type="hidden" name="is_national" value="0">
                <input type="checkbox" name="is_national" value="1" checked class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>Termasuk Hari Libur Nasional</span>
            </label>
            <x-form.field name="description" label="Keterangan (Opsional)" placeholder="Catatan cuti bersama / kebijakan perusahaan..." />
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </x-ui.modal>
</x-layouts.app>
