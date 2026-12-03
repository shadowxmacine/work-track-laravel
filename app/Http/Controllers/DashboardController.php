<?php

namespace App\Http\Controllers;

use App\Enums\ActivityStatus;
use App\Enums\LeaveStatus;
use App\Models\Attendance;
use App\Models\Leave;
use App\Models\Task;
use App\Models\User;
use App\Services\RecapService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly RecapService $recaps) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        if ($user->isBoss()) {
            return view('dashboard.boss', [
                'summary' => $this->recaps->managementSummary($user),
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

            return view('dashboard.index', [
                'summary' => $this->recaps->managementSummary($user),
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
