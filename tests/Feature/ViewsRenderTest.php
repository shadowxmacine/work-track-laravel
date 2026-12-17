<?php

namespace Tests\Feature;

use App\Enums\ActivityStatus;
use App\Enums\CareerLevel;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\PunctualityStatus;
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

    public function test_all_roles_pages_render_without_errors(): void
    {
        $ownerDiv = Division::create(['name' => 'Komisaris', 'slug' => 'komisaris', 'scope' => 'owner']);
        $dirDiv = Division::create(['name' => 'Direksi', 'slug' => 'direksi', 'scope' => 'direksi']);
        $hrDiv = Division::create(['name' => 'HR & Ops', 'slug' => 'hr-ops', 'scope' => 'management_hr']);
        $itDiv = Division::create(['name' => 'Engineering & Dev', 'slug' => 'eng-dev', 'scope' => 'operational']);
        $mktDiv = Division::create(['name' => 'Pemasaran & Klien', 'slug' => 'pemasaran-klien', 'scope' => 'operational']);

        $ownerPos = JobPosition::create(['division_id' => $ownerDiv->id, 'role' => UserRole::Owner, 'career_level' => CareerLevel::Level7, 'name' => 'Owner']);
        $ceoPos = JobPosition::create(['division_id' => $dirDiv->id, 'role' => UserRole::Director, 'career_level' => CareerLevel::Level6, 'name' => 'Direktur Utama (CEO)']);
        $gmPos = JobPosition::create(['division_id' => $hrDiv->id, 'role' => UserRole::GeneralManager, 'career_level' => CareerLevel::Level5, 'name' => 'General Manager']);
        $hrdPos = JobPosition::create(['division_id' => $hrDiv->id, 'role' => UserRole::Hrd, 'career_level' => CareerLevel::Level5, 'name' => 'HRD']);
        $pmPos = JobPosition::create(['division_id' => $itDiv->id, 'role' => UserRole::Manager, 'career_level' => CareerLevel::Level4, 'name' => 'Engineering Manager']);
        $spvPos = JobPosition::create(['division_id' => $itDiv->id, 'role' => UserRole::Supervisor, 'career_level' => CareerLevel::Level3, 'name' => 'Tech Lead']);
        $devPos = JobPosition::create(['division_id' => $itDiv->id, 'role' => UserRole::Employee, 'career_level' => CareerLevel::Level2, 'name' => 'Full-Stack Developer']);
        $intPos = JobPosition::create(['division_id' => $itDiv->id, 'role' => UserRole::Intern, 'career_level' => CareerLevel::Level1, 'name' => 'Intern Developer']);
        $mktPos = JobPosition::create(['division_id' => $mktDiv->id, 'role' => UserRole::Employee, 'career_level' => CareerLevel::Level2, 'name' => 'Staff Pemasaran']);

        $owner = User::factory()->owner($ownerDiv, $ownerPos)->create(['name' => 'Owner Utama']);
        $direksi = User::factory()->boss($dirDiv, $ceoPos)->create(['name' => 'CEO Utama']);
        $gm = User::factory()->generalManager($hrDiv, $gmPos)->create(['name' => 'GM Dimas']);
        $hrd = User::factory()->hrd($hrDiv, $hrdPos)->create(['name' => 'HRD Nadia']);
        $manager = User::factory()->manager()->inDivision($itDiv, $pmPos)->create(['name' => 'PM Andi']);
        $supervisor = User::factory()->supervisor()->inDivision($itDiv, $spvPos)->create(['name' => 'SPV Fajar']);
        $employee = User::factory()->inDivision($itDiv, $devPos)->create(['name' => 'Galang Dev']);
        $intern = User::factory()->intern()->inDivision($itDiv, $intPos)->create(['name' => 'Rafi Magang']);
        $marketing = User::factory()->female()->inDivision($mktDiv, $mktPos)->create(['name' => 'Rina Marketing']);

        Attendance::create([
            'user_id' => $employee->id,
            'work_date' => today(),
            'clock_in' => '08:00:00',
            'punctuality_status' => PunctualityStatus::OnTime,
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
            'leave_detail' => 'Cuti Tahunan Reguler',
            'start_date' => today()->addDay(),
            'end_date' => today()->addDays(2),
            'days_count' => 2,
            'reason' => 'Acara keluarga',
            'status' => LeaveStatus::PendingBoss,
            'verified_by' => $manager->id,
            'admin_note' => 'Valid',
        ]);

        foreach ([$intern, $employee, $marketing] as $exec) {
            foreach (['dashboard', 'attendance.index', 'attendance.history', 'briefs.index', 'tasks.index', 'activity.index', 'leaves.index', 'profile.edit', 'notifications.index'] as $route) {
                $this->actingAs($exec)->get(route($route))->assertOk();
            }
            $this->actingAs($exec)->get(route('leaves.index', ['view' => 'calendar']))->assertOk();
            $this->actingAs($exec)->get(route('tasks.index', ['view' => 'kanban']))->assertOk();
            $this->actingAs($exec)->get(route('briefs.index', ['view' => 'kanban']))->assertOk();
        }

        foreach (['dashboard', 'attendance.index', 'attendance.history', 'briefs.index', 'leaves.index', 'admin.tasks.index', 'admin.employees.index', 'admin.recaps.index', 'profile.edit', 'notifications.index'] as $route) {
            $this->actingAs($supervisor)->get(route($route))->assertOk();
        }

        foreach ([$manager, $gm] as $leader) {
            foreach ([
                route('dashboard'),
                route('attendance.index'),
                route('attendance.history'),
                route('briefs.index'),
                route('briefs.index', ['view' => 'kanban']),
                route('leaves.index'),
                route('admin.tasks.index'),
                route('admin.tasks.index', ['view' => 'kanban']),
                route('admin.overtimes.index'),
                route('admin.leaves.index'),
                route('admin.leaves.index', ['view' => 'calendar']),
                route('admin.employees.index'),
                route('admin.recaps.index'),
                route('admin.recaps.attendance', $employee),
                route('admin.recaps.overtime', $employee),
                route('admin.recaps.activity', $employee),
                route('profile.edit'),
                route('notifications.index'),
            ] as $url) {
                $this->actingAs($leader)->get($url)->assertOk();
            }
        }

        // HRD pages render OK (including holidays & audit logs)
        foreach ([
            route('dashboard'),
            route('attendance.index'),
            route('attendance.history'),
            route('briefs.index'),
            route('leaves.index'),
            route('admin.leaves.index'),
            route('admin.employees.index'),
            route('admin.recaps.index'),
            route('holidays.index'),
            route('audit-logs.index'),
            route('profile.edit'),
            route('notifications.index'),
        ] as $url) {
            $this->actingAs($hrd)->get($url)->assertOk();
        }

        // Director has attendance & leave notice + executive pages
        foreach ([
            route('dashboard'),
            route('attendance.index'),
            route('attendance.history'),
            route('leaves.index'),
            route('briefs.index'),
            route('boss.leaves.index'),
            route('boss.leaves.index', ['view' => 'calendar']),
            route('boss.tasks.index'),
            route('boss.tasks.index', ['view' => 'kanban']),
            route('boss.positions.index'),
            route('admin.employees.index'),
            route('admin.recaps.index'),
            route('admin.recaps.attendance', $employee),
            route('admin.recaps.overtime', $employee),
            route('admin.recaps.activity', $employee),
            route('holidays.index'),
            route('audit-logs.index'),
            route('profile.edit'),
            route('notifications.index'),
        ] as $url) {
            $this->actingAs($direksi)->get($url)->assertOk();
        }

        // Owner has executive pages & brief monitoring, NO attendance or leave submission
        foreach ([
            route('dashboard'),
            route('briefs.index'),
            route('boss.leaves.index'),
            route('boss.tasks.index'),
            route('boss.positions.index'),
            route('admin.employees.index'),
            route('admin.recaps.index'),
            route('admin.recaps.attendance', $employee),
            route('admin.recaps.overtime', $employee),
            route('admin.recaps.activity', $employee),
            route('holidays.index'),
            route('audit-logs.index'),
            route('profile.edit'),
            route('notifications.index'),
        ] as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }

        $this->actingAs($owner)->get(route('attendance.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('attendance.history'))->assertForbidden();
        $this->actingAs($owner)->get(route('leaves.index'))->assertForbidden();
    }
}
