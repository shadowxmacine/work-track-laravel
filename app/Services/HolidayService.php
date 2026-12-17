<?php

namespace App\Services;

use App\Enums\LeaveStatus;
use App\Models\Holiday;
use App\Models\Leave;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class HolidayService
{
    public function workingDaysBetween(Carbon $start, Carbon $end): int
    {
        $holidayDates = Holiday::query()
            ->whereBetween('holiday_date', [$start->toDateString(), $end->toDateString()])
            ->pluck('holiday_date')
            ->map(fn ($date) => Carbon::parse($date)->toDateString())
            ->all();

        $holidayMap = array_flip($holidayDates);
        $workingDays = 0;

        foreach (CarbonPeriod::create($start, $end) as $day) {
            if ($day->isWeekend()) {
                continue;
            }

            if (isset($holidayMap[$day->toDateString()])) {
                continue;
            }

            $workingDays++;
        }

        return $workingDays;
    }

    /**
     * Detect approved/pending teammate leaves in the same division that overlap a date window.
     *
     * @return Collection<int, Leave>
     */
    public function teamOverlapFor(User $employee, Carbon $start, Carbon $end): Collection
    {
        if (! $employee->division_id) {
            return collect();
        }

        return Leave::query()
            ->with('user')
            ->where('user_id', '!=', $employee->id)
            ->whereIn('status', [LeaveStatus::PendingAdmin, LeaveStatus::PendingBoss, LeaveStatus::Approved])
            ->whereHas('user', fn ($q) => $q->where('division_id', $employee->division_id))
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get();
    }

    /**
     * Build a structured calendar matrix for a given YYYY-MM month.
     *
     * @return array{month_label: string, month_key: string, prev_month: string, next_month: string, weeks: array<int, array<int, array<string, mixed>>>}
     */
    public function monthCalendarMatrix(?string $monthKey, ?int $divisionId = null): array
    {
        $anchor = $monthKey && preg_match('/^\d{4}-\d{2}$/', $monthKey)
            ? Carbon::createFromFormat('Y-m', $monthKey)->startOfMonth()
            : now()->startOfMonth();

        $gridStart = $anchor->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $anchor->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $holidays = Holiday::query()
            ->whereBetween('holiday_date', [$gridStart->toDateString(), $gridEnd->toDateString()])
            ->get()
            ->keyBy(fn (Holiday $h) => $h->holiday_date->toDateString());

        $leaves = Leave::query()
            ->with(['user.division'])
            ->whereIn('status', [LeaveStatus::Approved, LeaveStatus::PendingBoss, LeaveStatus::PendingAdmin])
            ->when($divisionId, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('division_id', $divisionId)))
            ->whereDate('start_date', '<=', $gridEnd->toDateString())
            ->whereDate('end_date', '>=', $gridStart->toDateString())
            ->get();

        $weeks = [];
        $currentWeek = [];

        foreach (CarbonPeriod::create($gridStart, $gridEnd) as $day) {
            $dateStr = $day->toDateString();
            $dayLeaves = $leaves->filter(
                fn (Leave $leave) => $leave->start_date->toDateString() <= $dateStr && $leave->end_date->toDateString() >= $dateStr
            )->values();

            $currentWeek[] = [
                'date' => $dateStr,
                'day' => $day->day,
                'in_month' => $day->month === $anchor->month,
                'is_today' => $day->isToday(),
                'is_weekend' => $day->isWeekend(),
                'holiday' => $holidays->get($dateStr),
                'leaves' => $dayLeaves,
            ];

            if (count($currentWeek) === 7) {
                $weeks[] = $currentWeek;
                $currentWeek = [];
            }
        }

        return [
            'month_label' => $anchor->locale('id')->translatedFormat('F Y'),
            'month_key' => $anchor->format('Y-m'),
            'prev_month' => $anchor->copy()->subMonth()->format('Y-m'),
            'next_month' => $anchor->copy()->addMonth()->format('Y-m'),
            'weeks' => $weeks,
        ];
    }
}
