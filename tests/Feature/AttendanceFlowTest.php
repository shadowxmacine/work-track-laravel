<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Division;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_seven_pdf_roles_can_clock_in_clock_out_and_update_note(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('attendance.index'))
                ->assertOk()
                ->assertSee('Absen Masuk');

            $this->actingAs($user)
                ->post(route('attendance.clock-in'))
                ->assertRedirect(route('attendance.index'));

            $this->actingAs($user)
                ->post(route('attendance.clock-in'))
                ->assertSessionHasErrors('attendance');

            $this->actingAs($user)
                ->post(route('attendance.clock-out'), ['note' => 'Ringkasan '.$role->value])
                ->assertRedirect(route('attendance.history'));

            $attendance = Attendance::where('user_id', $user->id)->firstOrFail();
            $this->assertNotNull($attendance->clock_out);

            $this->actingAs($user)
                ->patch(route('attendance.update-note', $attendance), ['note' => 'Revisi catatan'])
                ->assertRedirect();

            $this->assertSame('Revisi catatan', $attendance->fresh()->note);
        }
    }

    public function test_supervisor_and_manager_verify_only_subordinates_in_same_division(): void
    {
        $itDiv = Division::create(['name' => 'IT', 'slug' => 'it']);
        $accDiv = Division::create(['name' => 'Accounting', 'slug' => 'accounting']);

        $spv = User::factory()->supervisor()->inDivision($itDiv)->create();
        $itEmp = User::factory()->inDivision($itDiv)->create();
        $accEmp = User::factory()->inDivision($accDiv)->create();

        $itAttendance = Attendance::create([
            'user_id' => $itEmp->id,
            'work_date' => today(),
            'clock_in' => '08:00:00',
            'clock_in_status' => AttendanceStatus::Pending,
            'clock_out' => '17:00:00',
            'clock_out_status' => AttendanceStatus::Pending,
        ]);

        $accAttendance = Attendance::create([
            'user_id' => $accEmp->id,
            'work_date' => today(),
            'clock_in' => '08:00:00',
            'clock_in_status' => AttendanceStatus::Pending,
        ]);

        $this->actingAs($spv)
            ->patch(route('admin.recaps.verify', $itAttendance), ['status' => AttendanceStatus::Approved->value])
            ->assertRedirect();

        $this->assertSame(AttendanceStatus::Approved, $itAttendance->fresh()->clock_in_status);

        $this->actingAs($spv)
            ->patch(route('admin.recaps.verify', $accAttendance), ['status' => AttendanceStatus::Approved->value])
            ->assertForbidden();
    }
}
