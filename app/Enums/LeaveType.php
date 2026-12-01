<?php

namespace App\Enums;

enum LeaveType: string
{
    case Annual = 'Cuti Tahunan';
    case Sick = 'Cuti Sakit';
    case Urgent = 'Izin Penting';
    case Special = 'Cuti Khusus';

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $type) => [$type->value => $type->value])
            ->all();
    }
}
