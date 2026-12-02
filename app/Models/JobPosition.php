<?php

namespace App\Models;

use App\Enums\CareerLevel;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['division_id', 'role', 'career_level', 'name'])]
class JobPosition extends Model
{
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'career_level' => CareerLevel::class,
        ];
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
