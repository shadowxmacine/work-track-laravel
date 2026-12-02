<?php

namespace App\Services;

use App\Enums\LeaveStatus;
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
        $initialStatus = $employee->role->level() >= 5
            ? LeaveStatus::PendingBoss
            : LeaveStatus::PendingAdmin;

        return $employee->leaves()->create([
            'leave_type' => $data['leave_type'],
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'days_count' => $start->diffInDays($end) + 1,
            'reason' => $data['reason'],
            'attachment' => $attachment?->store('leaves', 'public'),
            'status' => $initialStatus,
        ]);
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
