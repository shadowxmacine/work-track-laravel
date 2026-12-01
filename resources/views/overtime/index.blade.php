<x-layouts.app title="Rekap Lembur">
    <x-ui.page-header
        :title="'Rekap Lembur - ' . $employee->name"
        subtitle="Catatan jam lembur yang diberikan oleh Manajer lengkap dengan kalkulasi durasi kerja di atas 8 jam."
    >
        <x-slot:actions>
            <x-ui.month-filter
                :selected="$selectedMonth"
                :export-url="route('exports.overtime', $employee)"
                :back-url="route('admin.recaps.index')"
            />
        </x-slot:actions>
    </x-ui.page-header>

    @forelse ($groupedOvertimes as $month => $items)
        <x-ui.card :title="$month">
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Datang</th>
                            <th>Pulang</th>
                            <th>Durasi + Lembur</th>
                            <th>Agenda</th>
                            <th>Nota Dinas</th>
                            <th>Diberikan Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="font-medium text-slate-900 whitespace-nowrap">{{ $item->formatted_date }}</td>
                                <td>{{ $item->started_short }}</td>
                                <td>{{ $item->ended_short }}</td>
                                <td>
                                    <x-ui.badge tone="info">{{ $item->duration_breakdown }}</x-ui.badge>
                                </td>
                                <td>{{ $item->agenda }}</td>
                                <td>{{ $item->official_note }}</td>
                                <td class="text-xs text-slate-500">{{ $item->assigner?->name ?? 'Manajer' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @empty
        <x-ui.empty-state title="Belum ada data lembur" description="Catatan penugasan lembur dari manajer akan tampil per bulan di sini." />
    @endforelse
</x-layouts.app>
