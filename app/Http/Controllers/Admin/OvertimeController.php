<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Overtime\StoreOvertimeRequest;
use App\Models\Division;
use App\Models\Overtime;
use App\Models\User;
use App\Services\AuditService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OvertimeController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): View
    {
        $leader = $request->user();
        $divisionId = $leader->isGeneralManager() ? ($request->integer('division_id') ?: null) : null;
        $employeeId = $request->integer('employee_id') ?: null;

        $subordinates = User::subordinatesOf($leader)
            ->with(['division', 'jobPosition'])
            ->inDivision($divisionId)
            ->orderBy('name')
            ->get();

        if ($employeeId && $divisionId && ! $subordinates->contains('id', $employeeId)) {
            $employeeId = null;
        }

        $overtimes = Overtime::with(['user.division', 'user.jobPosition', 'assigner'])
            ->whereIn('user_id', $subordinates->pluck('id'))
            ->when($employeeId, fn ($q) => $q->where('user_id', $employeeId))
            ->latest('overtime_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.overtimes.index', [
            'overtimes' => $overtimes,
            'employees' => $subordinates,
            'divisions' => $leader->isGeneralManager() ? Division::orderBy('name')->get() : collect(),
            'selectedDivisionId' => $divisionId,
            'selectedEmployeeId' => $employeeId,
        ]);
    }

    public function store(StoreOvertimeRequest $request): RedirectResponse
    {
        $leader = $request->user();
        $overtime = Overtime::create([
            ...$request->validated(),
            'assigned_by' => $leader->id,
        ]);

        if ($overtime->user) {
            $this->notifications->notify(
                $overtime->user,
                'overtime',
                'Penugasan Lembur Baru',
                "{$leader->name} menjadwalkan lembur pada {$overtime->formatted_date} ({$overtime->started_short}–{$overtime->ended_short}).",
                route('dashboard')
            );
        }

        $this->audit->log(
            $leader,
            'overtime.assigned',
            $overtime,
            "Menugaskan lembur untuk {$overtime->user?->name} tanggal {$overtime->overtime_date->toDateString()}."
        );

        return back()->with('success', 'Penugasan jam lembur berhasil diberikan.');
    }

    public function destroy(Request $request, Overtime $overtime): RedirectResponse
    {
        $this->authorizeEmployee($overtime->user);
        $desc = "Menghapus penugasan lembur {$overtime->user?->name} tanggal {$overtime->overtime_date->toDateString()}.";
        $overtime->delete();

        $this->audit->log($request->user(), 'overtime.deleted', null, $desc);

        return back()->with('success', 'Data penugasan lembur dihapus.');
    }
}
