<?php

namespace Tests\Feature;

use App\Enums\ActivityStatus;
use App\Enums\CareerLevel;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\TaskPriority;
use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Division;
use App\Models\JobPosition;
use App\Models\Leave;
use App\Models\Overtime;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViewsRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_seven_pdf_roles_pages_render_without_errors(): void
    {
        $ownerDiv = Division::create(['name' => 'Komisaris', 'slug' => 'komisaris']);
        $dirDiv = Division::create(['name' => 'Direksi', 'slug' => 'direksi']);
        $hrDiv = Division::create(['name' => 'HR & Ops', 'slug' => 'hr-ops']);
        $itDiv = Division::create(['name' => 'Engineering & Dev', 'slug' => 'eng-dev']);

        $ownerPos = JobPosition::create(['division_id' => $ownerDiv->id, 'role' => UserRole::Owner, 'career_level' => CareerLevel::Level7, 'name' => 'Owner']);
        $ceoPos = JobPosition::create(['division_id' => $dirDiv->id, 'role' => UserRole::Director, 'career_level' => CareerLevel::Level6, 'name' => 'Direktur Utama (CEO)']);
        $gmPos = JobPosition::create(['division_id' => $hrDiv->id, 'role' => UserRole::GeneralManager, 'career_level' => CareerLevel::Level5, 'name' => 'General Manager']);
        $pmPos = JobPosition::create(['division_id' => $itDiv->id, 'role' => UserRole::Manager, 'career_level' => CareerLevel::Level4, 'name' => 'Engineering Manager']);
        $spvPos = JobPosition::create(['division_id' => $itDiv->id, 'role' => UserRole::Supervisor, 'career_level' => CareerLevel::Level3, 'name' => 'Tech Lead']);
        $devPos = JobPosition::create(['division_id' => $itDiv->id, 'role' => UserRole::Employee, 'career_level' => CareerLevel::Level2, 'name' => 'Full-Stack Developer']);
        $intPos = JobPosition::create(['division_id' => $itDiv->id, 'role' => UserRole::Intern, 'career_level' => CareerLevel::Level1, 'name' => 'Intern Developer']);

        $owner = User::factory()->owner($ownerDiv, $ownerPos)->create(['name' => 'Owner Utama']);
        $direksi = User::factory()->boss($dirDiv, $ceoPos)->create(['name' => 'CEO Utama']);
        $gm = User::factory()->generalManager($hrDiv, $gmPos)->create(['name' => 'GM Dimas']);
        $manager = User::factory()->manager()->inDivision($itDiv, $pmPos)->create(['name' => 'PM Andi']);
        $supervisor = User::factory()->supervisor()->inDivision($itDiv, $spvPos)->create(['name' => 'SPV Fajar']);
        $employee = User::factory()->inDivision($itDiv, $devPos)->create(['name' => 'Galang Dev']);
        $intern = User::factory()->intern()->inDivision($itDiv, $intPos)->create(['name' => 'Rafi Magang']);

        Attendance::create([
            'user_id' => $employee->id,
            'work_date' => today(),
            'clock_in' => '08:00:00',
            'clock_out' => '17:00:00',
            'note' => 'Catatan uji',
        ]);

        $task = Task::create([
            'user_id' => $employee->id,
            'assigned_by' => $manager->id,
            'title' => 'Tugas Uji',
            'description' => 'Deskripsi tugas uji',
            'priority' => TaskPriority::Medium,
            'start_date' => today(),
            'due_date' => today()->addDays(2),
            'status' => ActivityStatus::Process,
        ]);

        Overtime::create([
            'user_id' => $employee->id,
            'assigned_by' => $manager->id,
            'overtime_date' => today(),
            'started_at' => '08:00:00',
            'ended_at' => '19:00:00',
            'agenda' => 'Agenda uji',
            'official_note' => 'Nota uji',
        ]);

        Activity::create([
            'user_id' => $employee->id,
            'task_id' => $task->id,
            'logged_date' => today(),
            'title' => 'Project Uji',
            'start_date' => today(),
            'end_date' => today(),
            'status' => ActivityStatus::Process,
            'detail' => 'Detail uji',
        ]);

        Leave::create([
            'user_id' => $employee->id,
            'leave_type' => LeaveType::Annual,
            'start_date' => today()->addDay(),
            'end_date' => today()->addDays(2),
            'days_count' => 2,
            'reason' => 'Acara keluarga',
            'status' => LeaveStatus::PendingBoss,
            'verified_by' => $manager->id,
            'admin_note' => 'Valid',
        ]);

        foreach ([$intern, $employee] as $exec) {
            foreach (['dashboard', 'attendance.index', 'attendance.history', 'tasks.index', 'activity.index', 'leaves.index'] as $route) {
                $this->actingAs($exec)->get(route($route))->assertOk();
            }
        }

        foreach (['dashboard', 'attendance.index', 'attendance.history', 'leaves.index', 'admin.tasks.index', 'admin.employees.index', 'admin.recaps.index'] as $route) {
            $this->actingAs($supervisor)->get(route($route))->assertOk();
        }

        foreach ([$manager, $gm] as $leader) {
            foreach ([
                route('dashboard'),
                route('attendance.index'),
                route('attendance.history'),
                route('leaves.index'),
                route('admin.tasks.index'),
                route('admin.overtimes.index'),
                route('admin.leaves.index'),
                route('admin.employees.index'),
                route('admin.recaps.index'),
                route('admin.recaps.attendance', $employee),
                route('admin.recaps.overtime', $employee),
                route('admin.recaps.activity', $employee),
            ] as $url) {
                $this->actingAs($leader)->get($url)->assertOk();
            }
        }

        foreach ([$direksi, $owner] as $execBoss) {
            foreach ([
                route('dashboard'),
                route('attendance.index'),
                route('attendance.history'),
                route('boss.leaves.index'),
                route('boss.tasks.index'),
                route('boss.positions.index'),
                route('admin.employees.index'),
                route('admin.recaps.index'),
                route('admin.recaps.attendance', $employee),
                route('admin.recaps.overtime', $employee),
                route('admin.recaps.activity', $employee),
            ] as $url) {
                $this->actingAs($execBoss)->get($url)->assertOk();
            }
        }
    }
}
