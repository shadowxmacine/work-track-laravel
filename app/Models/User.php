<?php

namespace App\Models;

use App\Enums\EmploymentType;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'employee_code',
    'name',
    'username',
    'email',
    'gender',
    'phone',
    'password',
    'role',
    'division_id',
    'job_position_id',
    'job_title',
    'employment_type',
    'joined_at',
    'contract_ends_at',
    'annual_leave_quota',
    'avatar',
    'attendance_unlocked_date',
    'attendance_locked_reason',
])]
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
            'employment_type' => EmploymentType::class,
            'joined_at' => 'date',
            'contract_ends_at' => 'date',
            'annual_leave_quota' => 'integer',
            'attendance_unlocked_date' => 'date',
        ];
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function jobPosition(): BelongsTo
    {
        return $this->belongsTo(JobPosition::class);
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

    public function userNotifications(): HasMany
    {
        return $this->hasMany(UserNotification::class);
    }

    public function unreadUserNotificationsCount(): int
    {
        return $this->userNotifications()->whereNull('read_at')->count();
    }

    public function scopeExpiringContracts(Builder $query, int $days = 30): Builder
    {
        return $query->whereNotNull('contract_ends_at')
            ->whereDate('contract_ends_at', '>=', today())
            ->whereDate('contract_ends_at', '<=', today()->addDays($days));
    }

    protected function displayJob(): Attribute
    {
        return Attribute::get(fn () => $this->jobPosition?->name ?? $this->job_title ?? ($this->role?->label() ?? '-'));
    }

    protected function levelLabel(): Attribute
    {
        return Attribute::get(fn () => $this->jobPosition?->career_level?->shortLabel() ?? $this->role?->careerLevel()->shortLabel());
    }

    protected function divisionName(): Attribute
    {
        return Attribute::get(fn () => $this->division?->name ?? '-');
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn () => ($this->exists && $this->avatar)
            ? route('files.avatar', $this)
            : null);
    }

    public function isOwner(): bool
    {
        return $this->role === UserRole::Owner;
    }

    public function isDirector(): bool
    {
        return $this->role === UserRole::Director;
    }

    public function isBoss(): bool
    {
        return $this->role?->isExecutive() ?? false;
    }

    public function isSuperAdmin(): bool
    {
        return $this->isBoss();
    }

    public function isGeneralManager(): bool
    {
        return $this->role === UserRole::GeneralManager;
    }

    public function isHrd(): bool
    {
        return $this->role === UserRole::Hrd;
    }

    public function isEmployeeManager(): bool
    {
        return $this->role?->isEmployeeManager() ?? false;
    }

    public function isMarketing(): bool
    {
        return $this->division && str_contains(strtolower($this->division->slug), 'pemasaran');
    }

    public function isFemale(): bool
    {
        return ($this->gender ?? 'L') === 'P';
    }

    public function isAttendanceRequired(): bool
    {
        return $this->role?->isAttendanceRequired() ?? true;
    }

    public function isManager(): bool
    {
        return $this->role?->isOperationalLeader() ?? false;
    }

    public function isAdmin(): bool
    {
        return $this->role?->isManagement() ?? false;
    }

    public function isEmployee(): bool
    {
        return $this->role?->isExecutor() ?? false;
    }

    public function isAttendanceUnlockedToday(): bool
    {
        return $this->attendance_unlocked_date?->isToday() ?? false;
    }

    public function hasRole(string ...$roles): bool
    {
        return $this->role && in_array($this->role->value, $roles, true);
    }

    public function canViewEmployee(self $target): bool
    {
        if ($this->id === $target->id) {
            return true;
        }

        if ($this->isBoss()) {
            return true;
        }

        if ($this->role?->isMultiDivisionLeader()) {
            return $target->role->level() < $this->role->level();
        }

        if ($this->isManager()) {
            return $this->division_id !== null
                && $this->division_id === $target->division_id
                && $target->role->level() < $this->role->level();
        }

        return false;
    }

    public function scopeEmployees(Builder $query): Builder
    {
        return $query->whereIn('role', [UserRole::Intern->value, UserRole::Employee->value]);
    }

    public function scopeSubordinatesOf(Builder $query, self $viewer): Builder
    {
        $maxLevel = $viewer->isOwner() ? 7 : ($viewer->role->level() - 1);

        $subRoles = collect(UserRole::cases())
            ->filter(fn (UserRole $r) => $r->level() <= $maxLevel)
            ->map(fn (UserRole $r) => $r->value)
            ->values()
            ->all();

        $query->whereIn('role', $subRoles);

        if ($viewer->role === UserRole::Supervisor || $viewer->role === UserRole::Manager) {
            $query->where('division_id', $viewer->division_id);
        }

        return $query;
    }

    public function scopeManagedBy(Builder $query, self $viewer): Builder
    {
        if ($viewer->isBoss()) {
            return $query;
        }

        return $query->subordinatesOf($viewer);
    }

    public function scopeInDivision(Builder $query, ?int $divisionId): Builder
    {
        return $divisionId ? $query->where('division_id', $divisionId) : $query;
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
