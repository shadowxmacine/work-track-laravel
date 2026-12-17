<?php

namespace Database\Factories;

use App\Enums\EmploymentType;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\JobPosition;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'gender' => 'L',
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Employee,
            'job_title' => 'Full-Stack Developer',
            'employment_type' => EmploymentType::Permanent,
            'annual_leave_quota' => 12,
            'remember_token' => Str::random(10),
        ];
    }

    public function female(): static
    {
        return $this->state(fn () => ['gender' => 'P']);
    }

    public function owner(?Division $division = null, ?JobPosition $position = null): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Owner,
            'division_id' => $division?->id,
            'job_position_id' => $position?->id,
            'job_title' => $position?->name ?? 'Owner / Pemegang Saham',
        ]);
    }

    public function boss(?Division $division = null, ?JobPosition $position = null): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Director,
            'division_id' => $division?->id,
            'job_position_id' => $position?->id,
            'job_title' => $position?->name ?? 'Direktur Utama (CEO)',
        ]);
    }

    public function generalManager(?Division $division = null, ?JobPosition $position = null): static
    {
        return $this->state(fn () => [
            'role' => UserRole::GeneralManager,
            'division_id' => $division?->id,
            'job_position_id' => $position?->id,
            'job_title' => $position?->name ?? 'General Manager (GM)',
        ]);
    }

    public function hrd(?Division $division = null, ?JobPosition $position = null): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Hrd,
            'gender' => 'P',
            'division_id' => $division?->id,
            'job_position_id' => $position?->id,
            'job_title' => $position?->name ?? 'HRD Manager',
        ]);
    }

    public function manager(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Manager,
            'job_title' => 'Engineering Manager',
        ]);
    }

    public function supervisor(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Supervisor,
            'job_title' => 'Tech Lead',
        ]);
    }

    public function intern(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Intern,
            'job_title' => 'Intern / Magang',
        ]);
    }

    public function inDivision(Division|int $division, ?JobPosition $position = null): static
    {
        $divisionId = $division instanceof Division ? $division->id : $division;

        return $this->state(fn () => [
            'division_id' => $divisionId,
            'job_position_id' => $position?->id,
            'job_title' => $position?->name ?? 'Staff',
        ]);
    }
}
