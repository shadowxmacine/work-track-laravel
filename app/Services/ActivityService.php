<?php

namespace App\Services;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class ActivityService
{
    public function createProgress(User $employee, array $data): Activity
    {
        $task = Task::findOrFail($data['task_id']);
        abort_unless($task->user_id === $employee->id, 403);

        return $employee->activities()->create([
            'task_id' => $task->id,
            'logged_date' => today(),
            'title' => $data['title'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'status' => ActivityStatus::Process,
            'detail' => $data['detail'],
        ]);
    }

    public function editWithReason(Activity $activity, array $data): Activity
    {
        $activity->update([
            'title' => $data['title'],
            'detail' => $data['detail'],
            'edit_reason' => $data['edit_reason'],
            'edited_at' => now(),
        ]);

        return $activity;
    }

    public function markCompleted(Activity $activity, array $data, ?UploadedFile $proofFile = null): Activity
    {
        if ($activity->isCompleted()) {
            throw ValidationException::withMessages([
                'activity' => 'Aktivitas ini sudah ditandai selesai.',
            ]);
        }

        $activity->update([
            'status' => ActivityStatus::Completed,
            'completion_proof' => $data['completion_proof'],
            'proof_file' => $proofFile ? $proofFile->store('proofs', 'public') : $activity->proof_file,
            'completed_at' => now(),
        ]);

        if (! empty($data['complete_task']) && $activity->task) {
            $activity->task->update([
                'status' => ActivityStatus::Completed,
                'completed_at' => now(),
            ]);
        }

        return $activity;
    }
}
