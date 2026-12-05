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

    public function test_owner_direksi_and_hrd_hierarchy_and_division_role_rules(): void
    {
        Storage::fake('public');
        $ownerDiv = Division::create(['name' => 'Komisaris', 'slug' => 'komisaris', 'scope' => 'owner']);
        $direksiDiv = Division::create(['name' => 'Direksi', 'slug' => 'direksi', 'scope' => 'direksi']);
        $hrDiv = Division::create(['name' => 'HR & Operasional', 'slug' => 'hr-operasional', 'scope' => 'management_hr']);
        $accDiv = Division::create(['name' => 'Accounting & Keuangan', 'slug' => 'accounting-keuangan', 'scope' => 'operational']);

        $owner = User::factory()->owner($ownerDiv)->create();
        $direksi = User::factory()->boss($direksiDiv)->create();
        $hrd = User::factory()->hrd($hrDiv)->create();

        // Owner creates Director, HRD, Manager & Employee positions with matching scopes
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
                'division_id' => $hrDiv->id,
                'role' => UserRole::Hrd->value,
                'career_level' => CareerLevel::Level5->value,
                'name' => 'HRD People Operations',
            ])
            ->assertRedirect();

        // Owner CANNOT assign Director/Owner position into Accounting operational division
        $this->actingAs($owner)
            ->post(route('boss.positions.store'), [
                'division_id' => $accDiv->id,
                'role' => UserRole::Director->value,
                'career_level' => CareerLevel::Level6->value,
                'name' => 'Direktur Nyasar',
            ])
            ->assertSessionHasErrors('role');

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

        // Card-based Boss positions page renders cards per division & role
        $this->actingAs($owner)
            ->get(route('boss.positions.index'))
            ->assertOk()
            ->assertSee('division-card')
            ->assertSee('role-subcard')
            ->assertSee('Manajer Accounting');

        $cfoPos = JobPosition::where('name', 'Direktur Keuangan (CFO)')->firstOrFail();
        $mgrAccPos = JobPosition::where('name', 'Manajer Accounting')->firstOrFail();
        $staffAccPos = JobPosition::where('name', 'Staff Accounting')->firstOrFail();
        $hrdPos = JobPosition::where('name', 'HRD People Operations')->firstOrFail();

        // Direksi CANNOT appoint another Direksi (only Owner can)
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

        // HRD CAN hire L1-4 Staff with gender & profile, edit, and fire staff; CANNOT hire L5 HRD/GM or L6 Direksi
        $this->actingAs($hrd)
            ->post(route('admin.employees.store'), [
                'name' => 'Calon HRD Lain',
                'username' => 'hrd_lain',
                'email' => 'hrd2@example.com',
                'password' => 'secret123',
                'role' => UserRole::Hrd->value,
                'division_id' => $hrDiv->id,
                'job_position_id' => $hrdPos->id,
            ])
            ->assertSessionHasErrors('role');

        $avatar = UploadedFile::fake()->image('profil.jpg');
        $this->actingAs($hrd)
            ->post(route('admin.employees.store'), [
                'name' => 'Siti Aminah',
                'username' => 'siti',
                'email' => 'siti@example.com',
                'gender' => 'P',
                'password' => 'secret123',
                'role' => UserRole::Employee->value,
                'division_id' => $accDiv->id,
                'job_position_id' => $staffAccPos->id,
                'avatar' => $avatar,
            ])
            ->assertRedirect();

        $siti = User::where('username', 'siti')->firstOrFail();
        $this->assertSame('P', $siti->gender);
        $this->assertSame('Staff Accounting', $siti->job_title);
        Storage::disk('public')->assertExists($siti->avatar);

        // HRD updates Siti's profile to Manager Accounting without changing password
        $oldHash = $siti->password;
        $this->actingAs($hrd)
            ->put(route('admin.employees.update', $siti), [
                'name' => 'Siti Updated',
                'username' => 'siti',
                'email' => 'siti@example.com',
                'gender' => 'P',
                'password' => '',
                'role' => UserRole::Manager->value,
                'division_id' => $accDiv->id,
                'job_position_id' => $mgrAccPos->id,
            ])
            ->assertRedirect();

        $this->assertSame($oldHash, $siti->fresh()->password);
        $this->assertSame('Manajer Accounting', $siti->fresh()->job_title);

        // HRD cannot delete Direksi, but CAN fire/delete L4 Siti
        $this->actingAs($hrd)->delete(route('admin.employees.destroy', $direksi))->assertForbidden();
        $this->actingAs($hrd)->delete(route('admin.employees.destroy', $siti))->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $siti->id]);
    }

    public function test_division_isolation_and_role_permissions(): void
    {
        $itDiv = Division::create(['name' => 'IT', 'slug' => 'it']);
        $accDiv = Division::create(['name' => 'Accounting', 'slug' => 'accounting']);

        $owner = User::factory()->owner()->create();
        $gm = User::factory()->generalManager()->create();
        $hrd = User::factory()->hrd()->create();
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

        // GM & HRD oversee both divisions
        foreach ([$gm, $hrd] as $l5) {
            $this->actingAs($l5)
                ->get(route('admin.employees.index'))
                ->assertOk()
                ->assertSee('Budi IT')
                ->assertSee('Siti Acc');
        }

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
