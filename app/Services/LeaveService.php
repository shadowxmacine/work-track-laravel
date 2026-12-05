<?php

namespace App\Services;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Models\Leave;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class LeaveService
{
    public function submit(User $employee, array $data, ?UploadedFile $attachment = null): Leave
    {
        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);
        $daysCount = $start->diffInDays($end) + 1;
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

        return $leave;
    }
}
