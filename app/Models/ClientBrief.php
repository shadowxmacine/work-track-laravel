<?php

namespace App\Models;

use App\Enums\ClientBriefStatus;
use App\Enums\TaskPriority;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'client_name',
    'client_contact',
    'title',
    'description',
    'priority',
    'start_date',
    'due_date',
    'attachment',
    'created_by',
    'gm_id',
    'gm_note',
    'division_id',
    'manager_id',
    'manager_note',
    'supervisor_id',
    'supervisor_note',
    'status',
])]
class ClientBrief extends Model
{
    protected function casts(): array
    {
        return [
            'priority' => TaskPriority::class,
            'status' => ClientBriefStatus::class,
            'start_date' => 'date',
            'due_date' => 'date',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function gm(): BelongsTo
    {
        return $this->belongsTo(User::class, 'gm_id');
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function task(): HasOne
    {
        return $this->hasOne(Task::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(BriefComment::class)->latest();
    }

    protected function attachmentUrl(): Attribute
    {
        return Attribute::get(fn () => ($this->exists && $this->attachment)
            ? route('files.brief-attachment', $this)
            : null);
    }

    protected function formattedRange(): Attribute
    {
        return Attribute::get(fn () => $this->start_date->format('d M Y').' - '.$this->due_date->format('d M Y'));
    }
}
