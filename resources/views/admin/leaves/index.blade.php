@use('App\Enums\LeaveStatus')

<x-layouts.app title="Verifikasi Cuti">
    <x-ui.page-header
        title="Verifikasi Pengajuan Cuti Karyawan"
        subtitle="Periksa validitas cuti, deteksi bentrok tim, dan buka kembali akses absensi staf yang terkunci."
    >
        <x-slot:actions>
            <div class="segmented-tabs">
                <a href="{{ route('admin.leaves.index', ['view' => 'list']) }}" @class(['segmented-tab', 'segmented-tab-active' => ($viewMode ?? 'list') === 'list'])>
                    <x-ui.icon name="table" class="w-3.5 h-3.5" />
                    Daftar
                </a>
                <a href="{{ route('admin.leaves.index', ['view' => 'calendar']) }}" @class(['segmented-tab', 'segmented-tab-active' => ($viewMode ?? 'list') === 'calendar'])>
                    <x-ui.icon name="calendar" class="w-3.5 h-3.5" />
                    Kalender Tim
                </a>
            </div>
        </x-slot:actions>
    </x-ui.page-header>

    @if (($viewMode ?? 'list') === 'calendar' && $calendarMatrix)
        <x-ui.team-calendar :matrix="$calendarMatrix" :base-url="route('admin.leaves.index')" />
    @else
        <x-ui.card>
            @if ($leaves->isEmpty())
                <x-ui.empty-state title="Belum ada pengajuan cuti" description="Pengajuan cuti dari karyawan akan muncul di sini untuk diverifikasi." />
            @else
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Karyawan</th>
                                <th>Jenis &amp; Tanggal</th>
                                <th>Alasan &amp; Bentrok Tim</th>
                                <th>Status</th>
                                <th class="text-right">Aksi Admin / Buka Absen</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($leaves as $leave)
                                @php $overlapCount = $overlaps[$leave->id] ?? 0; @endphp
                                <tr>
                                    <td>
                                        <div class="flex items-center gap-2.5">
                                            <x-ui.avatar :user="$leave->user" />
                                            <div>
                                                <p class="font-medium text-slate-900 dark:text-white">{{ $leave->user->name }}</p>
                                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $leave->user->display_job }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <p class="font-medium text-slate-900 dark:text-white">{{ $leave->display_category }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $leave->date_range }} ({{ $leave->days_count }} hari)</p>
                                        @if ($leave->exceeds_limit)
                                            <x-ui.badge tone="warning">Melebihi Batas Hari</x-ui.badge>
                                        @endif
                                    </td>
                                    <td class="max-w-xs text-xs space-y-1">
                                        <p class="line-clamp-2">{{ $leave->reason }}</p>
                                        @if ($leave->special_note)
                                            <p class="text-indigo-600 dark:text-indigo-400 font-medium">Ket. Khusus: {{ $leave->special_note }}</p>
                                        @endif
                                        @if ($overlapCount > 0)
                                            <x-ui.badge tone="warning">{{ $overlapCount }} rekan se-divisi cuti bersamaan</x-ui.badge>
                                        @endif
                                        @if ($leave->attachment_url)
                                            <x-ui.file-button :url="$leave->attachment_url" :path="$leave->attachment" label="Lampiran" title="Lampiran Pengajuan Cuti" />
                                        @endif
                                    </td>
                                    <td>
                                        <x-ui.leave-stepper :leave="$leave" />
                                    </td>
                                    <td class="text-right whitespace-nowrap">
                                        <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                            @if ($leave->user->attendance_locked_reason)
                                                <form method="POST" action="{{ route('admin.recaps.unlock', $leave->user) }}" data-confirm="Konfirmasi buka akses absensi untuk {{ $leave->user->name }}?">
                                                    @csrf
                                                    <button type="submit" class="btn btn-soft-warning btn-sm" title="Buka Kunci Absensi">
                                                        <x-ui.icon name="unlock" class="w-4 h-4" />
                                                        Buka Absen
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($leave->status === LeaveStatus::PendingAdmin)
                                                <button
                                                    type="button"
                                                    class="btn btn-soft-success btn-sm"
                                                    data-modal-open="review-leave-modal"
                                                    data-modal-title="Valid &amp; Teruskan ke Boss"
                                                    data-modal-action="{{ route('admin.leaves.verify', $leave) }}"
                                                    data-modal-fill="{{ json_encode(['decision' => 'approve', 'note' => '']) }}"
                                                >
                                                    <x-ui.icon name="check" class="w-4 h-4" />
                                                    Valid
                                                </button>
                                                <button
                                                    type="button"
                                                    class="btn btn-soft-danger btn-sm"
                                                    data-modal-open="review-leave-modal"
                                                    data-modal-title="Tolak Pengajuan Cuti"
                                                    data-modal-action="{{ route('admin.leaves.verify', $leave) }}"
                                                    data-modal-fill="{{ json_encode(['decision' => 'reject', 'note' => '']) }}"
                                                >
                                                    <x-ui.icon name="x" class="w-4 h-4" />
                                                    Tolak
                                                </button>
                                            @elseif (! $leave->user->attendance_locked_reason)
                                                <span class="text-xs text-slate-400">Sudah diproses</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <x-ui.pagination :paginator="$leaves" />
            @endif
        </x-ui.card>
    @endif

    <x-ui.modal id="review-leave-modal" title="Verifikasi Cuti">
        <form method="POST" class="space-y-4">
            @csrf @method('PATCH')
            <input type="hidden" name="decision" value="approve">
            <x-form.field
                name="note"
                label="Catatan Verifikasi Admin"
                type="textarea"
                rows="3"
                placeholder="Catatan validasi untuk Boss atau alasan penolakan (wajib diisi jika menolak)..."
            />
            <div class="flex justify-end gap-2">
                <button type="button" data-modal-close class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary">Kirim Keputusan</button>
            </div>
        </form>
    </x-ui.modal>
</x-layouts.app>
