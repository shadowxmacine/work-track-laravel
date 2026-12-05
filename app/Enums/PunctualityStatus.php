<?php

namespace App\Enums;

enum PunctualityStatus: string
{
    case OnTime = 'Tepat Waktu';
    case Present = 'Hadir';
    case Late = 'Terlambat';
    case Alpha = 'Alpha';

    public function badgeTone(): string
    {
        return match ($this) {
            self::OnTime => 'success',
            self::Present => 'info',
            self::Late => 'warning',
            self::Alpha => 'danger',
        };
    }

    public static function fromClockInTime(string $timeHms): self
    {
        if ($timeHms <= '08:30:00') {
            return self::OnTime;
        }

        if ($timeHms <= '09:00:00') {
            return self::Present;
        }

        if ($timeHms <= '10:00:00') {
            return self::Late;
        }

        return self::Alpha;
    }
}
