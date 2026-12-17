@use('App\Enums\LeaveStatus')
@props(['leave'])

@php
    $isLevel5Direct = ($leave->user?->role?->level() ?? 0) >= 5
        || (! $leave->verifier && $leave->status === LeaveStatus::PendingBoss);

    $step1 = 'step-dot-done';
    $step2 = match ($leave->status) {
        LeaveStatus::PendingAdmin => 'step-dot-active',
        LeaveStatus::RejectedAdmin => 'step-dot-rejected',
        LeaveStatus::PendingBoss, LeaveStatus::Approved, LeaveStatus::RejectedBoss => 'step-dot-done',
    };
    $step3 = match ($leave->status) {
        LeaveStatus::PendingBoss => 'step-dot-active',
        LeaveStatus::Approved => 'step-dot-done',
        LeaveStatus::RejectedBoss => 'step-dot-rejected',
        default => '',
    };

    $tooltip = match ($leave->status) {
        LeaveStatus::PendingAdmin => 'Tahap 2/3: Menunggu pengecekan & validasi Manajer / General Manager.',
        LeaveStatus::RejectedAdmin => 'Ditolak pada tahap pengecekan Admin (' . ($leave->admin_note ?: 'Tidak valid') . ').',
        LeaveStatus::PendingBoss => $isLevel5Direct
            ? 'Tahap 3/3: Pengajuan Level 5 langsung menunggu persetujuan Direksi / Owner.'
            : 'Tahap 3/3: Lolos cek Admin (' . ($leave->verifier?->name ?? '-') . '), menunggu keputusan Direksi / Owner.',
        LeaveStatus::Approved => 'Selesai (3/3): Disetujui oleh ' . ($leave->approver?->name ?? 'Direksi / Owner') . '.',
        LeaveStatus::RejectedBoss => 'Ditolak pada keputusan akhir (' . ($leave->boss_note ?: 'Tidak disetujui') . ').',
    };
@endphp

<div class="space-y-1.5">
    <x-ui.badge :tone="$leave->status->badgeTone()" :data-tooltip="$tooltip">
        {{ $leave->status->label() }}
    </x-ui.badge>
    <div class="step-trail" data-tooltip="{{ $tooltip }}">
        <span class="step-dot {{ $step1 }}"></span>
        <span class="text-slate-300 dark:text-slate-600">&rarr;</span>
        <span class="step-dot {{ $step2 }}"></span>
        <span class="text-slate-300 dark:text-slate-600">&rarr;</span>
        <span class="step-dot {{ $step3 }}"></span>
        <span class="ml-1 text-[10px] text-slate-500 dark:text-slate-400">Alur 3 Tahap</span>
    </div>
</div>
