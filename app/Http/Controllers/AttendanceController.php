<?php

namespace App\Http\Controllers;

use App\Http\Requests\Attendance\ClockOutRequest;
use App\Http\Requests\Attendance\UpdateAttendanceNoteRequest;
use App\Models\Attendance;
use App\Services\AttendanceService;
use App\Services\RecapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendance,
        private readonly RecapService $recaps,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('attendance.index', [
            'todayRecord' => $this->attendance->todayFor($user),
            'availability' => $this->attendance->clockInAvailability($user),
            'summary' => $this->recaps->employeeSummary($user),
        ]);
    }

    public function clockIn(Request $request): RedirectResponse
    {
        $record = $this->attendance->clockIn($request->user());
        $label = $record->punctuality_status?->value ?? 'Hadir';

        return to_route('attendance.index')->with('success', "Absen masuk berhasil dicatat ({$label}).");
    }

    public function clockOut(ClockOutRequest $request): RedirectResponse
    {
        $this->attendance->clockOut($request->user(), $request->validated('note'));

        return to_route('attendance.history')->with('success', 'Absen keluar berhasil dicatat.');
    }

    public function history(Request $request): View
    {
        $user = $request->user();
        $month = $request->string('month')->toString() ?: null;

        $records = $user->attendances()
            ->forMonth($month, 'work_date')
            ->latest('work_date')
            ->get();

        return view('attendance.history', [
            'employee' => $user,
            'groupedAttendances' => $this->recaps->groupByMonth($records, 'work_date'),
            'selectedMonth' => $month,
            'isAdminView' => false,
        ]);
    }

    public function updateNote(UpdateAttendanceNoteRequest $request, Attendance $attendance): RedirectResponse
    {
        abort_unless($attendance->user_id === $request->user()->id, 403);
        $attendance->update($request->validated());

        return back()->with('success', 'Keterangan absensi berhasil diperbarui.');
    }
}
