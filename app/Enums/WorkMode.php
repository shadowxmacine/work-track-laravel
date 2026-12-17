<?php

namespace App\Enums;

enum WorkMode: string
{
    case Wfo = 'WFO';
    case Wfh = 'WFH';
    case Field = 'Dinas Luar';

    public function label(): string
    {
        return match ($this) {
            self::Wfo => 'WFO (Kantor)',
            self::Wfh => 'WFH (Remote)',
            self::Field => 'Dinas Luar / Klien',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Wfo => 'info',
            self::Wfh => 'purple',
            self::Field => 'amber',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $mode) => [$mode->value => $mode->label()])
            ->all();
    }
}
