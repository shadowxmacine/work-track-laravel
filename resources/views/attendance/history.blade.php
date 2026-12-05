<x-layouts.app title="Rekap Absensi">
    <x-ui.page-header
        :title="$isAdminView ? 'Rekap Absensi - ' . $employee->name : 'Rekap Absensi Saya'"
        subtitle="Daftar kehadiran bulanan lengkap dengan durasi kerja, ketepatan waktu, status verifikasi, dan ekspor Excel."
    >
        <x-slot:actions>
            @if (($isAdminView ?? false) && ($canUnlockAttendance ?? false))
                <form method="POST" action="{{ route('admin.recaps.unlock', $employee) }}" data-confirm="Buka akses absen hari ini untuk {{ $employee->name }}?">
                    @csrf
                    <button type="submit" class="btn btn-warning btn-sm">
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
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Jam Masuk</th>
                            <th>Jam Keluar</th>
                            <th>Durasi</th>
                            <th>Ketepatan Waktu</th>
                            <th>Verifikasi</th>
                            <th>Keterangan</th>
                            @if (! $isAdminView || ($canVerify ?? false))
                                <th class="text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="font-medium text-slate-900">{{ $item->formatted_date }}</td>
                                <td>{{ $item->clock_in_short }}</td>
                                <td>
                                    @if ($item->clock_out_short)
                                        {{ $item->clock_out_short }}
                                    @else
                                        <x-ui.badge tone="warning">Belum Absen</x-ui.badge>
                                    @endif
                                </td>
                                <td>{{ $item->duration_label }}</td>
                                <td>
                                    @if ($item->punctuality_status)
                                        <x-ui.badge :tone="$item->punctuality_status->badgeTone()">
                                            {{ $item->punctuality_status->value }}
                                        </x-ui.badge>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                                <td>
                                    <x-ui.badge :tone="$item->clock_in_status->badgeTone()">
                                        {{ $item->clock_in_status->value }}
                                    </x-ui.badge>
                                </td>
                                <td class="max-w-xs">{{ $item->note ?: '-' }}</td>
                                @if (! $isAdminView)
                                    <td class="text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            class="btn btn-secondary btn-sm"
                                            data-modal-open="note-modal"
                                            data-modal-action="{{ route('attendance.update-note', $item) }}"
                                            data-modal-fill="{{ json_encode(['note' => $item->note]) }}"
                                        >
                                            <x-ui.icon name="pencil" class="w-4 h-4" />
                                            Keterangan
                                        </button>
                                    </td>
                                @elseif ($canVerify ?? false)
                                    <td class="text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <form method="POST" action="{{ route('admin.recaps.verify', $item) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="Disetujui">
                                                <button type="submit" class="btn btn-success btn-sm" title="Setujui">
                                                    <x-ui.icon name="check" class="w-4 h-4" />
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.recaps.verify', $item) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="Ditolak">
                                                <button type="submit" class="btn btn-danger btn-sm" title="Tolak">
                                                    <x-ui.icon name="x" class="w-4 h-4" />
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
