<?php

namespace App\Http\Controllers;

use App\Enums\LeaveStatus;
use App\Http\Requests\Leave\StoreLeaveRequest;
use App\Services\LeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function __construct(private readonly LeaveService $leaves) {}

    public function index(Request $request): View
    {
        $leaves = $request->user()
            ->leaves()
            ->with(['verifier', 'approver'])
            ->latest()
            ->get();

        return view('leaves.index', [
            'leaves' => $leaves,
        ]);
    }

    public function store(StoreLeaveRequest $request): RedirectResponse
    {
        $leave = $this->leaves->submit(
            $request->user(),
            $request->validated(),
            $request->file('attachment')
        );

        $message = match (true) {
            $leave->is_director_notice => 'Izin / pemberitahuan cuti Direksi berhasil dikirimkan kepada Owner.',
            $leave->exceeds_limit => 'Pengajuan cuti dikirim. Karena melebihi batas hari maksimal, akses absensi Anda dikunci sementara hingga dibuka Manajer / HRD.',
            $leave->status === LeaveStatus::PendingBoss => 'Pengajuan cuti berhasil dikirim dan langsung menunggu persetujuan Direksi / Owner.',
            default => 'Pengajuan cuti berhasil dikirim dan menunggu pengecekan Admin.',
        };

        return to_route('leaves.index')->with('success', $message);
    }
}
