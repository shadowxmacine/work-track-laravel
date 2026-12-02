<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\CareerLevel;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Division;
use App\Models\JobPosition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployeeAndExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_and_direksi_hierarchy_rules_on_accounts_and_positions(): void
    {
        Storage::fake('public');
        $direksiDiv = Division::create(['name' => 'Direksi', 'slug' => 'direksi']);
        $accDiv = Division::create(['name' => 'Accounting & Keuangan', 'slug' => 'accounting-keuangan']);

        $owner = User::factory()->owner()->create();
        $direksi = User::factory()->boss($direksiDiv)->create();

        // Owner creates Director & Manager & Employee positions with matching CareerLevel
        $this->actingAs($owner)
            ->post(route('boss.positions.store'), [
                'division_id' => $direksiDiv->id,
                'role' => UserRole::Director->value,
                'career_level' => CareerLevel::Level6->value,
                'name' => 'Direktur Keuangan (CFO)',
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->post(route('boss.positions.store'), [
                'division_id' => $accDiv->id,
                'role' => UserRole::Manager->value,
                'career_level' => CareerLevel::Level4->value,
                'name' => 'Manajer Accounting',
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->post(route('boss.positions.store'), [
                'division_id' => $accDiv->id,
                'role' => UserRole::Employee->value,
                'career_level' => CareerLevel::Level2->value,
                'name' => 'Staff Accounting',
            ])
            ->assertRedirect();

        $cfoPos = JobPosition::where('name', 'Direktur Keuangan (CFO)')->firstOrFail();
        $mgrAccPos = JobPosition::where('name', 'Manajer Accounting')->firstOrFail();
        $staffAccPos = JobPosition::where('name', 'Staff Accounting')->firstOrFail();

        // Direksi CANNOT appoint another Direksi (only Owner can per PDF)
        $this->actingAs($direksi)
            ->post(route('admin.employees.store'), [
                'name' => 'Calon CFO',
                'username' => 'cfo_baru',
                'email' => 'cfo@example.com',
                'password' => 'secret123',
                'role' => UserRole::Director->value,
                'division_id' => $direksiDiv->id,
                'job_position_id' => $cfoPos->id,
            ])
            ->assertSessionHasErrors('role');

        // Owner CAN appoint Direksi (CFO)
        $this->actingAs($owner)
            ->post(route('admin.employees.store'), [
                'name' => 'CFO Perusahaan',
                'username' => 'cfo_resmi',
                'email' => 'cfo@example.com',
                'password' => 'secret123',
                'role' => UserRole::Director->value,
                'division_id' => $direksiDiv->id,
                'job_position_id' => $cfoPos->id,
            ])
            ->assertRedirect();

        // Direksi CAN create Accounting Staff account
        $avatar = UploadedFile::fake()->image('profil.jpg');
        $this->actingAs($direksi)
            ->post(route('admin.employees.store'), [
                'name' => 'Siti Aminah',
                'username' => 'siti',
                'email' => 'siti@example.com',
                'password' => 'secret123',
                'role' => UserRole::Employee->value,
                'division_id' => $accDiv->id,
                'job_position_id' => $staffAccPos->id,
                'avatar' => $avatar,
            ])
            ->assertRedirect();

        $siti = User::where('username', 'siti')->firstOrFail();
        $this->assertSame('Staff Accounting', $siti->job_title);
        Storage::disk('public')->assertExists($siti->avatar);

        // Update Siti to Manager Accounting without changing password
        $oldHash = $siti->password;
        $this->actingAs($direksi)
            ->put(route('admin.employees.update', $siti), [
                'name' => 'Siti Updated',
                'username' => 'siti',
                'email' => 'siti@example.com',
                'password' => '',
                'role' => UserRole::Manager->value,
                'division_id' => $accDiv->id,
                'job_position_id' => $mgrAccPos->id,
            ])
            ->assertRedirect();

        $this->assertSame($oldHash, $siti->fresh()->password);
        $this->assertSame('Manajer Accounting', $siti->fresh()->job_title);
    }

    public function test_division_isolation_and_seven_role_permissions(): void
    {
        $itDiv = Division::create(['name' => 'IT', 'slug' => 'it']);
        $accDiv = Division::create(['name' => 'Accounting', 'slug' => 'accounting']);

        $owner = User::factory()->owner()->create();
        $gm = User::factory()->generalManager()->create();
        $pm = User::factory()->manager()->inDivision($itDiv)->create();
        $spv = User::factory()->supervisor()->inDivision($itDiv)->create();
        $itEmp = User::factory()->inDivision($itDiv)->create(['name' => 'Budi IT']);
        $accEmp = User::factory()->inDivision($accDiv)->create(['name' => 'Siti Acc']);

        $attendance = Attendance::create([
            'user_id' => $itEmp->id,
            'work_date' => today(),
            'clock_in' => '08:00:00',
            'clock_in_status' => AttendanceStatus::Pending,
        ]);

        // Manager IT sees IT employee, never Accounting
        $this->actingAs($pm)
            ->get(route('admin.employees.index'))
            ->assertOk()
            ->assertSee('Budi IT')
            ->assertDontSee('Siti Acc');

        // GM oversees both divisions
        $this->actingAs($gm)
            ->get(route('admin.employees.index'))
            ->assertOk()
            ->assertSee('Budi IT')
            ->assertSee('Siti Acc');

        // Supervisor can assign tasks, CANNOT assign overtime or verify leaves
        $this->actingAs($spv)->get(route('admin.tasks.index'))->assertOk();
        $this->actingAs($spv)->get(route('admin.overtimes.index'))->assertForbidden();
        $this->actingAs($spv)->get(route('admin.leaves.index'))->assertForbidden();

        // Owner strictly oversees (cannot verify attendance or assign operational tasks)
        $this->actingAs($owner)->patch(route('admin.recaps.verify', $attendance), ['status' => 'Disetujui'])->assertForbidden();
        $this->actingAs($owner)->post(route('admin.tasks.store'), [])->assertForbidden();
    }

    public function test_excel_exports_work_across_hierarchy(): void
    {
        $itDiv = Division::create(['name' => 'IT', 'slug' => 'it']);
        $pm = User::factory()->manager()->inDivision($itDiv)->create();
        $employee = User::factory()->intern()->inDivision($itDiv)->create(['username' => 'andi']);
        $owner = User::factory()->owner()->create();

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

        $this->actingAs($pm)->get(route('exports.overtime', $employee))->assertOk();
        $this->actingAs($owner)->get(route('exports.activity', $employee))->assertOk();
    }
}
