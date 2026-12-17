<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveStatus;
use App\Enums\PunctualityStatus;
use App\Enums\WorkMode;
use App\Models\Attendance;
use App\Models\Leave;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public const OPEN_TIME = '07:00:00';

    public const ON_TIME_END = '08:30:00';

    public const PRESENT_END = '09:00:00';

    public const CLOSE_TIME = '10:00:00';

    public function __construct(
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {}

    public function todayFor(User $user): ?Attendance
    {
        return $user->attendances()
            ->whereDate('work_date', today())
            ->first();
    }

    /**
     * Evaluate whether the user can clock in right now and explain any lock.
     *
     * @return array{
     *     allowed: bool,
     *     reason: ?string,
     *     window_status: ?PunctualityStatus,
     *     is_alpha_window: bool,
     *     is_unlocked: bool,
     *     active_leave: ?Leave
     * }
     */
    public function clockInAvailability(User $user, ?Carbon $now = null): array
    {
        $now ??= now();
        $time = $now->format('H:i:s');
        $today = $now->toDateString();
        $todayRecord = $this->todayFor($user);

        if (! $user->isAttendanceRequired()) {
            return [
                'allowed' => false,
                'reason' => 'Owner tidak memerlukan absensi harian.',
                'window_status' => null,
                'is_alpha_window' => false,
                'is_unlocked' => false,
                'active_leave' => null,
            ];
        }

        if ($todayRecord && $todayRecord->clock_in !== null) {
            return [
                'allowed' => false,
                'reason' => 'Anda sudah melakukan absen masuk hari ini.',
                'window_status' => $todayRecord->punctuality_status,
                'is_alpha_window' => false,
                'is_unlocked' => false,
                'active_leave' => null,
            ];
        }

        $freshState = $user->exists
            ? User::query()->whereKey($user->id)->first(['id', 'attendance_unlocked_date', 'attendance_locked_reason'])
            : null;
        $unlockedToday = $freshState?->isAttendanceUnlockedToday() ?? $user->isAttendanceUnlockedToday();
        $lockedReason = $freshState ? $freshState->attendance_locked_reason : $user->attendance_locked_reason;

        $activeLeave = $user->leaves()
            ->where('status', LeaveStatus::Approved)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->first();

        // Direksi (Level 6) tidak dibatasi oleh penguncian absensi staf
        if ($user->isDirector()) {
            $status = $time <= self::CLOSE_TIME
                ? ($time >= self::OPEN_TIME ? PunctualityStatus::fromClockInTime($time) : PunctualityStatus::OnTime)
                : PunctualityStatus::Present;

            return [
                'allowed' => true,
                'reason' => null,
                'window_status' => $status,
                'is_alpha_window' => false,
                'is_unlocked' => true,
                'active_leave' => $activeLeave,
            ];
        }

        if ($activeLeave && ! $unlockedToday) {
            return [
                'allowed' => false,
                'reason' => "Absensi terkunci karena Anda sedang berada pada jadwal cuti disetujui ({$activeLeave->date_range}).",
                'window_status' => null,
                'is_alpha_window' => false,
                'is_unlocked' => false,
                'active_leave' => $activeLeave,
            ];
        }

        if (filled($lockedReason) && ! $unlockedToday) {
            return [
                'allowed' => false,
                'reason' => $lockedReason,
                'window_status' => null,
                'is_alpha_window' => false,
                'is_unlocked' => false,
                'active_leave' => $activeLeave,
            ];
        }

        if ($time < self::OPEN_TIME && ! $unlockedToday) {
            return [
                'allowed' => false,
                'reason' => 'Absensi masuk baru dibuka mulai pukul 07:00 WIB.',
                'window_status' => null,
                'is_alpha_window' => false,
                'is_unlocked' => false,
                'active_leave' => $activeLeave,
            ];
        }

        if ($time > self::CLOSE_TIME) {
            if ($unlockedToday) {
                return [
                    'allowed' => true,
                    'reason' => null,
                    'window_status' => PunctualityStatus::Late,
                    'is_alpha_window' => false,
                    'is_unlocked' => true,
                    'active_leave' => $activeLeave,
                ];
            }

            return [
                'allowed' => false,
                'reason' => 'Absensi masuk ditutup setelah pukul 10:00 WIB. Status hari ini tercatat Alpha. Konfirmasikan ke Manajer atau HRD untuk membuka akses absensi.',
                'window_status' => PunctualityStatus::Alpha,
                'is_alpha_window' => true,
                'is_unlocked' => false,
                'active_leave' => $activeLeave,
            ];
        }

        return [
            'allowed' => true,
            'reason' => null,
            'window_status' => PunctualityStatus::fromClockInTime($time),
            'is_alpha_window' => false,
            'is_unlocked' => $unlockedToday,
            'active_leave' => $activeLeave,
        ];
    }

    public function clockIn(User $user, ?Carbon $now = null, array $meta = []): Attendance
    {
        $now ??= now();
        $availability = $this->clockInAvailability($user, $now);

        if (! $availability['allowed']) {
            if ($availability['is_alpha_window']) {
                $this->recordAlphaIfMissing($user, $now);
            }

            throw ValidationException::withMessages([
                'attendance' => $availability['reason'] ?? 'Absensi masuk saat ini tidak tersedia.',
            ]);
        }

        $existing = $this->todayFor($user);
        $workMode = $meta['work_mode'] ?? WorkMode::Wfo->value;
        $payload = [
            'work_date' => $now->toDateString(),
            'clock_in' => $now->format('H:i:s'),
            'punctuality_status' => $availability['window_status'] ?? PunctualityStatus::Present,
            'work_mode' => $workMode instanceof WorkMode ? $workMode : (WorkMode::tryFrom((string) $workMode) ?? WorkMode::Wfo),
            'clock_in_ip' => $meta['clock_in_ip'] ?? null,
            'latitude' => $meta['latitude'] ?? null,
            'longitude' => $meta['longitude'] ?? null,
            'location_label' => $meta['location_label'] ?? null,
            'clock_in_status' => AttendanceStatus::Pending,
        ];

        if ($existing) {
            if ($existing->clock_in === null && str_starts_with((string) $existing->note, 'Otomatis Alpha:')) {
                $payload['note'] = null;
            }

            $existing->update($payload);

            return $existing->fresh();
        }

        return $user->attendances()->create($payload);
    }

    public function clockOut(User $user, ?string $note = null, ?Carbon $now = null): Attendance
    {
        $now ??= now();
        $record = $this->todayFor($user);

        if (! $record || ! $record->clock_in) {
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
            'clock_out' => $now->format('H:i:s'),
            'clock_out_status' => AttendanceStatus::Pending,
            'note' => filled($note) ? $note : $record->note,
        ]);

        return $record;
    }

    public function verify(Attendance $attendance, AttendanceStatus $status, ?User $actor = null): Attendance
    {
        $attendance->update([
            'clock_in_status' => $status,
            'clock_out_status' => $attendance->clock_out ? $status : $attendance->clock_out_status,
        ]);

        if ($attendance->user) {
            $this->notifications->notify(
                $attendance->user,
                'attendance',
                "Absensi {$attendance->formatted_date} {$status->value}",
                "Catatan kehadiran tanggal {$attendance->work_date->format('d M Y')} diverifikasi dengan status {$status->value}.",
                route('attendance.history')
            );
        }

        $this->audit->log(
            $actor,
            'attendance.verified',
            $attendance,
            "Verifikasi absensi {$attendance->user?->name} ({$attendance->work_date->toDateString()}) -> {$status->value}."
        );

        return $attendance;
    }

    public function unlockForEmployee(User $employee, ?User $actor = null): void
    {
        $employee->update([
            'attendance_unlocked_date' => today(),
            'attendance_locked_reason' => null,
        ]);

        $actorName = $actor?->name ?? 'Manajer / HRD';

        $this->notifications->notify(
            $employee,
            'attendance',
            'Akses Absensi Hari Ini Dibuka',
            "Akses absen masuk Anda hari ini telah dibuka oleh {$actorName}. Silakan lakukan absen masuk.",
            route('attendance.index')
        );

        $this->audit->log(
            $actor,
            'attendance.unlocked',
            $employee,
            "Membuka akses absensi hari ini untuk {$employee->name}."
        );
    }

    public function recordAlphaIfMissing(User $user, ?Carbon $now = null): ?Attendance
    {
        $now ??= now();
        if (! $user->isAttendanceRequired() || $user->isDirector()) {
            return null;
        }

        $existing = $this->todayFor($user);
        if ($existing) {
            return $existing;
        }

        return $user->attendances()->create([
            'work_date' => $now->toDateString(),
            'clock_in' => null,
            'punctuality_status' => PunctualityStatus::Alpha,
            'clock_in_status' => AttendanceStatus::Rejected,
            'note' => 'Otomatis Alpha: belum melakukan absen masuk hingga batas pukul 10:00 WIB.',
        ]);
    }

    /**
     * Subordinates who have not clocked in past 10:00 WIB (and are not on approved leave).
     *
     * @return Collection<int, User>
     */
    public function alphaAlertsFor(User $leader, ?Carbon $now = null): Collection
    {
        $now ??= now();
        if ($now->format('H:i:s') <= self::CLOSE_TIME || ! $leader->isAdmin()) {
            return collect();
        }

        $today = $now->toDateString();

        $subordinates = User::subordinatesOf($leader)
            ->with(['division', 'jobPosition'])
            ->whereHas('division')
            ->get()
            ->filter(fn (User $sub) => $sub->isAttendanceRequired() && ! $sub->isDirector());

        if ($subordinates->isEmpty()) {
            return collect();
        }

        $ids = $subordinates->pluck('id');

        $clockedInIds = Attendance::whereIn('user_id', $ids)
            ->whereDate('work_date', $today)
            ->whereNotNull('clock_in')
            ->pluck('user_id')
            ->all();

        $onApprovedLeaveIds = Leave::whereIn('user_id', $ids)
            ->where('status', LeaveStatus::Approved)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->pluck('user_id')
            ->all();

        return $subordinates
            ->reject(fn (User $sub) => in_array($sub->id, $clockedInIds, true) || in_array($sub->id, $onApprovedLeaveIds, true))
            ->values();
    }

    /**
     * Subordinates whose attendance is currently locked due to over-limit leave.
     *
     * @return Collection<int, User>
     */
    public function lockedLeaveStaffFor(User $leader): Collection
    {
        if (! $leader->isAdmin()) {
            return collect();
        }

        return User::subordinatesOf($leader)
            ->with(['division', 'jobPosition'])
            ->whereNotNull('attendance_locked_reason')
            ->get()
            ->filter(fn (User $sub) => $sub->isAttendanceRequired() && ! $sub->isDirector())
            ->values();
    }
}
