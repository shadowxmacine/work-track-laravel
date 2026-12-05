<?php

namespace App\Enums;

enum CareerLevel: string
{
    case Level1 = 'level_1';
    case Level2 = 'level_2';
    case Level3 = 'level_3';
    case Level4 = 'level_4';
    case Level5 = 'level_5';
    case Level6 = 'level_6';
    case Level7 = 'level_7';

    public function numericLevel(): int
    {
        return match ($this) {
            self::Level1 => 1,
            self::Level2 => 2,
            self::Level3 => 3,
            self::Level4 => 4,
            self::Level5 => 5,
            self::Level6 => 6,
            self::Level7 => 7,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Level1 => 'Level 1: Entry-Level / Magang & PKL (Intern / PKL / Trainee)',
            self::Level2 => 'Level 2: Pelaksana / Karyawan (Staff / Officer / Specialist)',
            self::Level3 => 'Level 3: Pemimpin Tim Kecil (Team Lead / Koordinator / SPV)',
            self::Level4 => 'Level 4: Kepala Divisi (Manager)',
            self::Level5 => 'Level 5: Kepala Lintas Divisi & SDM (GM / VP / HRD)',
            self::Level6 => 'Level 6: Pimpinan Tertinggi / C-Level (CEO, CTO, CFO, COO)',
            self::Level7 => 'Level 7: Pengawas & Pemilik (Dewan Komisaris / Owner)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Level1 => 'Level 1 - Magang / PKL',
            self::Level2 => 'Level 2 - Pelaksana / Staff',
            self::Level3 => 'Level 3 - Team Lead / SPV',
            self::Level4 => 'Level 4 - Manager Divisi',
            self::Level5 => 'Level 5 - GM / HRD',
            self::Level6 => 'Level 6 - C-Level / Direksi',
            self::Level7 => 'Level 7 - Komisaris / Owner',
        };
    }

    public function defaultRole(): UserRole
    {
        return match ($this) {
            self::Level1 => UserRole::Intern,
            self::Level2 => UserRole::Employee,
            self::Level3 => UserRole::Supervisor,
            self::Level4 => UserRole::Manager,
            self::Level5 => UserRole::GeneralManager,
            self::Level6 => UserRole::Director,
            self::Level7 => UserRole::Owner,
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $level) => [$level->value => $level->label()])
            ->all();
    }
}
