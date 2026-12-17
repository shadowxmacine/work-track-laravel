<?php

namespace App\Services;

use App\Enums\ActivityStatus;
use App\Enums\ClientBriefStatus;
use App\Models\ClientBrief;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class TaskService
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {}

    public function assign(User $manager, array $data, ?UploadedFile $attachment = null): Task
    {
        $employee = User::findOrFail($data['user_id']);
        abort_unless($manager->canViewEmployee($employee), 403);

        $payload = collect($data)->except('attachment')->all();

        $task = Task::create([
            ...$payload,
            'assigned_by' => $manager->id,
            'status' => ActivityStatus::Process,
            'attachment' => $attachment?->store('tasks', 'public'),
        ]);

        $this->notifications->notify(
            $employee,
            'task',
            'Penugasan Baru',
            "{$manager->name} memberikan tugas: {$task->title} (Tenggat {$task->due_date->format('d M Y')}).",
            route('tasks.index')
        );

        $this->audit->log(
            $manager,
            'task.assigned',
            $task,
            "Menugaskan '{$task->title}' kepada {$employee->name}."
        );

        return $task;
    }

    public function completeWithProof(Task $task, array $data, ?UploadedFile $proofFile = null): Task
    {
        if ($task->isCompleted()) {
            throw ValidationException::withMessages([
                'task' => 'Tugas ini sudah ditandai selesai.',
            ]);
        }

        $storedProof = $proofFile?->store('proofs', 'public');
        $now = now();

        $task->update([
            'status' => ActivityStatus::Completed,
            'completion_proof' => $data['completion_proof'],
            'proof_file' => $storedProof ?? $task->proof_file,
            'completed_at' => $now,
        ]);

        $this->syncClientBriefStatus($task->client_brief_id);

        $hasOpenProgress = $task->activities()
            ->where('status', ActivityStatus::Process)
            ->exists();

        if (! $hasOpenProgress) {
            $task->activities()->create([
                'user_id' => $task->user_id,
                'logged_date' => today(),
                'title' => $task->title,
                'start_date' => $task->start_date,
                'end_date' => today(),
                'status' => ActivityStatus::Completed,
                'detail' => $task->description,
                'completion_proof' => $data['completion_proof'],
                'proof_file' => $storedProof ?? $task->proof_file,
                'completed_at' => $now,
            ]);
        } else {
            $updateData = [
                'status' => ActivityStatus::Completed,
                'completion_proof' => $data['completion_proof'],
                'completed_at' => $now,
            ];

            if ($storedProof !== null) {
                $updateData['proof_file'] = $storedProof;
            }

            $task->activities()
                ->where('status', ActivityStatus::Process)
                ->update($updateData);
        }

        if ($task->assigner) {
            $this->notifications->notify(
                $task->assigner,
                'task',
                'Tugas Selesai Dilaporkan',
                "{$task->user?->name} menuntaskan tugas '{$task->title}' beserta bukti penyelesaian.",
                route('admin.tasks.index')
            );
        }

        $this->audit->log(
            $task->user,
            'task.completed',
            $task,
            "{$task->user?->name} menuntaskan tugas '{$task->title}'."
        );

        return $task;
    }

    public function toggleStatus(Task $task, ?User $actor = null): Task
    {
        $next = $task->status->next();
        $now = now();

        $task->update([
            'status' => $next,
            'completed_at' => $next === ActivityStatus::Completed ? $now : null,
        ]);

        $this->syncClientBriefStatus($task->client_brief_id);

        if ($next === ActivityStatus::Completed) {
            $hasOpenProgress = $task->activities()
                ->where('status', ActivityStatus::Process)
                ->exists();

            if ($hasOpenProgress) {
                $task->activities()
                    ->where('status', ActivityStatus::Process)
                    ->update([
                        'status' => ActivityStatus::Completed,
                        'completion_proof' => $task->completion_proof ?? 'Ditandai selesai oleh pimpinan.',
                        'completed_at' => $now,
                    ]);
            } elseif ($task->activities()->count() === 0) {
                $task->activities()->create([
                    'user_id' => $task->user_id,
                    'logged_date' => today(),
                    'title' => $task->title,
                    'start_date' => $task->start_date,
                    'end_date' => today(),
                    'status' => ActivityStatus::Completed,
                    'detail' => $task->description,
                    'completion_proof' => $task->completion_proof ?? 'Ditandai selesai oleh pimpinan.',
                    'proof_file' => $task->proof_file,
                    'completed_at' => $now,
                ]);
            }
        }

        $this->audit->log(
            $actor,
            'task.toggled',
            $task,
            "Status tugas '{$task->title}' diubah menjadi {$next->label()}."
        );

        return $task;
    }

    private function syncClientBriefStatus(?int $briefId): void
    {
        if (! $briefId) {
            return;
        }

        $brief = ClientBrief::find($briefId);
        if (! $brief) {
            return;
        }

        $allCompleted = $brief->tasks()->exists()
            && ! $brief->tasks()->where('status', '!=', ActivityStatus::Completed->value)->exists();

        $brief->update([
            'status' => $allCompleted ? ClientBriefStatus::Completed : ClientBriefStatus::AssignedToStaff,
        ]);
    }
}
