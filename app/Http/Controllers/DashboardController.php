<?php

namespace App\Http\Controllers;

use App\Enums\ActivityStatus;
use App\Enums\ClientBriefStatus;
use App\Enums\LeaveStatus;
use App\Models\Attendance;
use App\Models\ClientBrief;
use App\Models\Leave;
use App\Models\Task;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\LeaveService;
use App\Services\RecapService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly RecapService $recaps,
        private readonly AttendanceService $attendance,
        private readonly LeaveService $leaves,
    ) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $alphaAlerts = $this->attendance->alphaAlertsFor($user);
        $lockedLeaveStaff = $this->attendance->lockedLeaveStaffFor($user);
        $attendanceBreakdown = $this->recaps->attendanceBreakdown($user, 14);
        $whoIsOutToday = $this->recaps->whoIsOutToday($user);

        if ($user->isBoss()) {
            return view('dashboard.boss', [
                'summary' => $this->recaps->managementSummary($user),
                'alphaAlerts' => $alphaAlerts,
                'lockedLeaveStaff' => $lockedLeaveStaff,
                'attendanceBreakdown' => $attendanceBreakdown,
                'whoIsOutToday' => $whoIsOutToday,
                'expiringContracts' => $this->recaps->expiringContractsFor($user),
                'todayAttendances' => Attendance::with(['user.division', 'user.jobPosition'])
                    ->whereDate('work_date', today())
                    ->latest('clock_in')
                    ->get(),
                'pendingLeaves' => Leave::with(['user.division', 'verifier'])
                    ->where('status', LeaveStatus::PendingBoss)
                    ->latest()
                    ->get(),
                'recentTasks' => Task::with(['user.division', 'assigner'])
                    ->latest()
                    ->limit(6)
                    ->get(),
            ]);
        }

        if ($user->isManager()) {
            $subordinateIds = User::subordinatesOf($user)->pluck('id');
            $pendingBriefsCount = ClientBrief::query()
                ->when($user->isGeneralManager(), fn ($q) => $q->where('status', ClientBriefStatus::PendingGm))
                ->when($user->role->value === 'manajer', fn ($q) => $q->where('status', ClientBriefStatus::PendingManager)->where('manager_id', $user->id))
                ->when($user->role->value === 'supervisor', fn ($q) => $q->where('status', ClientBriefStatus::PendingSupervisor)->where('supervisor_id', $user->id))
                ->count();

            return view('dashboard.index', [
                'summary' => $this->recaps->managementSummary($user),
                'alphaAlerts' => $alphaAlerts,
                'lockedLeaveStaff' => $lockedLeaveStaff,
                'attendanceBreakdown' => $attendanceBreakdown,
                'whoIsOutToday' => $whoIsOutToday,
                'expiringContracts' => $this->recaps->expiringContractsFor($user),
                'pendingBriefsCount' => $pendingBriefsCount,
                'todayAttendances' => Attendance::with(['user.division', 'user.jobPosition'])
                    ->whereIn('user_id', $subordinateIds)
                    ->whereDate('work_date', today())
                    ->latest('clock_in')
                    ->get(),
                'pendingLeaves' => Leave::with('user')
                    ->whereIn('user_id', $subordinateIds)
                    ->where('status', LeaveStatus::PendingAdmin)
                    ->latest()
                    ->limit(5)
                    ->get(),
                'assignedTasks' => $user->tasks()
                    ->with('assigner')
                    ->where('status', ActivityStatus::Process)
                    ->latest()
                    ->limit(4)
                    ->get(),
            ]);
        }

        return view('dashboard.employee', [
            'summary' => $this->recaps->employeeSummary($user),
            'availability' => $this->attendance->clockInAvailability($user),
            'attendanceBreakdown' => $attendanceBreakdown,
            'quotaSummary' => $this->leaves->quotaSummary($user),
            'recentAttendances' => $user->attendances()->latest('work_date')->limit(5)->get(),
            'activeTasks' => $user->tasks()
                ->with('assigner')
                ->where('status', ActivityStatus::Process)
                ->latest()
                ->limit(4)
                ->get(),
            'assignedOvertimes' => $user->overtimes()->with('assigner')->latest('overtime_date')->limit(4)->get(),
        ]);
    }
}
