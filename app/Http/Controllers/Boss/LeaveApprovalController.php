<?php

namespace App\Http\Controllers\Boss;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\ReviewLeaveRequest;
use App\Models\Leave;
use App\Services\LeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LeaveApprovalController extends Controller
{
    public function __construct(private readonly LeaveService $leaves) {}

    public function index(): View
    {
        $leaves = Leave::with(['user', 'verifier', 'approver'])
            ->orderByRaw("CASE WHEN status = 'pending_boss' THEN 0 WHEN status = 'pending_admin' THEN 1 ELSE 2 END")
            ->latest()
            ->get();

        return view('boss.leaves.index', [
            'leaves' => $leaves,
        ]);
    }

    public function decide(ReviewLeaveRequest $request, Leave $leave): RedirectResponse
    {
        $approved = $request->validated('decision') === 'approve';

        $this->leaves->decideByBoss($request->user(), $leave, $approved, $request->validated('note'));

        return back()->with('success', $approved
            ? 'Pengajuan cuti karyawan telah disetujui Boss.'
            : 'Pengajuan cuti ditolak Boss.');
    }
}
