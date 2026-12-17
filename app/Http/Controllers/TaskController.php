<?php

namespace App\Http\Controllers;

use App\Enums\ActivityStatus;
use App\Http\Requests\Task\CompleteTaskRequest;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(private readonly TaskService $tasks) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $viewMode = $request->string('view')->toString() === 'kanban' ? 'kanban' : 'table';

        $tasks = $user->tasks()
            ->where('status', ActivityStatus::Process)
            ->with(['assigner', 'activities' => fn ($q) => $q->latest('logged_date')->latest('id')])
            ->latest()
            ->get();

        $completedTasks = $viewMode === 'kanban'
            ? $user->tasks()
                ->where('status', ActivityStatus::Completed)
                ->with(['assigner', 'activities' => fn ($q) => $q->latest('logged_date')->latest('id')])
                ->latest('completed_at')
                ->limit(10)
                ->get()
            : collect();

        return view('tasks.index', [
            'tasks' => $tasks,
            'completedTasks' => $completedTasks,
            'viewMode' => $viewMode,
        ]);
    }

    public function complete(CompleteTaskRequest $request, Task $task): RedirectResponse
    {
        $this->tasks->completeWithProof(
            $task,
            $request->validated(),
            $request->file('proof_file')
        );

        return to_route('tasks.index')->with('success', 'Tugas selesai dan otomatis dipindahkan ke Rekap Aktivitas.');
    }
}
