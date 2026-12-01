<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function todayFor(User $user): ?Attendance
    {
        return $user->attendances()
            ->whereDate('work_date', today())
            ->first();
    }

    public function clockIn(User $user): Attendance
    {
        if ($this->todayFor($user)) {
            throw ValidationException::withMessages([
                'attendance' => 'Anda sudah melakukan absen masuk hari ini.',
            ]);
        }

        return $user->attendances()->create([
            'work_date' => today(),
            'clock_in' => now()->format('H:i:s'),
            'clock_in_status' => AttendanceStatus::Pending,
        ]);
    }

    public function clockOut(User $user, ?string $note = null): Attendance
    {
        $record = $this->todayFor($user);

        if (! $record) {
            throw ValidationException::withMessages([
                'attendance' => 'Anda belum melakukan absen masuk hari ini.',
            ]);
        }

        if ($record->clock_out) {
            throw ValidationException::withMessages([
                'attendance' => 'Anda sudah melakukan absen keluar hari ini.',
            ]);
        }

        $record->update([
            'clock_out' => now()->format('H:i:s'),
            'clock_out_status' => AttendanceStatus::Pending,
            'note' => filled($note) ? $note : $record->note,
        ]);

        return $record;
    }

    public function verify(Attendance $attendance, AttendanceStatus $status): Attendance
    {
        $attendance->update([
            'clock_in_status' => $status,
            'clock_out_status' => $attendance->clock_out ? $status : $attendance->clock_out_status,
        ]);

        return $attendance;
    }
}
