<x-layouts.app title="Rekap Absensi">
    <x-ui.page-header
        :title="$isAdminView ? 'Rekap Absensi - ' . $employee->name : 'Rekap Absensi Saya'"
        subtitle="Histori kehadiran bulanan lengkap dengan mode kerja, ketepatan waktu, verifikasi, dan ekspor Excel."
    >
        <x-slot:actions>
            @if (($isAdminView ?? false) && ($canUnlockAttendance ?? false))
                <form method="POST" action="{{ route('admin.recaps.unlock', $employee) }}" data-confirm="Buka akses absen hari ini untuk {{ $employee->name }}?">
                    @csrf
                    <button type="submit" class="btn btn-soft-warning btn-sm">
                        <x-ui.icon name="unlock" class="w-4 h-4" />
                        Buka Akses Absen Hari Ini
                    </button>
                </form>
            @endif
            <x-ui.month-filter
                :selected="$selectedMonth"
                :export-url="route('exports.attendance', $employee)"
                :back-url="$isAdminView ? route('admin.recaps.index') : null"
            />
        </x-slot:actions>
    </x-ui.page-header>

    @if ($employee->attendance_locked_reason)
        <div class="alert-banner alert-danger">
            <div class="flex items-center gap-2">
                <x-ui.icon name="lock" class="w-4 h-4 shrink-0" />
                <span>{{ $employee->attendance_locked_reason }}</span>
            </div>
        </div>
    @endif

    @forelse ($groupedAttendances as $month => $items)
        <x-ui.card :title="$month">
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Mode</th>
                            <th>Masuk / Keluar</th>
                            <th>Durasi</th>
                            <th>Ketepatan</th>
                            <th>Verifikasi</th>
                            <th>Keterangan &amp; Lokasi</th>
                            @if (! $isAdminView || ($canVerify ?? false))
                                <th class="text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr>
                                <td class="font-medium text-slate-900 dark:text-white whitespace-nowrap">{{ $item->formatted_date }}</td>
                                <td>
                                    <x-ui.badge :tone="$item->work_mode?->badgeTone() ?? 'info'">{{ $item->work_mode?->value ?? 'WFO' }}</x-ui.badge>
                                </td>
                                <td class="whitespace-nowrap tabular-nums">
                                    {{ $item->clock_in_short }} &ndash;
                                    @if ($item->clock_out_short)
                                        {{ $item->clock_out_short }}
                                    @else
                                        <span class="text-amber-600 dark:text-amber-400 text-xs font-medium">Belum Pulang</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">{{ $item->duration_label }}</td>
                                <td>
                                    @if ($item->punctuality_status)
                                        <x-ui.badge :tone="$item->punctuality_status->badgeTone()">{{ $item->punctuality_status->value }}</x-ui.badge>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                                <td>
                                    <x-ui.badge :tone="$item->clock_in_status->badgeTone()">{{ $item->clock_in_status->value }}</x-ui.badge>
                                </td>
                                <td class="max-w-xs text-xs">
                                    <p class="truncate">{{ $item->note ?: '-' }}</p>
                                    @if ($item->location_label)
                                        <p class="text-[11px] text-slate-400 truncate">{{ $item->location_label }}</p>
                                    @endif
                                </td>
                                @if (! $isAdminView)
                                    <td class="text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            class="btn btn-secondary btn-sm"
                                            data-modal-open="note-modal"
                                            data-modal-action="{{ route('attendance.update-note', $item) }}"
                                            data-modal-fill="{{ json_encode(['note' => $item->note]) }}"
                                        >
                                            <x-ui.icon name="pencil" class="w-3.5 h-3.5" />
                                            Keterangan
                                        </button>
                                    </td>
                                @elseif ($canVerify ?? false)
                                    <td class="text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1">
                                            <form method="POST" action="{{ route('admin.recaps.verify', $item) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="Disetujui">
                                                <button type="submit" class="btn btn-soft-success btn-sm" title="Setujui">
                                                    <x-ui.icon name="check" class="w-3.5 h-3.5" />
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.recaps.verify', $item) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="Ditolak">
                                                <button type="submit" class="btn btn-soft-danger btn-sm" title="Tolak">
                                                    <x-ui.icon name="x" class="w-3.5 h-3.5" />
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @empty
        <x-ui.empty-state title="Tidak ada data absensi" description="Belum ada catatan kehadiran pada periode yang dipilih." />
    @endforelse

    @if (isset($attendancesPaginator))
        <x-ui.pagination :paginator="$attendancesPaginator" />
    @endif

    @unless ($isAdminView)
        <x-ui.modal id="note-modal" title="Ubah Keterangan Absensi">
            <form method="POST" class="space-y-4">
                @csrf @method('PATCH')
                <x-form.field name="note" label="Keterangan / Progres" type="textarea" required />
                <div class="flex justify-end gap-2">
                    <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </x-ui.modal>
    @endunless
</x-layouts.app>
