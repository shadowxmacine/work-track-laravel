<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Division;
use App\Models\JobPosition;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $ownerDiv = Division::where('slug', 'dewan-komisaris-pemilik')->first();
        $direksiDiv = Division::where('slug', 'direksi-kepemimpinan-c-level')->first();
        $hrDiv = Division::where('slug', 'hr-operasional')->first();
        $engDiv = Division::where('slug', 'engineering-software-development')->first();
        $accDiv = Division::where('slug', 'accounting-keuangan')->first();

        $pos = fn (?Division $div, string $name) => JobPosition::where('division_id', $div?->id)->where('name', $name)->first();

        $accounts = [
            [
                'name' => 'Hendra Wijaya',
                'username' => 'owner',
                'email' => 'owner@absensi.local',
                'password' => 'password',
                'role' => UserRole::Owner,
                'division_id' => $ownerDiv?->id,
                'job_position_id' => $pos($ownerDiv, 'Owner / Pemegang Saham')?->id,
                'job_title' => 'Owner / Pemegang Saham',
            ],
            [
                'name' => 'Rizki Pratama',
                'username' => 'direksi',
                'email' => 'ceo@absensi.local',
                'password' => 'password',
                'role' => UserRole::Director,
                'division_id' => $direksiDiv?->id,
                'job_position_id' => $pos($direksiDiv, 'Direktur Utama (CEO)')?->id,
                'job_title' => 'Direktur Utama (CEO)',
            ],
            [
                'name' => 'Dimas Nugroho',
                'username' => 'gm',
                'email' => 'gm@absensi.local',
                'password' => 'password',
                'role' => UserRole::GeneralManager,
                'division_id' => $hrDiv?->id,
                'job_position_id' => $pos($hrDiv, 'General Manager (GM) / VP Operations')?->id,
                'job_title' => 'General Manager (GM) / VP Operations',
            ],
            [
                'name' => 'Andi Pratama',
                'username' => 'manajer',
                'email' => 'manajer@absensi.local',
                'password' => 'password',
                'role' => UserRole::Manager,
                'division_id' => $engDiv?->id,
                'job_position_id' => $pos($engDiv, 'Engineering Manager')?->id,
                'job_title' => 'Engineering Manager',
            ],
            [
                'name' => 'Ratna Dewi',
                'username' => 'manajer_accounting',
                'email' => 'accounting.mgr@absensi.local',
                'password' => 'password',
                'role' => UserRole::Manager,
                'division_id' => $accDiv?->id,
                'job_position_id' => $pos($accDiv, 'Manajer Accounting')?->id,
                'job_title' => 'Manajer Accounting',
            ],
            [
                'name' => 'Fajar Hidayat',
                'username' => 'supervisor',
                'email' => 'supervisor@absensi.local',
                'password' => 'password',
                'role' => UserRole::Supervisor,
                'division_id' => $engDiv?->id,
                'job_position_id' => $pos($engDiv, 'Tech Lead')?->id,
                'job_title' => 'Tech Lead',
            ],
            [
                'name' => 'Budi Santoso',
                'username' => 'karyawan',
                'email' => 'karyawan@absensi.local',
                'password' => 'password',
                'role' => UserRole::Employee,
                'division_id' => $engDiv?->id,
                'job_position_id' => $pos($engDiv, 'Full-Stack Developer')?->id,
                'job_title' => 'Full-Stack Developer',
            ],
            [
                'name' => 'Siti Rahma',
                'username' => 'karyawan_accounting',
                'email' => 'siti.acc@absensi.local',
                'password' => 'password',
                'role' => UserRole::Employee,
                'division_id' => $accDiv?->id,
                'job_position_id' => $pos($accDiv, 'Staff Accounting')?->id,
                'job_title' => 'Staff Accounting',
            ],
            [
                'name' => 'Rafi Akbar',
                'username' => 'magang',
                'email' => 'magang@absensi.local',
                'password' => 'password',
                'role' => UserRole::Intern,
                'division_id' => $engDiv?->id,
                'job_position_id' => $pos($engDiv, 'Intern / Trainee Developer')?->id,
                'job_title' => 'Intern / Trainee Developer',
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
