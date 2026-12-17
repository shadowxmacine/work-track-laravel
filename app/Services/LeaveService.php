<?php

namespace App\Services;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\UserRole;
use App\Models\Leave;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class LeaveService
{
    public function __construct(
        private readonly HolidayService $holidays,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {}

    public function submit(User $employee, array $data, ?UploadedFile $attachment = null): Leave
    {
        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);
        $daysCount = $start->diffInDays($end) + 1;
        $workingDaysCount = $this->holidays->workingDaysBetween($start, $end);
        $type = LeaveType::from($data['leave_type']);
        $detail = $data['leave_detail'] ?? null;

        $isDirector = $employee->isDirector();
        $maxRecommended = $type->maxRecommendedDays($detail);
        $exceedsLimit = (! $isDirector)
            && $type->locksAttendanceOnExceed($detail)
            && $maxRecommended !== null
            && $daysCount > $maxRecommended;

        $initialStatus = $employee->role->level() >= 5
            ? LeaveStatus::PendingBoss
            : LeaveStatus::PendingAdmin;

        $leave = $employee->leaves()->create([
            'leave_type' => $type,
            'leave_detail' => $detail,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'days_count' => $daysCount,
            'working_days_count' => $workingDaysCount,
            'exceeds_limit' => $exceedsLimit,
            'is_director_notice' => $isDirector,
            'reason' => $data['reason'],
            'special_note' => $data['special_note'] ?? null,
            'attachment' => $attachment?->store('leaves', 'public'),
            'status' => $initialStatus,
        ]);

        if ($exceedsLimit && $employee->role->level() <= 5) {
            $categoryLabel = $detail ?: $type->value;
            $employee->update([
                'attendance_locked_reason' => "Pengajuan {$categoryLabel} ({$daysCount} hari) melebihi batas {$maxRecommended} hari. Minta konfirmasi Manajer / HRD untuk membuka akses absensi.",
                'attendance_unlocked_date' => null,
            ]);
        }

        if ($initialStatus === LeaveStatus::PendingBoss) {
            $recipients = User::query()
                ->whereIn('role', $isDirector ? [UserRole::Owner->value] : [UserRole::Director->value, UserRole::Owner->value])
                ->where('id', '!=', $employee->id)
                ->get();

            $this->notifications->notifyMany(
                $recipients,
                'leave',
                $isDirector ? 'Pemberitahuan Cuti Direksi' : 'Pengajuan Cuti Level 5',
                "{$employee->name} mengajukan {$leave->display_category} ({$leave->date_range}).",
                route('boss.leaves.index')
            );
        } else {
            $reviewers = User::query()
                ->where(function ($q) use ($employee): void {
                    $q->whereIn('role', [UserRole::Hrd->value, UserRole::GeneralManager->value]);
                    if ($employee->division_id) {
                        $q->orWhere(fn ($sub) => $sub->where('role', UserRole::Manager->value)->where('division_id', $employee->division_id));
                    }
                })
                ->get();

            $this->notifications->notifyMany(
                $reviewers,
                'leave',
                'Pengajuan Cuti Baru',
                "{$employee->name} ({$employee->division_name}) mengajukan {$leave->display_category} ({$leave->days_count} hari).",
                route('admin.leaves.index')
            );
        }

        $this->audit->log(
            $employee,
            'leave.submitted',
            $leave,
            "{$employee->name} mengajukan {$leave->display_category} ({$leave->date_range})."
        );

        return $leave;
    }

    public function verifyByAdmin(User $admin, Leave $leave, bool $valid, ?string $note = null): Leave
    {
        if ($leave->status !== LeaveStatus::PendingAdmin) {
            throw ValidationException::withMessages([
                'leave' => 'Pengajuan cuti ini sudah diverifikasi sebelumnya.',
            ]);
        }

        $leave->update([
            'status' => $valid ? LeaveStatus::PendingBoss : LeaveStatus::RejectedAdmin,
            'verified_by' => $admin->id,
            'admin_note' => $note,
            'admin_verified_at' => now(),
        ]);

        if ($leave->user) {
            $this->notifications->notify(
                $leave->user,
                'leave',
                $valid ? 'Cuti Lolos Verifikasi Admin' : 'Pengajuan Cuti Ditolak Admin',
                $valid
                    ? "Pengajuan {$leave->display_category} Anda dinyatakan valid oleh {$admin->name} dan diteruskan ke Direksi / Owner."
                    : "Pengajuan {$leave->display_category} ditolak oleh {$admin->name}. Alasan: ".($note ?: '-'),
                route('leaves.index')
            );
        }

        if ($valid) {
            $bosses = User::whereIn('role', [UserRole::Director->value, UserRole::Owner->value])->get();
            $this->notifications->notifyMany(
                $bosses,
                'leave',
                'Cuti Siap Diputuskan Boss',
                "{$leave->user?->name} ({$leave->display_category}) telah diverifikasi {$admin->name}.",
                route('boss.leaves.index')
            );
        }

        $this->audit->log(
            $admin,
            $valid ? 'leave.verified_valid' : 'leave.rejected_admin',
            $leave,
            "Verifikasi cuti {$leave->user?->name} ({$leave->display_category}) -> {$leave->status->value}."
        );

        return $leave;
    }

    public function decideByBoss(User $boss, Leave $leave, bool $approved, ?string $note = null): Leave
    {
        if ($leave->status !== LeaveStatus::PendingBoss) {
            throw ValidationException::withMessages([
                'leave' => 'Pengajuan cuti harus divalidasi Manajer terlebih dahulu sebelum diputuskan Direksi / Owner.',
            ]);
        }

        $leave->update([
            'status' => $approved ? LeaveStatus::Approved : LeaveStatus::RejectedBoss,
            'approved_by' => $boss->id,
            'boss_note' => $note,
            'boss_decided_at' => now(),
        ]);

        if ($leave->user) {
            $this->notifications->notify(
                $leave->user,
                'leave',
                $approved ? 'Izin Cuti Disetujui' : 'Izin Cuti Ditolak',
                $approved
                    ? "Pengajuan {$leave->display_category} ({$leave->date_range}) disetujui oleh {$boss->name}."
                    : "Pengajuan {$leave->display_category} ({$leave->date_range}) ditolak oleh {$boss->name}.",
                route('leaves.index')
            );
        }

        $this->audit->log(
            $boss,
            $approved ? 'leave.approved_boss' : 'leave.rejected_boss',
            $leave,
            "Keputusan {$boss->name} atas cuti {$leave->user?->name}: {$leave->status->value}."
        );

        return $leave;
    }

    /**
     * @return array{quota: int, used: int, remaining: int, percent: int}
     */
    public function quotaSummary(User $user, ?int $year = null): array
    {
        $year ??= now()->year;
        $quota = max(0, (int) ($user->annual_leave_quota ?? 12));

        $used = $user->leaves()
            ->whereYear('start_date', $year)
            ->where('leave_type', LeaveType::Annual)
            ->whereIn('status', [LeaveStatus::Approved, LeaveStatus::PendingAdmin, LeaveStatus::PendingBoss])
            ->get()
            ->sum(fn (Leave $leave) => (int) ($leave->working_days_count ?? $leave->days_count));

        $remaining = max(0, $quota - $used);
        $percent = $quota > 0 ? min(100, (int) round(($used / $quota) * 100)) : 0;

        return [
            'quota' => $quota,
            'used' => $used,
            'remaining' => $remaining,
            'percent' => $percent,
        ];
    }
}
