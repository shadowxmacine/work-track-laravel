<?php

namespace App\Models;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Traits\BelongsToEmployee;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'leave_type',
    'leave_detail',
    'start_date',
    'end_date',
    'days_count',
    'working_days_count',
    'exceeds_limit',
    'is_director_notice',
    'reason',
    'special_note',
    'attachment',
    'status',
    'verified_by',
    'admin_note',
    'admin_verified_at',
    'approved_by',
    'boss_note',
    'boss_decided_at',
])]
class Leave extends Model
{
    use BelongsToEmployee;

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    protected function casts(): array
    {
        return [
            'leave_type' => LeaveType::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'exceeds_limit' => 'boolean',
            'is_director_notice' => 'boolean',
            'admin_verified_at' => 'datetime',
            'boss_decided_at' => 'datetime',
            'status' => LeaveStatus::class,
        ];
    }

    protected function attachmentUrl(): Attribute
    {
        return Attribute::get(fn () => ($this->exists && $this->attachment)
            ? route('files.leave-attachment', $this)
            : null);
    }

    protected function dateRange(): Attribute
    {
        return Attribute::get(fn () => $this->start_date->format('d M Y').' - '.$this->end_date->format('d M Y'));
    }

    protected function displayCategory(): Attribute
    {
        return Attribute::get(fn () => $this->leave_detail
            ? "{$this->leave_type->value} — {$this->leave_detail}"
            : $this->leave_type->value);
    }
}
