<?php

namespace App\Http\Controllers\Boss;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\ReviewLeaveRequest;
use App\Models\Leave;
use App\Services\HolidayService;
use App\Services\LeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveApprovalController extends Controller
{
    public function __construct(
        private readonly LeaveService $leaves,
        private readonly HolidayService $holidays,
    ) {}

    public function index(Request $request): View
    {
        $viewMode = $request->string('view')->toString() === 'calendar' ? 'calendar' : 'list';
        $monthKey = $request->string('month')->toString() ?: now()->format('Y-m');

        $leaves = Leave::with(['user.division', 'user.jobPosition', 'verifier', 'approver'])
            ->orderByRaw("CASE WHEN status = 'pending_boss' THEN 0 WHEN status = 'pending_admin' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('boss.leaves.index', [
            'leaves' => $leaves,
            'viewMode' => $viewMode,
            'calendarMatrix' => $viewMode === 'calendar'
                ? $this->holidays->monthCalendarMatrix($monthKey)
                : null,
        ]);
    }

    public function decide(ReviewLeaveRequest $request, Leave $leave): RedirectResponse
    {
        $boss = $request->user();
        abort_if($boss->id === $leave->user_id, 403, 'Anda tidak dapat menyetujui pengajuan cuti Anda sendiri.');

        if ($leave->is_director_notice) {
            abort_unless($boss->isOwner(), 403, 'Pemberitahuan cuti Direksi hanya dapat dicatat oleh Owner.');
        }

        $approved = $request->validated('decision') === 'approve';
        $this->leaves->decideByBoss($boss, $leave, $approved, $request->validated('note'));

        if ($leave->is_director_notice) {
            return back()->with('success', 'Pemberitahuan cuti Direksi telah dicatat.');
        }

        return back()->with('success', $approved
            ? 'Pengajuan cuti karyawan telah disetujui Boss.'
            : 'Pengajuan cuti ditolak Boss.');
    }
}
