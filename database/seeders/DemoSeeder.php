<?php

namespace Database\Seeders;

use App\Enums\ActivityStatus;
use App\Enums\AttendanceStatus;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\TaskPriority;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Leave;
use App\Models\Overtime;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $boss = User::where('username', 'superadmin')->first();
        $manager = User::where('username', 'admin')->first();
        $employee = User::where('username', 'karyawan')->first();

        if (! $employee || ! $manager) {
            return;
        }

        $yesterday = now()->subDay()->toDateString();
        $twoDaysAgo = now()->subDays(2)->toDateString();

        Attendance::updateOrCreate(
            ['user_id' => $employee->id, 'work_date' => $twoDaysAgo],
            [
                'clock_in' => '08:05:00',
                'clock_in_status' => AttendanceStatus::Approved,
                'clock_out' => '17:10:00',
                'clock_out_status' => AttendanceStatus::Approved,
                'note' => 'Finalisasi modul laporan bulanan dan review PR tim.',
            ]
        );

        Attendance::updateOrCreate(
            ['user_id' => $employee->id, 'work_date' => $yesterday],
            [
                'clock_in' => '08:00:00',
                'clock_in_status' => AttendanceStatus::Pending,
                'clock_out' => '17:30:00',
                'clock_out_status' => AttendanceStatus::Pending,
                'note' => 'Integrasi API sinkronisasi shift dan pengujian endpoint.',
            ]
        );

        if ($employee->tasks()->count() === 0) {
            $taskDone = Task::create([
                'user_id' => $employee->id,
                'assigned_by' => $manager->id,
                'title' => 'Pengembangan Dashboard Absensi Laravel 13',
                'description' => 'Upgrade tampilan dashboard & komponen Blade ke Tailwind CSS v4.',
                'priority' => TaskPriority::High,
                'start_date' => $twoDaysAgo,
                'due_date' => now()->addDays(2)->toDateString(),
                'status' => ActivityStatus::Completed,
                'completed_at' => now()->subDay(),
            ]);

            $taskActive = Task::create([
                'user_id' => $employee->id,
                'assigned_by' => $manager->id,
                'title' => 'Optimasi Ekspor Excel Rekap Karyawan',
                'description' => 'Integrasikan ekspor absensi, lembur, dan aktivitas dalam satu service terpusat.',
                'priority' => TaskPriority::Medium,
                'start_date' => $yesterday,
                'due_date' => now()->addDays(5)->toDateString(),
                'status' => ActivityStatus::Process,
            ]);

            Activity::create([
                'user_id' => $employee->id,
                'task_id' => $taskDone->id,
                'logged_date' => $twoDaysAgo,
                'title' => 'Implementasi UI Tailwind & Blade Components',
                'start_date' => $twoDaysAgo,
                'end_date' => $yesterday,
                'status' => ActivityStatus::Completed,
                'detail' => 'Menyelesaikan seluruh komponen card, tabel, dan modal reusable.',
                'completion_proof' => 'Seluruh halaman telah lolos pengujian render & npm run build.',
                'completed_at' => now()->subDay(),
            ]);

            Activity::create([
                'user_id' => $employee->id,
                'task_id' => $taskActive->id,
                'logged_date' => $yesterday,
                'title' => 'Refactor ExcelExportService',
                'start_date' => $yesterday,
                'end_date' => now()->addDays(3)->toDateString(),
                'status' => ActivityStatus::Process,
                'detail' => 'Hari ini menyelesaikan template header, border otomatis, dan streaming download.',
            ]);
        }

        if ($employee->overtimes()->count() === 0) {
            Overtime::create([
                'user_id' => $employee->id,
                'assigned_by' => $manager->id,
                'overtime_date' => $yesterday,
                'started_at' => '08:00:00',
                'ended_at' => '20:15:00',
                'agenda' => 'Deployment rilis v2 & migrasi database produksi',
                'official_note' => 'Penugasan lembur oleh '.$manager->name.' (Disetujui '.$boss?->name.')',
            ]);
        }

        if ($employee->leaves()->count() === 0) {
            Leave::create([
                'user_id' => $employee->id,
                'leave_type' => LeaveType::Annual,
                'start_date' => now()->addDays(7)->toDateString(),
                'end_date' => now()->addDays(8)->toDateString(),
                'days_count' => 2,
                'reason' => 'Keperluan acara keluarga di luar kota.',
                'status' => LeaveStatus::PendingBoss,
                'verified_by' => $manager->id,
                'admin_note' => 'Jadwal sprint sudah aman, valid diteruskan ke Boss.',
                'admin_verified_at' => now()->subHours(2),
            ]);
        }
    }
}
