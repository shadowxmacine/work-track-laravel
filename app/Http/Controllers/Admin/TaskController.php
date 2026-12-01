<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\StoreTaskRequest;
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
        $employeeId = $request->integer('employee_id') ?: null;

        $tasks = Task::with(['user', 'assigner', 'activities' => fn ($q) => $q->latest('logged_date')->latest('id')])
            ->when($employeeId, fn ($q) => $q->where('user_id', $employeeId))
            ->latest()
            ->get();

        return view('admin.tasks.index', [
            'tasks' => $tasks,
            'employees' => User::employees()->orderBy('name')->get(),
            'selectedEmployeeId' => $employeeId,
            'readOnly' => false,
        ]);
    }

    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $this->tasks->assign($request->user(), $request->validated());

        return back()->with('success', 'Tugas baru berhasil diberikan kepada karyawan.');
    }

    public function toggle(Task $task): RedirectResponse
    {
        $this->tasks->toggleStatus($task);

        return back()->with('success', 'Status tugas berhasil diperbarui.');
    }
}
