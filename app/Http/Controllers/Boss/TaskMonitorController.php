<?php

namespace App\Http\Controllers\Boss;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskMonitorController extends Controller
{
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
            'readOnly' => true,
        ]);
    }
}
