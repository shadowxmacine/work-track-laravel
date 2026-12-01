<?php

namespace Tests\Feature;

use App\Enums\ActivityStatus;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\TaskPriority;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Leave;
use App\Models\Overtime;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViewsRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_employee_admin_and_boss_pages_render_without_errors(): void
    {
        $boss = User::factory()->superAdmin()->create(['name' => 'Boss Utama']);
        $admin = User::factory()->admin()->create(['name' => 'PM Andi']);
        $employee = User::factory()->create(['name' => 'Galang Uji']);

        Attendance::create([
            'user_id' => $employee->id,
            'work_date' => today(),
            'clock_in' => '08:00:00',
            'clock_out' => '17:00:00',
            'note' => 'Catatan uji',
        ]);

        $task = Task::create([
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
            'title' => 'Tugas Uji',
            'description' => 'Deskripsi tugas uji',
            'priority' => TaskPriority::Medium,
            'start_date' => today(),
            'due_date' => today()->addDays(2),
            'status' => ActivityStatus::Process,
        ]);

        Overtime::create([
            'user_id' => $employee->id,
            'assigned_by' => $admin->id,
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
            'end_date' => today()->addDay(),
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
            'verified_by' => $admin->id,
            'admin_note' => 'Valid',
        ]);

        $this->actingAs($employee)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Total Jam Kerja Pada Hari Ini');

        foreach (['attendance.index', 'attendance.history', 'tasks.index', 'activity.create', 'activity.index', 'leaves.index'] as $route) {
            $this->actingAs($employee)->get(route($route))->assertOk();
        }

        foreach ([
            route('dashboard'),
            route('admin.tasks.index'),
            route('admin.overtimes.index'),
            route('admin.leaves.index'),
            route('admin.employees.index'),
            route('admin.recaps.index'),
            route('admin.recaps.attendance', $employee),
            route('admin.recaps.overtime', $employee),
            route('admin.recaps.activity', $employee),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        foreach ([
            route('dashboard'),
            route('boss.leaves.index'),
            route('boss.tasks.index'),
            route('admin.employees.index'),
            route('admin.recaps.index'),
            route('admin.recaps.attendance', $employee),
            route('admin.recaps.overtime', $employee),
            route('admin.recaps.activity', $employee),
        ] as $url) {
            $this->actingAs($boss)->get($url)->assertOk();
        }
    }
}
