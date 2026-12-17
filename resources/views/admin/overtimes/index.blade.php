<x-layouts.app title="Beri Jam Lembur">
    @php
        $isGeneralManager = auth()->user()->isGeneralManager();
        $overtimeTitle = $isGeneralManager
            ? 'Penugasan Jam Lembur Lintas Divisi'
            : 'Penugasan Jam Lembur Bidang ' . auth()->user()->division_name;
    @endphp
    <x-ui.page-header
        :title="$overtimeTitle"
        subtitle="Berikan jam lembur kepada karyawan sesuai wewenang dan kebutuhan operasional atau proyek."
    >
        <x-slot:actions>
            <button type="button" class="btn btn-primary" data-modal-open="assign-overtime-modal">
                <x-ui.icon name="plus" class="w-4 h-4" />
                Beri Jam Lembur
            </button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        @php
            $employeeOptions = $employees->mapWithKeys(fn ($e) => [$e->id => "{$e->name} ({$e->display_job})"])->all();
        @endphp

        <form method="GET" class="filter-bar">
            <x-ui.search-input placeholder="Cari agenda, nota dinas, atau nama..." data-table-search="overtimes-table" />

            @if ($divisions->isNotEmpty())
                <select name="division_id" class="form-control !w-auto min-w-52" data-auto-submit>
                    <option value="">Semua Bidang Divisi</option>
                    @foreach ($divisions as $div)
                        <option value="{{ $div->id }}" @selected((int) $selectedDivisionId === (int) $div->id)>{{ $div->name }}</option>
                    @endforeach
                </select>
            @endif

            <select name="employee_id" class="form-control !w-auto min-w-52" data-auto-submit>
                <option value="">Semua Karyawan</option>
                @foreach ($employeeOptions as $id => $label)
                    <option value="{{ $id }}" @selected((int) $selectedEmployeeId === (int) $id)>{{ $label }}</option>
                @endforeach
            </select>
            @if ($selectedEmployeeId || $selectedDivisionId)
                <a href="{{ url()->current() }}" class="btn btn-secondary btn-sm">Reset</a>
            @endif
        </form>

        @if ($overtimes->isEmpty())
            <x-ui.empty-state
                title="Belum ada penugasan lembur"
                description="Klik tombol Beri Jam Lembur untuk menugaskan lembur ke karyawan."
                guide-title="Alur Penugasan Jam Lembur"
                guide="Manajer &amp; General Manager dapat memberikan jadwal lembur lengkap dengan jam mulai/selesai, agenda, dan nota dinas. Total jam di atas 8 jam dihitung otomatis sebagai rincian jam lembur."
            >
                <button type="button" class="btn btn-primary btn-sm" data-modal-open="assign-overtime-modal">Beri Jam Lembur</button>
            </x-ui.empty-state>
        @else
            <div class="table-container">
                <table id="overtimes-table" class="data-table">
                    <thead>
                        <tr>
                            <th>Karyawan</th>
                            <th>Tanggal</th>
                            <th>Jam</th>
                            <th>Durasi + Lembur</th>
                            <th>Agenda</th>
                            <th>Nota Dinas</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($overtimes as $item)
                            <tr>
                                <td class="font-medium text-slate-900 dark:text-white">{{ $item->user->name }}</td>
                                <td class="whitespace-nowrap">{{ $item->formatted_date }}</td>
                                <td class="whitespace-nowrap tabular-nums">{{ $item->started_short }} – {{ $item->ended_short }}</td>
                                <td><x-ui.badge tone="info">{{ $item->duration_breakdown }}</x-ui.badge></td>
                                <td>{{ $item->agenda }}</td>
                                <td class="max-w-xs text-xs text-slate-600 dark:text-slate-300">{{ $item->official_note }}</td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('admin.overtimes.destroy', $item) }}" data-confirm="Hapus penugasan lembur ini?">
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
            <x-ui.pagination :paginator="$overtimes" />
        @endif
    </x-ui.card>

    <x-ui.modal id="assign-overtime-modal" title="Beri Jam Lembur Karyawan">
        <form method="POST" action="{{ route('admin.overtimes.store') }}" class="space-y-4">
            @csrf
            <x-form.field name="user_id" label="Pilih Karyawan" type="select" placeholder="-- Pilih Karyawan --" :options="$employeeOptions" required />
            <x-form.field name="overtime_date" label="Tanggal Lembur" type="date" :value="today()->toDateString()" required />
            <div class="grid grid-cols-2 gap-3">
                <x-form.field name="started_at" label="Jam Mulai" type="time" required />
                <x-form.field name="ended_at" label="Jam Selesai" type="time" required />
            </div>
            <x-form.field name="agenda" label="Agenda Lembur" required />
            <x-form.field name="official_note" label="Nota Dinas / Instruksi" type="textarea" rows="3" required />
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Penugasan</button>
            </div>
        </form>
    </x-ui.modal>
</x-layouts.app>
