<?php

namespace App\Http\Controllers;

use App\Enums\WorkMode;
use App\Http\Requests\Attendance\ClockOutRequest;
use App\Http\Requests\Attendance\UpdateAttendanceNoteRequest;
use App\Models\Attendance;
use App\Services\AttendanceService;
use App\Services\RecapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
            'breakdown' => $this->recaps->employeeBreakdown($user),
        ]);
    }

    public function clockIn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'work_mode' => ['sometimes', 'nullable', Rule::enum(WorkMode::class)],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'location_label' => ['sometimes', 'nullable', 'string', 'max:150'],
        ]);

        $record = $this->attendance->clockIn($request->user(), null, [
            'work_mode' => $validated['work_mode'] ?? WorkMode::Wfo->value,
            'clock_in_ip' => $request->ip(),
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'location_label' => $validated['location_label'] ?? null,
        ]);

        $label = $record->punctuality_status?->value ?? 'Hadir';
        $mode = $record->work_mode?->value ?? WorkMode::Wfo->value;

        return to_route('attendance.index')->with('success', "Absen masuk berhasil dicatat ({$label} • {$mode}).");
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

        $paginator = $user->attendances()
            ->forMonth($month, 'work_date')
            ->latest('work_date')
            ->paginate(20)
            ->withQueryString();

        return view('attendance.history', [
            'employee' => $user,
            'groupedAttendances' => $this->recaps->groupByMonth($paginator->getCollection(), 'work_date'),
            'attendancesPaginator' => $paginator,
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
