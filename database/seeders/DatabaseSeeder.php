<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DivisionPositionSeeder::class,
            HolidaySeeder::class,
            UserSeeder::class,
            DemoSeeder::class,
        ]);
    }
}
