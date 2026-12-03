<?php

namespace App\Models;

use App\Enums\ActivityStatus;
use App\Traits\BelongsToEmployee;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'task_id',
    'logged_date',
    'title',
    'start_date',
    'end_date',
    'status',
    'detail',
    'edit_reason',
    'edited_at',
    'completion_proof',
    'proof_file',
    'completed_at',
])]
class Activity extends Model
{
    use BelongsToEmployee;

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    protected function casts(): array
    {
        return [
            'logged_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'edited_at' => 'datetime',
            'completed_at' => 'datetime',
            'status' => ActivityStatus::class,
        ];
    }

    protected function monthLabel(): Attribute
    {
        return Attribute::get(fn () => $this->logged_date
            ->locale('id')
            ->translatedFormat('F Y'));
    }

    protected function formattedLoggedDate(): Attribute
    {
        return Attribute::get(fn () => $this->logged_date
            ->locale('id')
            ->translatedFormat('d F Y'));
    }

    protected function proofFileUrl(): Attribute
    {
        return Attribute::get(fn () => ($this->exists && $this->proof_file)
            ? route('files.activity-proof', $this)
            : null);
    }

    public function isCompleted(): bool
    {
        return $this->status === ActivityStatus::Completed;
    }
}
