<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeaveStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\ReviewLeaveRequest;
use App\Models\Leave;
use App\Models\User;
use App\Services\HolidayService;
use App\Services\LeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function __construct(
        private readonly LeaveService $leaves,
        private readonly HolidayService $holidays,
    ) {}

    public function index(Request $request): View
    {
        $viewer = $request->user();
        $viewMode = $request->string('view')->toString() === 'calendar' ? 'calendar' : 'list';
        $monthKey = $request->string('month')->toString() ?: now()->format('Y-m');
        $subordinateIds = User::subordinatesOf($viewer)->pluck('id');

        $leaves = Leave::with(['user.division', 'user.jobPosition', 'verifier', 'approver'])
            ->whereIn('user_id', $subordinateIds)
            ->orderByRaw("CASE WHEN status = 'pending_admin' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $overlaps = [];
        foreach ($leaves as $leave) {
            if ($leave->status === LeaveStatus::PendingAdmin && $leave->user) {
                $overlaps[$leave->id] = $this->holidays->teamOverlapFor(
                    $leave->user,
                    $leave->start_date,
                    $leave->end_date
                )->count();
            }
        }

        return view('admin.leaves.index', [
            'leaves' => $leaves,
            'overlaps' => $overlaps,
            'viewMode' => $viewMode,
            'calendarMatrix' => $viewMode === 'calendar'
                ? $this->holidays->monthCalendarMatrix(
                    $monthKey,
                    $viewer->role->isMultiDivisionLeader() ? null : $viewer->division_id
                )
                : null,
        ]);
    }

    public function verify(ReviewLeaveRequest $request, Leave $leave): RedirectResponse
    {
        $this->authorizeEmployee($leave->user);
        $isValid = $request->validated('decision') === 'approve';

        $this->leaves->verifyByAdmin($request->user(), $leave, $isValid, $request->validated('note'));

        return back()->with('success', $isValid
            ? 'Pengajuan cuti dinyatakan valid dan diteruskan ke Direksi / Owner.'
            : 'Pengajuan cuti ditolak.');
    }
}
