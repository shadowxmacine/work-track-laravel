<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\VerifyAttendanceRequest;
use App\Models\Attendance;
use App\Models\Division;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\RecapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecapController extends Controller
{
    public function __construct(
        private readonly RecapService $recaps,
        private readonly AttendanceService $attendance,
    ) {}

    public function index(Request $request): View
    {
        $viewer = $request->user();
        $search = $request->string('q')->toString() ?: null;
        $divisionId = $request->integer('division_id') ?: null;

        $employees = User::subordinatesOf($viewer)
            ->with(['division', 'jobPosition'])
            ->withCount(['attendances', 'overtimes', 'activities', 'tasks'])
            ->when(($viewer->isBoss() || $viewer->role->isMultiDivisionLeader()) && $divisionId, fn ($q) => $q->where('division_id', $divisionId))
            ->search($search)
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.recaps.index', [
            'employees' => $employees,
            'divisions' => ($viewer->isBoss() || $viewer->role->isMultiDivisionLeader()) ? Division::orderBy('name')->get() : collect(),
            'alphaAlerts' => $this->attendance->alphaAlertsFor($viewer),
            'lockedLeaveStaff' => $this->attendance->lockedLeaveStaffFor($viewer),
            'selectedDivisionId' => $divisionId,
            'search' => $search,
        ]);
    }

    public function attendance(Request $request, User $employee): View
    {
        $this->authorizeEmployee($employee);
        $month = $request->string('month')->toString() ?: null;
        $paginator = $employee->attendances()
            ->forMonth($month, 'work_date')
            ->latest('work_date')
            ->paginate(20)
            ->withQueryString();

        return view('attendance.history', [
            'employee' => $employee,
            'groupedAttendances' => $this->recaps->groupByMonth($paginator->getCollection(), 'work_date'),
            'attendancesPaginator' => $paginator,
            'selectedMonth' => $month,
            'isAdminView' => true,
            'canVerify' => $request->user()->isManager() && $employee->id !== $request->user()->id,
            'canUnlockAttendance' => in_array($request->user()->role->value, ['manajer', 'general_manager', 'hrd'], true)
                && $employee->id !== $request->user()->id
                && $employee->isAttendanceRequired()
                && ! $employee->isDirector(),
        ]);
    }

    public function overtime(Request $request, User $employee): View
    {
        $this->authorizeEmployee($employee);
        $month = $request->string('month')->toString() ?: null;
        $paginator = $employee->overtimes()
            ->with('assigner')
            ->forMonth($month, 'overtime_date')
            ->latest('overtime_date')
            ->paginate(20)
            ->withQueryString();

        return view('overtime.index', [
            'employee' => $employee,
            'groupedOvertimes' => $this->recaps->groupByMonth($paginator->getCollection(), 'overtime_date'),
            'overtimesPaginator' => $paginator,
            'selectedMonth' => $month,
            'isAdminView' => true,
        ]);
    }

    public function activity(Request $request, User $employee): View
    {
        $this->authorizeEmployee($employee);
        $month = $request->string('month')->toString() ?: null;
        $paginator = $employee->activities()
            ->with('task')
            ->forMonth($month, 'logged_date')
            ->latest('logged_date')
            ->paginate(20)
            ->withQueryString();

        return view('activity.index', [
            'employee' => $employee,
            'groupedActivities' => $this->recaps->groupByMonth($paginator->getCollection(), 'logged_date'),
            'activitiesPaginator' => $paginator,
            'selectedMonth' => $month,
            'isAdminView' => true,
        ]);
    }

    public function verifyAttendance(VerifyAttendanceRequest $request, Attendance $attendance): RedirectResponse
    {
        $this->authorizeEmployee($attendance->user);
        $this->attendance->verify($attendance, AttendanceStatus::from($request->validated('status')), $request->user());

        return back()->with('success', 'Status verifikasi absensi diperbarui.');
    }

    public function unlockAttendance(Request $request, User $employee): RedirectResponse
    {
        $this->authorizeEmployee($employee);
        abort_if($employee->id === $request->user()->id, 403);

        $this->attendance->unlockForEmployee($employee, $request->user());

        return back()->with('success', "Akses absensi hari ini untuk {$employee->name} telah dibuka oleh {$request->user()->name}.");
    }
}
