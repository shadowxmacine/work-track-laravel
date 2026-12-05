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
        $mktDiv = Division::where('slug', 'pemasaran-klien')->first();

        $pos = fn (?Division $div, string $name) => JobPosition::where('division_id', $div?->id)->where('name', $name)->first();

        $accounts = [
            [
                'name' => 'Hendra Wijaya',
                'username' => 'owner',
                'email' => 'owner@absensi.local',
                'gender' => 'L',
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
                'gender' => 'L',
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
                'gender' => 'L',
                'password' => 'password',
                'role' => UserRole::GeneralManager,
                'division_id' => $hrDiv?->id,
                'job_position_id' => $pos($hrDiv, 'General Manager (GM) / VP Operations')?->id,
                'job_title' => 'General Manager (GM) / VP Operations',
            ],
            [
                'name' => 'Nadia Kusuma',
                'username' => 'hrd',
                'email' => 'hrd@absensi.local',
                'gender' => 'P',
                'password' => 'password',
                'role' => UserRole::Hrd,
                'division_id' => $hrDiv?->id,
                'job_position_id' => $pos($hrDiv, 'HRD (Human Resources Department)')?->id,
                'job_title' => 'HRD (Human Resources Department)',
            ],
            [
                'name' => 'Andi Pratama',
                'username' => 'manajer',
                'email' => 'manajer@absensi.local',
                'gender' => 'L',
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
                'gender' => 'P',
                'password' => 'password',
                'role' => UserRole::Manager,
                'division_id' => $accDiv?->id,
                'job_position_id' => $pos($accDiv, 'Manajer Accounting')?->id,
                'job_title' => 'Manajer Accounting',
            ],
            [
                'name' => 'Dewi Lestari',
                'username' => 'manajer_pemasaran',
                'email' => 'pemasaran.mgr@absensi.local',
                'gender' => 'P',
                'password' => 'password',
                'role' => UserRole::Manager,
                'division_id' => $mktDiv?->id,
                'job_position_id' => $pos($mktDiv, 'Manajer Pemasaran')?->id,
                'job_title' => 'Manajer Pemasaran',
            ],
            [
                'name' => 'Fajar Hidayat',
                'username' => 'supervisor',
                'email' => 'supervisor@absensi.local',
                'gender' => 'L',
                'password' => 'password',
                'role' => UserRole::Supervisor,
                'division_id' => $engDiv?->id,
                'job_position_id' => $pos($engDiv, 'Tech Lead')?->id,
                'job_title' => 'Tech Lead',
            ],
            [
                'name' => 'Bagus Prakoso',
                'username' => 'supervisor_pemasaran',
                'email' => 'pemasaran.spv@absensi.local',
                'gender' => 'L',
                'password' => 'password',
                'role' => UserRole::Supervisor,
                'division_id' => $mktDiv?->id,
                'job_position_id' => $pos($mktDiv, 'Supervisor Pemasaran')?->id,
                'job_title' => 'Supervisor Pemasaran',
            ],
            [
                'name' => 'Budi Santoso',
                'username' => 'karyawan',
                'email' => 'karyawan@absensi.local',
                'gender' => 'L',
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
                'gender' => 'P',
                'password' => 'password',
                'role' => UserRole::Employee,
                'division_id' => $accDiv?->id,
                'job_position_id' => $pos($accDiv, 'Staff Accounting')?->id,
                'job_title' => 'Staff Accounting',
            ],
            [
                'name' => 'Rina Marlina',
                'username' => 'pemasaran',
                'email' => 'pemasaran@absensi.local',
                'gender' => 'P',
                'password' => 'password',
                'role' => UserRole::Employee,
                'division_id' => $mktDiv?->id,
                'job_position_id' => $pos($mktDiv, 'Staff Pemasaran / Account Executive')?->id,
                'job_title' => 'Staff Pemasaran / Account Executive',
            ],
            [
                'name' => 'Rafi Akbar',
                'username' => 'magang',
                'email' => 'magang@absensi.local',
                'gender' => 'L',
                'password' => 'password',
                'role' => UserRole::Intern,
                'division_id' => $engDiv?->id,
                'job_position_id' => $pos($engDiv, 'Intern / Trainee Developer')?->id,
                'job_title' => 'Intern / Trainee Developer',
            ],
            [
                'name' => 'Andra Putra',
                'username' => 'pkl',
                'email' => 'pkl@absensi.local',
                'gender' => 'L',
                'password' => 'password',
                'role' => UserRole::Intern,
                'division_id' => $engDiv?->id,
                'job_position_id' => $pos($engDiv, 'Siswa PKL Rekayasa Perangkat Lunak')?->id,
                'job_title' => 'Siswa PKL Rekayasa Perangkat Lunak',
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
