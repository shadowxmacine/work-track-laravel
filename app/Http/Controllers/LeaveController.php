<?php

namespace App\Http\Controllers;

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
        $this->leaves->submit(
            $request->user(),
            $request->validated(),
            $request->file('attachment')
        );

        return to_route('leaves.index')->with('success', 'Pengajuan cuti berhasil dikirim dan menunggu pengecekan Admin.');
    }
}
