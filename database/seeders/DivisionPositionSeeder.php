<?php

namespace Database\Seeders;

use App\Enums\CareerLevel;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\JobPosition;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DivisionPositionSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'Engineering & Software Development' => [
                'scope' => 'operational',
                'description' => 'Tim Pengembangan Aplikasi IT (Frontend, Backend, Full-Stack, dan Mobile).',
                'positions' => [
                    [UserRole::Manager, CareerLevel::Level4, 'Engineering Manager'],
                    [UserRole::Supervisor, CareerLevel::Level3, 'Tech Lead'],
                    [UserRole::Employee, CareerLevel::Level2, 'Full-Stack Developer'],
                    [UserRole::Employee, CareerLevel::Level2, 'Frontend Developer'],
                    [UserRole::Employee, CareerLevel::Level2, 'Backend Developer'],
                    [UserRole::Employee, CareerLevel::Level2, 'Mobile Developer'],
                    [UserRole::Intern, CareerLevel::Level1, 'Intern / Trainee Developer'],
                    [UserRole::Intern, CareerLevel::Level1, 'Siswa PKL Rekayasa Perangkat Lunak'],
                ],
            ],
            'Data & Intelligence' => [
                'scope' => 'operational',
                'description' => 'Tim Pengolahan Data IT, Analitik, Data Pipeline, dan AI.',
                'positions' => [
                    [UserRole::Manager, CareerLevel::Level4, 'Data Analytics Manager'],
                    [UserRole::Supervisor, CareerLevel::Level3, 'Data Team Lead'],
                    [UserRole::Employee, CareerLevel::Level2, 'Data Analyst'],
                    [UserRole::Employee, CareerLevel::Level2, 'Data Engineer'],
                    [UserRole::Employee, CareerLevel::Level2, 'Machine Learning / AI Engineer'],
                    [UserRole::Intern, CareerLevel::Level1, 'Data Intern / Magang'],
                    [UserRole::Intern, CareerLevel::Level1, 'Siswa PKL Data'],
                ],
            ],
            'Cybersecurity & Infrastructure' => [
                'scope' => 'operational',
                'description' => 'Tim Keamanan Siber IT, Server, Cloud, dan CI/CD.',
                'positions' => [
                    [UserRole::Manager, CareerLevel::Level4, 'Infrastructure & Security Manager'],
                    [UserRole::Supervisor, CareerLevel::Level3, 'DevOps Lead'],
                    [UserRole::Employee, CareerLevel::Level2, 'Cybersecurity Analyst / SOC'],
                    [UserRole::Employee, CareerLevel::Level2, 'Penetration Tester (Pentester)'],
                    [UserRole::Employee, CareerLevel::Level2, 'DevOps / Cloud Engineer'],
                    [UserRole::Intern, CareerLevel::Level1, 'Magang Cloud & Infrastruktur'],
                    [UserRole::Intern, CareerLevel::Level1, 'Siswa PKL Jaringan'],
                ],
            ],
            'Product, Design & Quality' => [
                'scope' => 'operational',
                'description' => 'Tim Produk Digital, Riset Desain UI/UX, dan Pengujian Kualitas QA.',
                'positions' => [
                    [UserRole::Manager, CareerLevel::Level4, 'Product Manager (PM) / Project Manager'],
                    [UserRole::Supervisor, CareerLevel::Level3, 'QA Supervisor (SPV)'],
                    [UserRole::Employee, CareerLevel::Level2, 'UI/UX Designer'],
                    [UserRole::Employee, CareerLevel::Level2, 'Quality Assurance (QA) Engineer'],
                    [UserRole::Intern, CareerLevel::Level1, 'Magang UI/UX & QA'],
                    [UserRole::Intern, CareerLevel::Level1, 'Siswa PKL Desain Digital'],
                ],
            ],
            'IT Support & Sistem Internal' => [
                'scope' => 'operational',
                'description' => 'Pengelolaan jaringan IT, perangkat keras kantor, dan aplikasi internal.',
                'positions' => [
                    [UserRole::Manager, CareerLevel::Level4, 'IT Manager'],
                    [UserRole::Supervisor, CareerLevel::Level3, 'IT Support Coordinator'],
                    [UserRole::Employee, CareerLevel::Level2, 'IT Support / SysAdmin'],
                    [UserRole::Employee, CareerLevel::Level2, 'Application Developer'],
                    [UserRole::Intern, CareerLevel::Level1, 'IT Operator / Magang'],
                    [UserRole::Intern, CareerLevel::Level1, 'Siswa PKL TKJ / IT Support'],
                ],
            ],
            'Pemasaran & Klien' => [
                'scope' => 'operational',
                'description' => 'Konsultasi klien, negosiasi kesepakatan proyek, dan pengajuan brief klien ke General Manager.',
                'positions' => [
                    [UserRole::Manager, CareerLevel::Level4, 'Manajer Pemasaran'],
                    [UserRole::Supervisor, CareerLevel::Level3, 'Supervisor Pemasaran'],
                    [UserRole::Employee, CareerLevel::Level2, 'Staff Pemasaran / Account Executive'],
                    [UserRole::Employee, CareerLevel::Level2, 'Client Relations Officer'],
                    [UserRole::Intern, CareerLevel::Level1, 'Magang Pemasaran'],
                    [UserRole::Intern, CareerLevel::Level1, 'Siswa PKL Pemasaran'],
                ],
            ],
            'Accounting & Keuangan' => [
                'scope' => 'operational',
                'description' => 'Pembukuan keuangan, perpajakan, invoice, dan audit internal.',
                'positions' => [
                    [UserRole::Manager, CareerLevel::Level4, 'Manajer Accounting'],
                    [UserRole::Supervisor, CareerLevel::Level3, 'Supervisor Keuangan'],
                    [UserRole::Employee, CareerLevel::Level2, 'Staff Accounting'],
                    [UserRole::Employee, CareerLevel::Level2, 'Staff Pajak'],
                    [UserRole::Employee, CareerLevel::Level2, 'Admin Finance'],
                    [UserRole::Intern, CareerLevel::Level1, 'Intern Keuangan'],
                    [UserRole::Intern, CareerLevel::Level1, 'Siswa PKL Akuntansi'],
                ],
            ],
            'HR & Operasional' => [
                'scope' => 'management_hr',
                'description' => 'Rekrutmen, pengisian profil karyawan, administrasi SDM, HRD, dan General Manager.',
                'positions' => [
                    [UserRole::GeneralManager, CareerLevel::Level5, 'General Manager (GM) / VP Operations'],
                    [UserRole::Hrd, CareerLevel::Level5, 'HRD (Human Resources Department)'],
                    [UserRole::Manager, CareerLevel::Level4, 'HR Manager'],
                    [UserRole::Supervisor, CareerLevel::Level3, 'HR Supervisor (SPV)'],
                    [UserRole::Employee, CareerLevel::Level2, 'Staff HR'],
                    [UserRole::Employee, CareerLevel::Level2, 'Staff Operasional'],
                    [UserRole::Intern, CareerLevel::Level1, 'Magang HR & Umum'],
                    [UserRole::Intern, CareerLevel::Level1, 'Siswa PKL Administrasi HR'],
                ],
            ],
            'Direksi & Kepemimpinan (C-Level)' => [
                'scope' => 'direksi',
                'description' => 'Pimpinan tertinggi operasional perusahaan sehari-hari (CEO, CTO, CFO, COO).',
                'positions' => [
                    [UserRole::Director, CareerLevel::Level6, 'Direktur Utama (CEO)'],
                    [UserRole::Director, CareerLevel::Level6, 'Direktur Teknologi (CTO)'],
                    [UserRole::Director, CareerLevel::Level6, 'Direktur Keuangan (CFO)'],
                    [UserRole::Director, CareerLevel::Level6, 'Direktur Operasional (COO)'],
                ],
            ],
            'Dewan Komisaris & Pemilik' => [
                'scope' => 'owner',
                'description' => 'Pemegang saham & pengawas tertinggi kinerja jajaran direksi.',
                'positions' => [
                    [UserRole::Owner, CareerLevel::Level7, 'Owner / Pemegang Saham'],
                    [UserRole::Owner, CareerLevel::Level7, 'Dewan Komisaris'],
                ],
            ],
        ];

        foreach ($catalog as $name => $config) {
            $division = Division::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'description' => $config['description'],
                    'scope' => $config['scope'],
                ]
            );

            foreach ($config['positions'] as [$role, $level, $jobName]) {
                JobPosition::updateOrCreate(
                    [
                        'division_id' => $division->id,
                        'role' => $role->value,
                        'name' => $jobName,
                    ],
                    ['career_level' => $level->value]
                );
            }
        }
    }
}
