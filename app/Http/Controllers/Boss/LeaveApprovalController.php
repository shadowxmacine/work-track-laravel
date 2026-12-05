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
