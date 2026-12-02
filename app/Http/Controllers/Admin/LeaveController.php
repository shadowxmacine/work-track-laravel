<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\ReviewLeaveRequest;
use App\Models\Leave;
use App\Models\User;
use App\Services\LeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function __construct(private readonly LeaveService $leaves) {}

    public function index(Request $request): View
    {
        $subordinateIds = User::subordinatesOf($request->user())->pluck('id');

        $leaves = Leave::with(['user.division', 'user.jobPosition', 'verifier', 'approver'])
            ->whereIn('user_id', $subordinateIds)
            ->orderByRaw("CASE WHEN status = 'pending_admin' THEN 0 ELSE 1 END")
            ->latest()
            ->get();

        return view('admin.leaves.index', [
            'leaves' => $leaves,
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
