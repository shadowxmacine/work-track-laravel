<?php

namespace App\Models;

use App\Enums\ActivityStatus;
use App\Enums\TaskPriority;
use App\Traits\BelongsToEmployee;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'assigned_by',
    'client_brief_id',
    'title',
    'description',
    'priority',
    'start_date',
    'due_date',
    'status',
    'attachment',
    'completion_proof',
    'proof_file',
    'completed_at',
])]
class Task extends Model
{
    use BelongsToEmployee;

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function clientBrief(): BelongsTo
    {
        return $this->belongsTo(ClientBrief::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'due_date' => 'date',
            'completed_at' => 'datetime',
            'priority' => TaskPriority::class,
            'status' => ActivityStatus::class,
        ];
    }

    protected function formattedRange(): Attribute
    {
        return Attribute::get(fn () => $this->start_date->format('d M Y').' - '.$this->due_date->format('d M Y'));
    }

    protected function attachmentUrl(): Attribute
    {
        return Attribute::get(fn () => ($this->exists && $this->attachment)
            ? route('files.task-attachment', $this)
            : null);
    }

    protected function proofFileUrl(): Attribute
    {
        return Attribute::get(fn () => ($this->exists && $this->proof_file)
            ? route('files.task-proof', $this)
            : null);
    }

    public function isCompleted(): bool
    {
        return $this->status === ActivityStatus::Completed;
    }
}
