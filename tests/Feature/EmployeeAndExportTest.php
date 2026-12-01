<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployeeAndExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_crud_employee_with_avatar_and_job_title(): void
    {
        Storage::fake('public');
        $superAdmin = User::factory()->superAdmin()->create();
        $avatar = UploadedFile::fake()->image('profil.jpg');

        $this->actingAs($superAdmin)
            ->post(route('admin.employees.store'), [
                'name' => 'Siti Aminah',
                'username' => 'siti',
                'email' => 'siti@example.com',
                'password' => 'secret123',
                'role' => UserRole::Admin->value,
                'job_title' => 'Manajer Accounting',
                'avatar' => $avatar,
            ])
            ->assertRedirect();

        $siti = User::where('username', 'siti')->firstOrFail();
        $this->assertSame('Manajer Accounting', $siti->job_title);
        $this->assertNotNull($siti->avatar);
        Storage::disk('public')->assertExists($siti->avatar);

        $oldHash = $siti->password;

        $this->actingAs($superAdmin)
            ->put(route('admin.employees.update', $siti), [
                'name' => 'Siti Updated',
                'username' => 'siti',
                'email' => 'siti@example.com',
                'password' => '',
                'role' => UserRole::Admin->value,
                'job_title' => 'Project Manajer',
            ])
            ->assertRedirect();

        $siti->refresh();
        $this->assertSame('Siti Updated', $siti->name);
        $this->assertSame('Project Manajer', $siti->job_title);
        $this->assertSame($oldHash, $siti->password);

        $this->actingAs($superAdmin)
            ->delete(route('admin.employees.destroy', $siti))
            ->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $siti->id]);
    }

    public function test_role_authorization_blocks_unauthorized_routes_and_exports(): void
    {
        $employeeA = User::factory()->create();
        $employeeB = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $boss = User::factory()->superAdmin()->create();

        $attendance = Attendance::create([
            'user_id' => $employeeA->id,
            'work_date' => today(),
            'clock_in' => '08:00:00',
            'clock_in_status' => AttendanceStatus::Pending,
        ]);

        $this->actingAs($employeeA)
            ->get(route('admin.employees.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.employees.store'), [])
            ->assertForbidden();

        // Boss strictly monitors (cannot execute manager operational actions)
        $this->actingAs($boss)
            ->patch(route('admin.recaps.verify', $attendance), ['status' => 'Disetujui'])
            ->assertForbidden();

        $this->actingAs($boss)
            ->post(route('admin.tasks.store'), [])
            ->assertForbidden();

        // Employee A cannot export Employee B's attendance
        $this->actingAs($employeeA)
            ->get(route('exports.attendance', $employeeB))
            ->assertForbidden();
    }

    public function test_employee_and_management_can_download_excel_exports(): void
    {
        $employee = User::factory()->create(['username' => 'andi']);
        $admin = User::factory()->admin()->create();
        $boss = User::factory()->superAdmin()->create();

        Attendance::create([
            'user_id' => $employee->id,
            'work_date' => '2026-12-01',
            'clock_in' => '08:00:00',
            'clock_out' => '17:00:00',
            'note' => 'Normal shift',
        ]);

        $this->actingAs($employee)
            ->get(route('exports.attendance', $employee))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($admin)->get(route('exports.overtime', $employee))->assertOk();
        $this->actingAs($boss)->get(route('exports.activity', $employee))->assertOk();
    }
}
