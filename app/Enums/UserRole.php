<?php

namespace App\Enums;

enum UserRole: string
{
    case Intern = 'magang';
    case Employee = 'karyawan';
    case Supervisor = 'supervisor';
    case Manager = 'manajer';
    case GeneralManager = 'general_manager';
    case Hrd = 'hrd';
    case Director = 'direksi';
    case Owner = 'owner';

    public function level(): int
    {
        return match ($this) {
            self::Intern => 1,
            self::Employee => 2,
            self::Supervisor => 3,
            self::Manager => 4,
            self::GeneralManager, self::Hrd => 5,
            self::Director => 6,
            self::Owner => 7,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Intern => 'Magang / PKL',
            self::Employee => 'Karyawan / Pelaksana',
            self::Supervisor => 'Supervisor / Team Lead',
            self::Manager => 'Manajer Divisi',
            self::GeneralManager => 'General Manager / VP',
            self::Hrd => 'HRD (Human Resources)',
            self::Director => 'Direksi (C-Level)',
            self::Owner => 'Owner / Komisaris',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Intern => 'neutral',
            self::Employee => 'success',
            self::Supervisor => 'warning',
            self::Manager, self::GeneralManager, self::Hrd => 'info',
            self::Director, self::Owner => 'purple',
        };
    }

    public function careerLevel(): CareerLevel
    {
        return match ($this) {
            self::Intern => CareerLevel::Level1,
            self::Employee => CareerLevel::Level2,
            self::Supervisor => CareerLevel::Level3,
            self::Manager => CareerLevel::Level4,
            self::GeneralManager, self::Hrd => CareerLevel::Level5,
            self::Director => CareerLevel::Level6,
            self::Owner => CareerLevel::Level7,
        };
    }

    public function isExecutor(): bool
    {
        return $this->level() <= 2;
    }

    public function isOperationalLeader(): bool
    {
        return $this->level() >= 3 && $this->level() <= 5;
    }

    public function isMultiDivisionLeader(): bool
    {
        return in_array($this, [self::GeneralManager, self::Hrd], true);
    }

    public function isExecutive(): bool
    {
        return $this->level() >= 6;
    }

    public function isManagement(): bool
    {
        return $this->level() >= 3;
    }

    public function isEmployeeManager(): bool
    {
        return in_array($this, [self::Hrd, self::Director, self::Owner], true);
    }

    public function isAttendanceRequired(): bool
    {
        return $this !== self::Owner;
    }

    public function canSubmitLeave(): bool
    {
        return $this !== self::Owner;
    }

    public function canManageRole(self $target): bool
    {
        if ($this === self::Owner) {
            return true;
        }

        if ($this === self::Director) {
            return $target->level() <= 5;
        }

        if ($this === self::Hrd) {
            return $target->level() <= 4;
        }

        return false;
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $role) => [$role->value => "Level {$role->level()} - {$role->label()}"])
            ->all();
    }

    public static function optionsManageableBy(self $actor): array
    {
        return collect(self::cases())
            ->filter(fn (self $role) => $actor->canManageRole($role))
            ->mapWithKeys(fn (self $role) => [$role->value => "Level {$role->level()} - {$role->label()}"])
            ->all();
    }
}
