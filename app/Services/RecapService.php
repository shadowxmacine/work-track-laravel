<?php

namespace App\Services;

use App\Enums\ActivityStatus;
use App\Enums\AttendanceStatus;
use App\Enums\LeaveStatus;
use App\Enums\PunctualityStatus;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Leave;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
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

    /**
     * Build SSR chart analytics scoped to the viewer's dashboard scope.
     *
     * @return array{counts: array<string, int>, percentages: array<string, float>, trend: array<int, array<string, mixed>>}
     */
    public function attendanceBreakdown(?User $viewer = null, int $days = 14): array
    {
        $query = Attendance::query();

        if ($viewer && $viewer->isEmployee()) {
            $query->where('user_id', $viewer->id);
        } elseif ($viewer && ! $viewer->isBoss()) {
            $subordinateIds = User::subordinatesOf($viewer)->pluck('id');
            $query->whereIn('user_id', $subordinateIds);
        }

        return $this->buildBreakdown($query, $days);
    }

    /**
     * Build personal SSR attendance chart analytics for a single user.
     *
     * @return array{counts: array<string, int>, percentages: array<string, float>, trend: array<int, array<string, mixed>>}
     */
    public function employeeBreakdown(User $user, int $days = 30): array
    {
        return $this->buildBreakdown(
            Attendance::query()->where('user_id', $user->id),
            $days
        );
    }

    /**
     * @return array{counts: array<string, int>, percentages: array<string, float>, trend: array<int, array<string, mixed>>}
     */
    private function buildBreakdown(Builder $query, int $days): array
    {
        $startDate = today()->subDays($days - 1);
        $records = $query->whereDate('work_date', '>=', $startDate)->get();

        $counts = [
            'on_time' => $records->where('punctuality_status', PunctualityStatus::OnTime)->count(),
            'present' => $records->where('punctuality_status', PunctualityStatus::Present)->count(),
            'late' => $records->where('punctuality_status', PunctualityStatus::Late)->count(),
            'alpha' => $records->where('punctuality_status', PunctualityStatus::Alpha)->count(),
        ];
        $counts['total'] = array_sum($counts);

        $denom = max(1, $counts['total']);
        $percentages = [
            'on_time' => round(($counts['on_time'] / $denom) * 100, 1),
            'present' => round(($counts['present'] / $denom) * 100, 1),
            'late' => round(($counts['late'] / $denom) * 100, 1),
            'alpha' => round(($counts['alpha'] / $denom) * 100, 1),
        ];

        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = today()->subDays($i);
            $dayStr = $day->toDateString();
            $dayRecords = $records->filter(fn (Attendance $att) => $att->work_date->toDateString() === $dayStr);

            $onTime = $dayRecords->where('punctuality_status', PunctualityStatus::OnTime)->count();
            $present = $dayRecords->where('punctuality_status', PunctualityStatus::Present)->count();
            $late = $dayRecords->where('punctuality_status', PunctualityStatus::Late)->count();
            $alpha = $dayRecords->where('punctuality_status', PunctualityStatus::Alpha)->count();

            $trend[] = [
                'date' => $dayStr,
                'label' => $day->locale('id')->translatedFormat('D'),
                'day_num' => $day->format('d'),
                'on_time' => $onTime,
                'present' => $present,
                'late' => $late,
                'alpha' => $alpha,
                'total' => $onTime + $present + $late + $alpha,
            ];
        }

        return [
            'counts' => $counts,
            'percentages' => $percentages,
            'trend' => $trend,
        ];
    }

    /**
     * Approved leaves active today ("Who's Out Today").
     *
     * @return Collection<int, Leave>
     */
    public function whoIsOutToday(?User $viewer = null): Collection
    {
        $today = today()->toDateString();

        $query = Leave::query()
            ->with(['user.division', 'user.jobPosition'])
            ->where('status', LeaveStatus::Approved)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today);

        if ($viewer && ! $viewer->isBoss() && ! $viewer->role->isMultiDivisionLeader()) {
            $query->whereHas('user', fn ($u) => $u->where('division_id', $viewer->division_id));
        }

        return $query->get();
    }

    /**
     * Contracts / internships / PKL ending within the next N days.
     *
     * @return Collection<int, User>
     */
    public function expiringContractsFor(?User $viewer = null, int $days = 30): Collection
    {
        if (! $viewer || (! $viewer->isBoss() && ! $viewer->isHrd() && ! $viewer->isGeneralManager())) {
            return collect();
        }

        return User::query()
            ->with(['division', 'jobPosition'])
            ->expiringContracts($days)
            ->orderBy('contract_ends_at')
            ->get();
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
