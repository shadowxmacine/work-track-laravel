<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description', 'scope'])]
class Division extends Model
{
    public const SCOPES = [
        'operational' => 'Divisi Operasional (Level 1–4)',
        'management_hr' => 'Manajemen Operasional & HRD (Level 1–5)',
        'direksi' => 'Jajaran Direksi / C-Level (Level 6)',
        'owner' => 'Dewan Komisaris & Pemilik (Level 7)',
    ];

    public function jobPositions(): HasMany
    {
        return $this->hasMany(JobPosition::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return array<int, UserRole>
     */
    public function allowedRoles(): array
    {
        return match ($this->scope ?? 'operational') {
            'owner' => [UserRole::Owner],
            'direksi' => [UserRole::Director],
            'management_hr' => [
                UserRole::GeneralManager,
                UserRole::Hrd,
                UserRole::Manager,
                UserRole::Supervisor,
                UserRole::Employee,
                UserRole::Intern,
            ],
            default => [
                UserRole::Manager,
                UserRole::Supervisor,
                UserRole::Employee,
                UserRole::Intern,
            ],
        };
    }

    public function allowsRole(UserRole $role): bool
    {
        return in_array($role, $this->allowedRoles(), true);
    }
}
