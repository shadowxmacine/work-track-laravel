<?php

namespace App\Services;

use App\Enums\ActivityStatus;
use App\Enums\AttendanceStatus;
use App\Enums\LeaveStatus;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Leave;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class RecapService
{
    public function employeeSummary(User $user): array
    {
        $monthPrefix = now()->format('Y-m');
        $attendances = $user->attendances()->forMonth($monthPrefix, 'work_date')->whereNotNull('clock_in')->get();
        $todayRecord = $user->attendances()->whereDate('work_date', today())->first();

        return [
            'today_attendance' => $todayRecord,
            'today_work_hours' => $this->todayWorkDurationLabel($todayRecord),
            'month_attendance_count' => $attendances->count(),
            'ongoing_tasks' => $user->tasks()->where('status', ActivityStatus::Process)->count(),
            'completed_tasks' => $user->tasks()->where('status', ActivityStatus::Completed)->count(),
            'pending_leaves' => $user->leaves()
                ->whereIn('status', [LeaveStatus::PendingAdmin, LeaveStatus::PendingBoss])
                ->count(),
        ];
    }

    public function managementSummary(?User $viewer = null): array
    {
        $subordinateIds = $viewer && ! $viewer->isBoss()
            ? User::subordinatesOf($viewer)->pluck('id')
            : null;

        $scopeSub = fn ($query) => $subordinateIds !== null
            ? $query->whereIn('user_id', $subordinateIds)
            : $query;

        return [
            'total_employees' => $subordinateIds !== null
                ? $subordinateIds->count()
                : User::whereNotIn('role', [UserRole::Owner->value, UserRole::Director->value])->count(),
            'today_present' => $scopeSub(Attendance::whereDate('work_date', today())->whereNotNull('clock_in'))->count(),
            'today_pending' => $scopeSub(
                Attendance::whereDate('work_date', today())->whereNotNull('clock_in')->where('clock_in_status', AttendanceStatus::Pending)
            )->count(),
            'active_tasks' => $scopeSub(Task::where('status', ActivityStatus::Process))->count(),
            'completed_tasks' => $scopeSub(Task::where('status', ActivityStatus::Completed))->count(),
            'pending_admin_leaves' => $scopeSub(Leave::where('status', LeaveStatus::PendingAdmin))->count(),
            'pending_boss_leaves' => $scopeSub(Leave::where('status', LeaveStatus::PendingBoss))->count(),
        ];
    }

    public function groupByMonth(Collection $items, string $dateField): Collection
    {
        return $items->groupBy(fn ($item) => $item->{$dateField}->locale('id')->translatedFormat('F Y'));
    }

    private function todayWorkDurationLabel(?Attendance $record): string
    {
        if (! $record || ! $record->clock_in) {
            return '0 jam 0 menit';
        }

        if ($record->clock_out) {
            return $record->duration_label;
        }

        $start = Carbon::parse($record->work_date->toDateString().' '.$record->clock_in);
        $minutes = max(0, (int) $start->diffInMinutes(now()));

        return sprintf('%02d jam %02d menit (Berjalan)', intdiv($minutes, 60), $minutes % 60);
    }
}
