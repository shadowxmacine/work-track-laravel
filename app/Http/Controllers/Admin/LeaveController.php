<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\ReviewLeaveRequest;
use App\Models\Leave;
use App\Services\LeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function __construct(private readonly LeaveService $leaves) {}

    public function index(): View
    {
        $leaves = Leave::with(['user', 'verifier', 'approver'])
            ->orderByRaw("CASE WHEN status = 'pending_admin' THEN 0 ELSE 1 END")
            ->latest()
            ->get();

        return view('admin.leaves.index', [
            'leaves' => $leaves,
        ]);
    }

    public function verify(ReviewLeaveRequest $request, Leave $leave): RedirectResponse
    {
        $isValid = $request->validated('decision') === 'approve';

        $this->leaves->verifyByAdmin($request->user(), $leave, $isValid, $request->validated('note'));

        return back()->with('success', $isValid
            ? 'Pengajuan cuti dinyatakan valid dan diteruskan ke Boss.'
            : 'Pengajuan cuti ditolak Admin.');
    }
}
