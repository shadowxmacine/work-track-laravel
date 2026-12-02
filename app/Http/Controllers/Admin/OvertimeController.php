<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Overtime\StoreOvertimeRequest;
use App\Models\Overtime;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OvertimeController extends Controller
{
    public function index(Request $request): View
    {
        $leader = $request->user();
        $employeeId = $request->integer('employee_id') ?: null;

        $subordinates = User::subordinatesOf($leader)
            ->with(['division', 'jobPosition'])
            ->orderBy('name')
            ->get();

        $overtimes = Overtime::with(['user.jobPosition', 'assigner'])
            ->whereIn('user_id', $subordinates->pluck('id'))
            ->when($employeeId, fn ($q) => $q->where('user_id', $employeeId))
            ->latest('overtime_date')
            ->latest('id')
            ->get();

        return view('admin.overtimes.index', [
            'overtimes' => $overtimes,
            'employees' => $subordinates,
            'selectedEmployeeId' => $employeeId,
        ]);
    }

    public function store(StoreOvertimeRequest $request): RedirectResponse
    {
        Overtime::create([
            ...$request->validated(),
            'assigned_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Penugasan jam lembur berhasil diberikan.');
    }

    public function destroy(Overtime $overtime): RedirectResponse
    {
        $this->authorizeEmployee($overtime->user);
        $overtime->delete();

        return back()->with('success', 'Data penugasan lembur dihapus.');
    }
}
