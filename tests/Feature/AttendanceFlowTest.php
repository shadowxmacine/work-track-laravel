<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\PunctualityStatus;
use App\Enums\UserRole;
use App\Enums\WorkMode;
use App\Models\Attendance;
use App\Models\Division;
use App\Models\Leave;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_attendable_roles_clock_in_out_and_owner_has_no_attendance(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner)->get(route('attendance.index'))->assertForbidden();
        $this->actingAs($owner)->post(route('attendance.clock-in'))->assertForbidden();
        $this->actingAs($owner)->get(route('attendance.history'))->assertForbidden();

        $this->travelTo(now()->startOfDay()->setTime(8, 0, 0));

        $roles = collect(UserRole::cases())->reject(fn (UserRole $r) => $r === UserRole::Owner);

        foreach ($roles as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('attendance.index'))
                ->assertOk()
                ->assertSee('Absen Masuk');

            $this->actingAs($user)
                ->post(route('attendance.clock-in'), [
                    'work_mode' => 'WFH',
                    'location_label' => 'Rumah Kerja',
                ])
                ->assertRedirect(route('attendance.index'));

            $this->actingAs($user)
                ->post(route('attendance.clock-in'))
                ->assertSessionHasErrors('attendance');

            $this->actingAs($user)
                ->post(route('attendance.clock-out'), ['note' => 'Ringkasan '.$role->value])
                ->assertRedirect(route('attendance.history'));

            $attendance = Attendance::where('user_id', $user->id)->firstOrFail();
            $this->assertNotNull($attendance->clock_out);
            $this->assertSame(PunctualityStatus::OnTime, $attendance->punctuality_status);
            $this->assertSame(WorkMode::Wfh, $attendance->work_mode);
            $this->assertSame('Rumah Kerja', $attendance->location_label);

            $this->actingAs($user)
                ->patch(route('attendance.update-note', $attendance), ['note' => 'Revisi catatan'])
                ->assertRedirect();

            $this->assertSame('Revisi catatan', $attendance->fresh()->note);
        }
    }

    public function test_attendance_time_windows_alpha_notifications_and_manager_unlock(): void
    {
        $itDiv = Division::create(['name' => 'IT', 'slug' => 'it']);
        $accDiv = Division::create(['name' => 'Accounting', 'slug' => 'accounting']);

        $pm = User::factory()->manager()->inDivision($itDiv)->create();
        $hrd = User::factory()->hrd()->create();

        $earlyEmp = User::factory()->inDivision($itDiv)->create(['name' => 'Early Emp']);
        $onTimeEmp = User::factory()->inDivision($itDiv)->create(['name' => 'OnTime Emp']);
        $hadirEmp = User::factory()->inDivision($itDiv)->create(['name' => 'Hadir Emp']);
        $lateEmp = User::factory()->inDivision($itDiv)->create(['name' => 'Late Emp']);
        $alphaEmp = User::factory()->inDivision($itDiv)->create(['name' => 'Alpha Emp']);
        $onLeaveEmp = User::factory()->inDivision($itDiv)->create(['name' => 'OnLeave Emp']);
        $otherDivEmp = User::factory()->inDivision($accDiv)->create(['name' => 'Acc Emp']);
        $director = User::factory()->boss()->create();

        Leave::create([
            'user_id' => $onLeaveEmp->id,
            'leave_type' => LeaveType::Annual,
            'leave_detail' => 'Cuti Tahunan Reguler',
            'start_date' => today(),
            'end_date' => today()->addDay(),
            'days_count' => 2,
            'reason' => 'Sedang cuti resmi disetujui.',
            'status' => LeaveStatus::Approved,
        ]);

        // 06:45 - blocked before 07:00 for staff
        $this->travelTo(now()->startOfDay()->setTime(6, 45, 0));
        $this->actingAs($earlyEmp)
            ->post(route('attendance.clock-in'))
            ->assertSessionHasErrors('attendance');

        // 07:45 - Tepat Waktu (07:00 - 08:30)
        $this->travelTo(now()->startOfDay()->setTime(7, 45, 0));
        $this->actingAs($onTimeEmp)->post(route('attendance.clock-in'))->assertRedirect();
        $this->assertSame(
            PunctualityStatus::OnTime,
            Attendance::where('user_id', $onTimeEmp->id)->firstOrFail()->punctuality_status
        );

        // 08:45 - Hadir (08:30 - 09:00)
        $this->travelTo(now()->startOfDay()->setTime(8, 45, 0));
        $this->actingAs($hadirEmp)->post(route('attendance.clock-in'))->assertRedirect();
        $this->assertSame(
            PunctualityStatus::Present,
            Attendance::where('user_id', $hadirEmp->id)->firstOrFail()->punctuality_status
        );

        // 09:30 - Terlambat (09:00 - 10:00)
        $this->travelTo(now()->startOfDay()->setTime(9, 30, 0));
        $this->actingAs($lateEmp)->post(route('attendance.clock-in'))->assertRedirect();
        $this->assertSame(
            PunctualityStatus::Late,
            Attendance::where('user_id', $lateEmp->id)->firstOrFail()->punctuality_status
        );

        // Staff on approved leave cannot clock in during leave
        $this->actingAs($onLeaveEmp)
            ->post(route('attendance.clock-in'))
            ->assertSessionHasErrors('attendance');

        // 10:30 - Alpha & locked for L1-5, clock-out still works for those who clocked in, Direksi unrestricted
        $this->travelTo(now()->startOfDay()->setTime(10, 30, 0));
        $this->actingAs($alphaEmp)
            ->post(route('attendance.clock-in'))
            ->assertSessionHasErrors('attendance');

        $alphaRecord = Attendance::where('user_id', $alphaEmp->id)->whereDate('work_date', today())->firstOrFail();
        $this->assertNull($alphaRecord->clock_in);
        $this->assertSame(PunctualityStatus::Alpha, $alphaRecord->punctuality_status);

        // Already clocked in staff CAN clock out past 10:00
        $this->actingAs($onTimeEmp)
            ->post(route('attendance.clock-out'), ['note' => 'Pulang setelah shift'])
            ->assertRedirect(route('attendance.history'));

        // Director is NOT blocked past 10:00
        $this->actingAs($director)->post(route('attendance.clock-in'))->assertRedirect();

        // Manager IT receives Alpha notification for IT missing staff (alphaEmp, earlyEmp), NOT approved-leave or Accounting staff
        $pmDashboard = $this->actingAs($pm)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('OnLeave Emp') // Appears in Who's Out Today widget
            ->assertDontSee('Acc Emp');

        preg_match('/<div id="alpha-alerts">.*?<\/div>\s*(?=<div id="locked-staff">|<section [^>]*class="card")/s', $pmDashboard->getContent(), $alphaSection);
        $alphaHtml = $alphaSection[0] ?? '';
        $this->assertNotEmpty($alphaHtml);
        $this->assertStringContainsString('Alpha Emp', $alphaHtml);
        $this->assertStringNotContainsString('OnLeave Emp', $alphaHtml);
        $this->assertStringNotContainsString('Acc Emp', $alphaHtml);

        // HRD sees cross-division Alpha alerts including Acc Emp
        $this->actingAs($hrd)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Alpha Emp')
            ->assertSee('Acc Emp');

        // Manager unlocks Alpha Emp so they can clock in today
        $this->actingAs($pm)
            ->post(route('admin.recaps.unlock', $alphaEmp))
            ->assertRedirect();

        $this->actingAs($alphaEmp->fresh())
            ->post(route('attendance.clock-in'))
            ->assertRedirect(route('attendance.index'))
            ->assertSessionHasNoErrors();

        $this->assertNotNull($alphaRecord->fresh()->clock_in);
        $this->assertSame(PunctualityStatus::Late, $alphaRecord->fresh()->punctuality_status);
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
            'punctuality_status' => PunctualityStatus::OnTime,
            'clock_in_status' => AttendanceStatus::Pending,
            'clock_out' => '17:00:00',
            'clock_out_status' => AttendanceStatus::Pending,
        ]);

        $accAttendance = Attendance::create([
            'user_id' => $accEmp->id,
            'work_date' => today(),
            'clock_in' => '08:00:00',
            'punctuality_status' => PunctualityStatus::OnTime,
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
