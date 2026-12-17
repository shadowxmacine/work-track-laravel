<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Models\Division;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(private readonly TaskService $tasks) {}

    public function index(Request $request): View
    {
        $leader = $request->user();
        $viewMode = $request->string('view')->toString() === 'kanban' ? 'kanban' : 'table';
        $divisionId = $leader->isGeneralManager() ? ($request->integer('division_id') ?: null) : null;
        $employeeId = $request->integer('employee_id') ?: null;
        $statusFilter = $request->string('status')->toString() ?: null;
        $priorityFilter = $request->string('priority')->toString() ?: null;

        $subordinates = User::subordinatesOf($leader)
            ->with(['division', 'jobPosition'])
            ->inDivision($divisionId)
            ->orderBy('name')
            ->get();

        if ($employeeId && $divisionId && ! $subordinates->contains('id', $employeeId)) {
            $employeeId = null;
        }

        $effectiveStatus = $viewMode === 'kanban' && ! $statusFilter
            ? null
            : ($statusFilter === 'all' ? null : ($statusFilter ?: ($employeeId ? null : ActivityStatus::Process->value)));

        $tasks = Task::with(['user.division', 'user.jobPosition', 'assigner', 'activities' => fn ($q) => $q->latest('logged_date')->latest('id')])
            ->whereIn('user_id', $subordinates->pluck('id'))
            ->when($employeeId, fn ($q) => $q->where('user_id', $employeeId))
            ->when($effectiveStatus, fn ($q) => $q->where('status', $effectiveStatus))
            ->when($priorityFilter, fn ($q) => $q->where('priority', $priorityFilter))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.tasks.index', [
            'tasks' => $tasks,
            'employees' => $subordinates,
            'divisions' => $leader->isGeneralManager() ? Division::orderBy('name')->get() : collect(),
            'selectedDivisionId' => $divisionId,
            'selectedEmployeeId' => $employeeId,
            'selectedStatus' => $statusFilter,
            'selectedPriority' => $priorityFilter,
            'viewMode' => $viewMode,
            'readOnly' => false,
        ]);
    }

    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $this->tasks->assign(
            $request->user(),
            $request->validated(),
            $request->file('attachment')
        );

        return back()->with('success', 'Tugas baru berhasil diberikan kepada anggota tim.');
    }

    public function toggle(Request $request, Task $task): RedirectResponse
    {
        $this->authorizeEmployee($task->user);
        $this->tasks->toggleStatus($task, $request->user());

        return back()->with('success', 'Status tugas berhasil diperbarui.');
    }
}
