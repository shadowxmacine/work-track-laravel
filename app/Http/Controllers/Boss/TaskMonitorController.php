<?php

namespace App\Http\Controllers\Boss;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskMonitorController extends Controller
{
    public function index(Request $request): View
    {
        $viewMode = $request->string('view')->toString() === 'kanban' ? 'kanban' : 'table';
        $divisionId = $request->integer('division_id') ?: null;
        $employeeId = $request->integer('employee_id') ?: null;
        $statusFilter = $request->string('status')->toString() ?: null;
        $priorityFilter = $request->string('priority')->toString() ?: null;

        $employees = User::subordinatesOf($request->user())
            ->with(['division', 'jobPosition'])
            ->inDivision($divisionId)
            ->orderBy('name')
            ->get();

        if ($employeeId && $divisionId && ! $employees->contains('id', $employeeId)) {
            $employeeId = null;
        }

        $tasks = Task::with(['user.division', 'user.jobPosition', 'assigner', 'activities' => fn ($q) => $q->latest('logged_date')->latest('id')])
            ->when($divisionId, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('division_id', $divisionId)))
            ->when($employeeId, fn ($q) => $q->where('user_id', $employeeId))
            ->when($statusFilter && $statusFilter !== 'all', fn ($q) => $q->where('status', $statusFilter))
            ->when($priorityFilter, fn ($q) => $q->where('priority', $priorityFilter))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.tasks.index', [
            'tasks' => $tasks,
            'divisions' => Division::orderBy('name')->get(),
            'employees' => $employees,
            'selectedDivisionId' => $divisionId,
            'selectedEmployeeId' => $employeeId,
            'selectedStatus' => $statusFilter,
            'selectedPriority' => $priorityFilter,
            'viewMode' => $viewMode,
            'readOnly' => true,
        ]);
    }
}
