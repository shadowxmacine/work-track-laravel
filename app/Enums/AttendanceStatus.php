<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Pending = 'Menunggu';
    case Approved = 'Disetujui';
    case Rejected = 'Ditolak';

    public function badgeTone(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $status) => [$status->value => $status->value])
            ->all();
    }
}
