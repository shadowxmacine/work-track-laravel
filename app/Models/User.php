<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'username', 'email', 'password', 'role', 'job_title', 'avatar'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function overtimes(): HasMany
    {
        return $this->hasMany(Overtime::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_by');
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class);
    }

    protected function displayJob(): Attribute
    {
        return Attribute::get(fn () => $this->job_title ?: ($this->role?->label() ?? '-'));
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn () => $this->avatar ? Storage::url($this->avatar) : null);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    public function isBoss(): bool
    {
        return $this->isSuperAdmin();
    }

    public function isManager(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isAdmin(): bool
    {
        return $this->role?->isManagement() ?? false;
    }

    public function isEmployee(): bool
    {
        return $this->role === UserRole::Employee;
    }

    public function hasRole(string ...$roles): bool
    {
        return $this->role && in_array($this->role->value, $roles, true);
    }

    public function canViewEmployee(self $employee): bool
    {
        return $this->isAdmin() || $this->id === $employee->id;
    }

    public function scopeEmployees(Builder $query): Builder
    {
        return $query->where('role', UserRole::Employee);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q
            ->where('name', 'like', "%{$term}%")
            ->orWhere('username', 'like', "%{$term}%")
            ->orWhere('email', 'like', "%{$term}%")
            ->orWhere('job_title', 'like', "%{$term}%")
        );
    }
}
