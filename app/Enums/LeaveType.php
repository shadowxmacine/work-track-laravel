<?php

namespace App\Enums;

enum LeaveType: string
{
    case Annual = 'Cuti Tahunan';
    case Sick = 'Izin Sakit';
    case Special = 'Cuti Khusus';

    public const ANNUAL_HOLIDAY_DETAILS = [
        'Cuti Hari Raya Lebaran',
        'Cuti Hari Raya Imlek',
        'Hari Raya Natal',
        'Hari Raya Waisak',
        'Hari Raya Nyepi',
    ];

    public const ANNUAL_DETAILS = [
        'Cuti Hari Raya Lebaran' => 'Cuti Hari Raya Lebaran (Maks 7 hari)',
        'Cuti Hari Raya Imlek' => 'Cuti Hari Raya Imlek (Maks 7 hari)',
        'Hari Raya Natal' => 'Hari Raya Natal (Maks 7 hari)',
        'Hari Raya Waisak' => 'Hari Raya Waisak (Maks 7 hari)',
        'Hari Raya Nyepi' => 'Hari Raya Nyepi (Maks 7 hari)',
        'Cuti Tahunan Reguler' => 'Cuti Tahunan Reguler / Keperluan Pribadi',
    ];

    public const SPECIAL_DETAILS = [
        'Melahirkan' => 'Cuti Melahirkan (± 3 Bulan / Khusus Perempuan)',
        'Kerabat Meninggal' => 'Kerabat Meninggal',
        'Sakit Berkepanjangan' => 'Cuti Sakit Jangka Panjang / Pasca Operasi (± 2 Bulan)',
        'Cuti Hari Raya' => 'Cuti Hari Raya Khusus (Maks 7 hari)',
        'Other' => 'Other (Keterangan Khusus)',
    ];

    public static function detailOptionsFor(self $type, ?string $gender = null): array
    {
        return match ($type) {
            self::Annual => self::ANNUAL_DETAILS,
            self::Sick => [],
            self::Special => collect(self::SPECIAL_DETAILS)
                ->reject(fn (string $label, string $key) => $key === 'Melahirkan' && $gender === 'L')
                ->all(),
        };
    }

    public function maxRecommendedDays(?string $detail = null): ?int
    {
        return match ($this) {
            self::Sick => 7,
            self::Annual => in_array($detail, self::ANNUAL_HOLIDAY_DETAILS, true) ? 7 : null,
            self::Special => match ($detail) {
                'Melahirkan' => 90,
                'Sakit Berkepanjangan' => 60,
                'Cuti Hari Raya' => 7,
                default => null,
            },
        };
    }

    public function locksAttendanceOnExceed(?string $detail = null): bool
    {
        return match ($this) {
            self::Sick => true,
            self::Annual => in_array($detail, self::ANNUAL_HOLIDAY_DETAILS, true),
            self::Special => $detail === 'Cuti Hari Raya',
        };
    }

    public function usesAnnualQuota(): bool
    {
        return $this === self::Annual;
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $type) => [$type->value => $type->value])
            ->all();
    }
}
