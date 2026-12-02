<?php

namespace App\Services;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\Task;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ActivityService
{
    public function createProgress(User $employee, array $data): Activity
    {
        $task = Task::findOrFail($data['task_id']);
        abort_unless($task->user_id === $employee->id, 403);

        if ($task->isCompleted()) {
            throw ValidationException::withMessages([
                'task_id' => 'Tugas yang sudah selesai tidak dapat ditambah progresnya.',
            ]);
        }

        $today = today();

        return $employee->activities()->create([
            'task_id' => $task->id,
            'logged_date' => $today,
            'title' => $data['title'],
            'start_date' => $today,
            'end_date' => $today,
            'status' => ActivityStatus::Process,
            'detail' => $data['detail'],
        ]);
    }

    public function editWithReason(Activity $activity, array $data): Activity
    {
        if ($activity->isCompleted() || $activity->task?->isCompleted()) {
            throw ValidationException::withMessages([
                'activity' => 'Aktivitas atau tugas yang sudah selesai tidak dapat diedit lagi.',
            ]);
        }

        $activity->update([
            'title' => $data['title'],
            'detail' => $data['detail'],
            'edit_reason' => $data['edit_reason'],
            'edited_at' => now(),
        ]);

        return $activity;
    }
}
