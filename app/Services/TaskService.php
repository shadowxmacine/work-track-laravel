<?php

namespace App\Services;

use App\Enums\ActivityStatus;
use App\Models\Task;
use App\Models\User;

class TaskService
{
    public function assign(User $manager, array $data): Task
    {
        return Task::create([
            ...$data,
            'assigned_by' => $manager->id,
            'status' => ActivityStatus::Process,
        ]);
    }

    public function toggleStatus(Task $task): Task
    {
        $next = $task->status->next();

        $task->update([
            'status' => $next,
            'completed_at' => $next === ActivityStatus::Completed ? now() : null,
        ]);

        return $task;
    }
}
