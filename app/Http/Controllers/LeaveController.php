<?php

namespace App\Http\Controllers;

use App\Enums\LeaveStatus;
use App\Http\Requests\Leave\StoreLeaveRequest;
use App\Models\Holiday;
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
        $user = $request->user();
        $viewMode = $request->string('view')->toString() === 'calendar' ? 'calendar' : 'list';
        $monthKey = $request->string('month')->toString() ?: now()->format('Y-m');

        $leaves = $user->leaves()
            ->with(['verifier', 'approver'])
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('leaves.index', [
            'leaves' => $leaves,
            'quotaSummary' => $this->leaves->quotaSummary($user),
            'viewMode' => $viewMode,
            'calendarMatrix' => $viewMode === 'calendar'
                ? $this->holidays->monthCalendarMatrix($monthKey, $user->division_id)
                : null,
            'upcomingHolidays' => Holiday::query()
                ->whereDate('holiday_date', '>=', today())
                ->orderBy('holiday_date')
                ->limit(4)
                ->get(),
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
