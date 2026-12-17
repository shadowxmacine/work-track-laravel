<x-layouts.app title="Log Audit Sistem">
    <x-ui.page-header
        title="Audit Log Aktivitas HRD &amp; Sistem"
        subtitle="Jejak rekam kronologis perekrutan, mutasi, pemberhentian, persetujuan cuti, dan pembukaan kunci absensi."
    />

    <x-ui.card>
        <form method="GET" class="filter-bar">
            <x-ui.search-input :value="$search" placeholder="Cari deskripsi aktivitas..." />

            <select name="action" class="form-control !w-auto min-w-52" data-auto-submit>
                <option value="">Semua Jenis Aksi</option>
                @foreach ($actions as $act)
                    <option value="{{ $act }}" @selected($selectedAction === $act)>{{ $act }}</option>
                @endforeach
            </select>

            @if ($search || $selectedAction)
                <a href="{{ route('audit-logs.index') }}" class="btn btn-secondary btn-sm">Reset</a>
            @endif
        </form>

        @if ($logs->isEmpty())
            <x-ui.empty-state title="Belum ada rekaman audit" description="Setiap aksi krusial akan tercatat otomatis di log ini." />
        @else
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Aktor</th>
                            <th>Aksi</th>
                            <th>Deskripsi</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="whitespace-nowrap text-xs text-slate-500 dark:text-slate-400">
                                    {{ $log->created_at->locale('id')->translatedFormat('d M Y H:i') }}
                                </td>
                                <td class="whitespace-nowrap font-medium text-slate-900 dark:text-white">
                                    {{ $log->actor?->name ?? 'Sistem' }}
                                </td>
                                <td class="whitespace-nowrap">
                                    <x-ui.badge tone="info">{{ $log->action }}</x-ui.badge>
                                </td>
                                <td class="text-xs">{{ $log->description }}</td>
                                <td class="whitespace-nowrap text-xs text-slate-400 tabular-nums">{{ $log->ip_address ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-ui.pagination :paginator="$logs" />
        @endif
    </x-ui.card>
</x-layouts.app>
