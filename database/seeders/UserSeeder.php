<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Boss Perusahaan',
                'username' => 'superadmin',
                'email' => 'superadmin@absensi.local',
                'password' => 'password',
                'role' => UserRole::SuperAdmin,
                'job_title' => 'Direktur Utama',
            ],
            [
                'name' => 'Project Manajer',
                'username' => 'admin',
                'email' => 'admin@absensi.local',
                'password' => 'password',
                'role' => UserRole::Admin,
                'job_title' => 'Project Manajer',
            ],
            [
                'name' => 'Budi Santoso',
                'username' => 'karyawan',
                'email' => 'karyawan@absensi.local',
                'password' => 'password',
                'role' => UserRole::Employee,
                'job_title' => 'Fullstack Developer',
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['username' => $account['username']],
                $account
            );
        }
    }
}
