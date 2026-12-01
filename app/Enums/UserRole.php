<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super-admin';
    case Admin = 'admin';
    case Employee = 'karyawan';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::Employee => 'Karyawan',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::SuperAdmin => 'purple',
            self::Admin => 'info',
            self::Employee => 'success',
        };
    }

    public function isManagement(): bool
    {
        return in_array($this, [self::SuperAdmin, self::Admin], true);
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $role) => [$role->value => $role->label()])
            ->all();
    }
}
