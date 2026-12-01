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
        $employeeId = $request->integer('employee_id') ?: null;

        $overtimes = Overtime::with(['user', 'assigner'])
            ->when($employeeId, fn ($q) => $q->where('user_id', $employeeId))
            ->latest('overtime_date')
            ->latest('id')
            ->get();

        return view('admin.overtimes.index', [
            'overtimes' => $overtimes,
            'employees' => User::employees()->orderBy('name')->get(),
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
        $overtime->delete();

        return back()->with('success', 'Data penugasan lembur dihapus.');
    }
}
