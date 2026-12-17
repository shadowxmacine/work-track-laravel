<?php

namespace Database\Seeders;

use App\Models\Holiday;
use Illuminate\Database\Seeder;

class HolidaySeeder extends Seeder
{
    public function run(): void
    {
        $holidays = [
            ['2026-12-25', 'Hari Raya Natal', 'Libur Nasional Natal'],
            ['2026-12-26', 'Cuti Bersama Natal', 'Cuti bersama resmi perusahaan'],
            ['2027-01-01', 'Tahun Baru 2027 Masehi', 'Hari libur nasional tahun baru'],
            ['2027-02-06', 'Tahun Baru Imlek 2578', 'Hari libur nasional Imlek'],
            ['2027-03-09', 'Hari Suci Nyepi Tahun Baru Saka 1949', 'Hari libur nasional Nyepi'],
            ['2027-03-10', 'Hari Raya Idul Fitri 1448 H (Hari 1)', 'Hari libur nasional Lebaran'],
            ['2027-03-11', 'Hari Raya Idul Fitri 1448 H (Hari 2)', 'Hari libur nasional Lebaran'],
            ['2027-03-26', 'Wafat Yesus Kristus', 'Hari libur nasional Paskah'],
            ['2027-05-01', 'Hari Buruh Internasional', 'Hari libur nasional'],
            ['2027-05-20', 'Hari Raya Waisak 2571 BE', 'Hari libur nasional Waisak'],
            ['2027-08-17', 'Hari Kemerdekaan RI ke-82', 'Hari libur nasional 17 Agustus'],
        ];

        foreach ($holidays as [$date, $name, $desc]) {
            Holiday::updateOrCreate(
                ['holiday_date' => $date],
                [
                    'name' => $name,
                    'is_national' => true,
                    'description' => $desc,
                ]
            );
        }
    }
}
