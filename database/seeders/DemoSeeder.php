<?php

namespace Database\Seeders;

use App\Enums\ActivityStatus;
use App\Enums\AttendanceStatus;
use App\Enums\ClientBriefStatus;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\PunctualityStatus;
use App\Enums\TaskPriority;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\ClientBrief;
use App\Models\Leave;
use App\Models\Overtime;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $ceo = User::where('username', 'direksi')->first();
        $gm = User::where('username', 'gm')->first();
        $pm = User::where('username', 'manajer')->first();
        $spv = User::where('username', 'supervisor')->first();
        $accMgr = User::where('username', 'manajer_accounting')->first();
        $dev = User::where('username', 'karyawan')->first();
        $intern = User::where('username', 'magang')->first();
        $accStaff = User::where('username', 'karyawan_accounting')->first();
        $mktStaff = User::where('username', 'pemasaran')->first();

        if (! $dev || ! $pm) {
            return;
        }

        $yesterday = now()->subDay()->toDateString();
        $twoDaysAgo = now()->subDays(2)->toDateString();

        Attendance::updateOrCreate(
            ['user_id' => $dev->id, 'work_date' => $twoDaysAgo],
            [
                'clock_in' => '08:05:00',
                'punctuality_status' => PunctualityStatus::OnTime,
                'clock_in_status' => AttendanceStatus::Approved,
                'clock_out' => '17:10:00',
                'clock_out_status' => AttendanceStatus::Approved,
                'note' => 'Finalisasi modul API absensi & code review.',
            ]
        );

        Attendance::updateOrCreate(
            ['user_id' => $dev->id, 'work_date' => $yesterday],
            [
                'clock_in' => '08:40:00',
                'punctuality_status' => PunctualityStatus::Present,
                'clock_in_status' => AttendanceStatus::Pending,
                'clock_out' => '17:30:00',
                'clock_out_status' => AttendanceStatus::Pending,
                'note' => 'Integrasi endpoint ekspor Excel dan pengujian.',
            ]
        );

        if ($intern) {
            Attendance::updateOrCreate(
                ['user_id' => $intern->id, 'work_date' => $yesterday],
                [
                    'clock_in' => '09:15:00',
                    'punctuality_status' => PunctualityStatus::Late,
                    'clock_in_status' => AttendanceStatus::Pending,
                    'clock_out' => '16:45:00',
                    'clock_out_status' => AttendanceStatus::Pending,
                    'note' => 'Belajar struktur komponen Blade & pengujian UI.',
                ]
            );
        }

        if ($accStaff) {
            Attendance::updateOrCreate(
                ['user_id' => $accStaff->id, 'work_date' => $yesterday],
                [
                    'clock_in' => '08:15:00',
                    'punctuality_status' => PunctualityStatus::OnTime,
                    'clock_in_status' => AttendanceStatus::Pending,
                    'clock_out' => '17:00:00',
                    'clock_out_status' => AttendanceStatus::Pending,
                    'note' => 'Rekonsiliasi laporan kas harian dan pajak PPN.',
                ]
            );
        }

        if ($dev->tasks()->count() === 0) {
            $taskDone = Task::create([
                'user_id' => $dev->id,
                'assigned_by' => $pm->id,
                'title' => 'Pengembangan Dashboard Absensi Laravel 13',
                'description' => 'Upgrade tampilan dashboard & komponen Blade ke Tailwind CSS v4.',
                'priority' => TaskPriority::High,
                'start_date' => $twoDaysAgo,
                'due_date' => now()->addDays(2)->toDateString(),
                'status' => ActivityStatus::Completed,
                'completion_proof' => 'Seluruh halaman telah lolos pengujian render & npm run build.',
                'completed_at' => now()->subDay(),
            ]);

            $taskActive = Task::create([
                'user_id' => $dev->id,
                'assigned_by' => $spv?->id ?? $pm->id,
                'title' => 'Optimasi Ekspor Excel Rekap Karyawan',
                'description' => 'Integrasikan ekspor absensi, lembur, dan aktivitas dalam satu service terpusat.',
                'priority' => TaskPriority::Medium,
                'start_date' => $yesterday,
                'due_date' => now()->addDays(5)->toDateString(),
                'status' => ActivityStatus::Process,
            ]);

            Activity::create([
                'user_id' => $dev->id,
                'task_id' => $taskDone->id,
                'logged_date' => $twoDaysAgo,
                'title' => 'Implementasi UI Tailwind & Blade Components',
                'start_date' => $twoDaysAgo,
                'end_date' => $twoDaysAgo,
                'status' => ActivityStatus::Completed,
                'detail' => 'Menyelesaikan seluruh komponen card, tabel, dan modal reusable.',
                'completion_proof' => 'Seluruh halaman telah lolos pengujian render & npm run build.',
                'completed_at' => now()->subDay(),
            ]);

            Activity::create([
                'user_id' => $dev->id,
                'task_id' => $taskActive->id,
                'logged_date' => $yesterday,
                'title' => 'Refactor ExcelExportService',
                'start_date' => $yesterday,
                'end_date' => $yesterday,
                'status' => ActivityStatus::Process,
                'detail' => 'Hari ini menyelesaikan template header, border otomatis, dan streaming download.',
            ]);
        }

        if ($intern && $spv && $intern->tasks()->count() === 0) {
            Task::create([
                'user_id' => $intern->id,
                'assigned_by' => $spv->id,
                'title' => 'Dokumentasi Komponen UI Tailwind',
                'description' => 'Membuat catatan penggunaan komponen form & modal untuk tim frontend.',
                'priority' => TaskPriority::Low,
                'start_date' => $yesterday,
                'due_date' => now()->addDays(3)->toDateString(),
                'status' => ActivityStatus::Process,
            ]);
        }

        if ($accStaff && $accMgr && $accStaff->tasks()->count() === 0) {
            Task::create([
                'user_id' => $accStaff->id,
                'assigned_by' => $accMgr->id,
                'title' => 'Closing Laporan Keuangan Bulanan',
                'description' => 'Verifikasi jurnal kas besar, piutang, dan lampiran faktur pajak.',
                'priority' => TaskPriority::High,
                'start_date' => $yesterday,
                'due_date' => now()->addDays(4)->toDateString(),
                'status' => ActivityStatus::Process,
            ]);
        }

        if ($mktStaff && ClientBrief::count() === 0) {
            ClientBrief::create([
                'client_name' => 'PT Nusantara Logistik',
                'client_contact' => 'Bpk. Gunawan (0812-3456-7890)',
                'title' => 'Portal Tracking Armada & Dashboard Operasional',
                'description' => 'Klien menyepakati pembangunan modul pelacakan armada real-time lengkap dengan laporan harian ekspor Excel.',
                'priority' => TaskPriority::High,
                'start_date' => today()->toDateString(),
                'due_date' => now()->addDays(14)->toDateString(),
                'created_by' => $mktStaff->id,
                'status' => ClientBriefStatus::PendingGm,
            ]);

            if ($gm && $pm && $spv) {
                $routedBrief = ClientBrief::create([
                    'client_name' => 'CV Bintang Retail',
                    'client_contact' => 'Ibu Sinta (sinta@bintangretail.id)',
                    'title' => 'Integrasi Invoice Pembayaran Klien',
                    'description' => 'Hasil konsultasi pemasaran: integrasi invoice otomatis & notifikasi tempo tagihan.',
                    'priority' => TaskPriority::Medium,
                    'start_date' => $yesterday,
                    'due_date' => now()->addDays(7)->toDateString(),
                    'created_by' => $mktStaff->id,
                    'gm_id' => $gm->id,
                    'gm_note' => 'Setuju dikerjakan tim Engineering sesuai tenggat minggu depan.',
                    'division_id' => $pm->division_id,
                    'manager_id' => $pm->id,
                    'manager_note' => 'Delegasikan implementasi ke Tech Lead & tim Full-Stack.',
                    'supervisor_id' => $spv->id,
                    'supervisor_note' => 'Ditugaskan ke Full-Stack Developer untuk eksekusi.',
                    'status' => ClientBriefStatus::AssignedToStaff,
                ]);

                Task::create([
                    'user_id' => $dev->id,
                    'assigned_by' => $spv->id,
                    'client_brief_id' => $routedBrief->id,
                    'title' => '[Klien: CV Bintang Retail] Integrasi Invoice Pembayaran Klien',
                    'description' => 'Sesuai kesepakatan pemasaran & arahan GM/Manajer: integrasikan modul invoice otomatis.',
                    'priority' => TaskPriority::Medium,
                    'start_date' => $yesterday,
                    'due_date' => now()->addDays(7)->toDateString(),
                    'status' => ActivityStatus::Process,
                ]);
            }
        }

        if ($dev->overtimes()->count() === 0) {
            Overtime::create([
                'user_id' => $dev->id,
                'assigned_by' => $pm->id,
                'overtime_date' => $yesterday,
                'started_at' => '08:00:00',
                'ended_at' => '20:15:00',
                'agenda' => 'Deployment rilis v2 & migrasi database produksi',
                'official_note' => 'Penugasan lembur oleh '.$pm->name.' (Diketahui '.$ceo?->name.')',
            ]);
        }

        if ($dev->leaves()->count() === 0) {
            Leave::create([
                'user_id' => $dev->id,
                'leave_type' => LeaveType::Annual,
                'leave_detail' => 'Cuti Tahunan Reguler',
                'start_date' => now()->addDays(7)->toDateString(),
                'end_date' => now()->addDays(8)->toDateString(),
                'days_count' => 2,
                'exceeds_limit' => false,
                'reason' => 'Keperluan acara keluarga di luar kota.',
                'status' => LeaveStatus::PendingBoss,
                'verified_by' => $pm->id,
                'admin_note' => 'Jadwal sprint sudah aman, valid diteruskan ke Direksi / Owner.',
                'admin_verified_at' => now()->subHours(2),
            ]);
        }
    }
}
