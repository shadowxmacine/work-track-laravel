<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_clock_in_clock_out_and_update_note(): void
    {
        $employee = User::factory()->create(['role' => UserRole::Employee]);

        $this->actingAs($employee)
            ->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('Absen Masuk');

        $this->actingAs($employee)
            ->post(route('attendance.clock-in'))
            ->assertRedirect(route('attendance.index'));

        $this->assertDatabaseHas('attendances', [
            'user_id' => $employee->id,
            'clock_in_status' => AttendanceStatus::Pending->value,
        ]);

        // Duplicate clock-in same day is rejected
        $this->actingAs($employee)
            ->post(route('attendance.clock-in'))
            ->assertSessionHasErrors('attendance');

        $this->actingAs($employee)
            ->post(route('attendance.clock-out'), ['note' => 'Menyelesaikan modul login'])
            ->assertRedirect(route('attendance.history'));

        $attendance = Attendance::firstOrFail();
        $this->assertNotNull($attendance->clock_out);
        $this->assertSame('Menyelesaikan modul login', $attendance->note);

        $this->actingAs($employee)
            ->patch(route('attendance.update-note', $attendance), ['note' => 'Revisi progres harian'])
            ->assertRedirect();

        $this->assertSame('Revisi progres harian', $attendance->fresh()->note);
    }

    public function test_admin_can_verify_employee_attendance(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $employee->id,
            'work_date' => today(),
            'clock_in' => '08:00:00',
            'clock_in_status' => AttendanceStatus::Pending,
            'clock_out' => '17:00:00',
            'clock_out_status' => AttendanceStatus::Pending,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.recaps.verify', $attendance), ['status' => AttendanceStatus::Approved->value])
            ->assertRedirect();

        $fresh = $attendance->fresh();
        $this->assertSame(AttendanceStatus::Approved, $fresh->clock_in_status);
        $this->assertSame(AttendanceStatus::Approved, $fresh->clock_out_status);
    }
}
