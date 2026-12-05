<?php

namespace Tests\Feature;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Models\Division;
use App\Models\Leave;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_leave_flows_from_employee_to_same_division_manager_then_boss_approval(): void
    {
        $itDiv = Division::create(['name' => 'IT', 'slug' => 'it']);
        $accDiv = Division::create(['name' => 'Accounting', 'slug' => 'accounting']);

        $boss = User::factory()->boss()->create();
        $pm = User::factory()->manager()->inDivision($itDiv)->create();
        $accMgr = User::factory()->manager()->inDivision($accDiv)->create();
        $employee = User::factory()->inDivision($itDiv)->create();

        $this->actingAs($employee)
            ->post(route('leaves.store'), [
                'leave_type' => LeaveType::Annual->value,
                'leave_detail' => 'Cuti Tahunan Reguler',
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-12',
                'reason' => 'Acara keluarga di Bandung.',
            ])
            ->assertRedirect(route('leaves.index'));

        $leave = Leave::firstOrFail();
        $this->assertSame(3, $leave->days_count);
        $this->assertSame(LeaveStatus::PendingAdmin, $leave->status);

        $this->actingAs($accMgr)
            ->patch(route('admin.leaves.verify', $leave), [
                'decision' => 'approve',
                'note' => 'Lintas divisi',
            ])
            ->assertForbidden();

        $this->actingAs($boss)
            ->patch(route('boss.leaves.decide', $leave), [
                'decision' => 'approve',
                'note' => 'OK',
            ])
            ->assertSessionHasErrors('leave');

        $this->actingAs($pm)
            ->patch(route('admin.leaves.verify', $leave), [
                'decision' => 'approve',
                'note' => 'Jadwal tim aman, valid diteruskan ke Bos.',
            ])
            ->assertRedirect();

        $this->assertSame(LeaveStatus::PendingBoss, $leave->fresh()->status);

        $this->actingAs($boss)
            ->patch(route('boss.leaves.decide', $leave), [
                'decision' => 'approve',
                'note' => 'Disetujui, selamat berlibur.',
            ])
            ->assertRedirect();

        $this->assertSame(LeaveStatus::Approved, $leave->fresh()->status);
    }

    public function test_manager_can_reject_invalid_leave_request(): void
    {
        $itDiv = Division::create(['name' => 'IT', 'slug' => 'it']);
        $pm = User::factory()->manager()->inDivision($itDiv)->create();
        $employee = User::factory()->inDivision($itDiv)->create();

        $leave = Leave::create([
            'user_id' => $employee->id,
            'leave_type' => LeaveType::Sick,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-10',
            'days_count' => 1,
            'reason' => 'Izin sakit demam.',
            'status' => LeaveStatus::PendingAdmin,
        ]);

        $this->actingAs($pm)
            ->patch(route('admin.leaves.verify', $leave), [
                'decision' => 'reject',
                'note' => 'Surat keterangan belum dilampirkan.',
            ])
            ->assertRedirect();

        $this->assertSame(LeaveStatus::RejectedAdmin, $leave->fresh()->status);
    }

    public function test_level_5_gm_and_hrd_leaves_skip_admin_and_go_to_boss_approval(): void
    {
        $gm = User::factory()->generalManager()->create();
        $hrd = User::factory()->hrd()->create();
        $direksi = User::factory()->boss()->create();

        foreach ([$gm, $hrd] as $leader) {
            $this->actingAs($leader)
                ->post(route('leaves.store'), [
                    'leave_type' => LeaveType::Annual->value,
                    'leave_detail' => 'Cuti Tahunan Reguler',
                    'start_date' => '2026-12-15',
                    'end_date' => '2026-12-16',
                    'reason' => 'Keperluan keluarga di luar kota.',
                ])
                ->assertRedirect(route('leaves.index'));

            $leave = Leave::where('user_id', $leader->id)->firstOrFail();
            $this->assertSame(LeaveStatus::PendingBoss, $leave->status);
        }

        $this->actingAs($direksi)
            ->get(route('boss.leaves.index'))
            ->assertOk()
            ->assertSee('Langsung ke Direksi / Owner (Level 5)');
    }

    public function test_leave_rules_maternity_sick_holiday_overrun_lock_director_notice_and_owner_exclusion(): void
    {
        $this->travelTo(now()->startOfDay()->setTime(8, 0, 0));

        $itDiv = Division::create(['name' => 'IT', 'slug' => 'it']);
        $pm = User::factory()->manager()->inDivision($itDiv)->create();
        $owner = User::factory()->owner()->create();
        $director = User::factory()->boss()->create();
        $maleEmp = User::factory()->inDivision($itDiv)->create(['gender' => 'L']);
        $femaleEmp = User::factory()->female()->inDivision($itDiv)->create();

        // Owner does NOT submit leaves
        $this->actingAs($owner)->get(route('leaves.index'))->assertForbidden();
        $this->actingAs($owner)->post(route('leaves.store'), [])->assertForbidden();

        // Male CANNOT apply for Cuti Melahirkan
        $this->actingAs($maleEmp)
            ->post(route('leaves.store'), [
                'leave_type' => LeaveType::Special->value,
                'leave_detail' => 'Melahirkan',
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-15',
                'reason' => 'Coba melahirkan untuk laki-laki',
            ])
            ->assertSessionHasErrors('leave_detail');

        // Female CAN apply for Cuti Melahirkan (~90 days)
        $this->actingAs($femaleEmp)
            ->post(route('leaves.store'), [
                'leave_type' => LeaveType::Special->value,
                'leave_detail' => 'Melahirkan',
                'start_date' => '2026-12-10',
                'end_date' => '2027-03-09',
                'reason' => 'Persiapan persalinan dan pemulihan.',
            ])
            ->assertRedirect(route('leaves.index'));

        $this->assertSame(90, Leave::where('user_id', $femaleEmp->id)->firstOrFail()->days_count);

        // Cuti Khusus Other requires special_note
        $this->actingAs($maleEmp)
            ->post(route('leaves.store'), [
                'leave_type' => LeaveType::Special->value,
                'leave_detail' => 'Other',
                'special_note' => '',
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-11',
                'reason' => 'Keperluan keluarga mendadak',
            ])
            ->assertSessionHasErrors('special_note');

        // Hari Raya > 7 days succeeds & locks Level 1-5 employee attendance until Manager unlocks
        $this->actingAs($maleEmp)
            ->post(route('leaves.store'), [
                'leave_type' => LeaveType::Annual->value,
                'leave_detail' => 'Cuti Hari Raya Lebaran',
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-19',
                'reason' => 'Mudik lebaran keluar pulau lebih dari 7 hari.',
            ])
            ->assertRedirect(route('leaves.index'));

        $overrunLeave = Leave::where('user_id', $maleEmp->id)->firstOrFail();
        $this->assertTrue($overrunLeave->exceeds_limit);
        $this->assertNotNull($maleEmp->fresh()->attendance_locked_reason);

        // Attendance clock-in blocked because of leave overrun lock
        $this->actingAs($maleEmp)
            ->post(route('attendance.clock-in'))
            ->assertSessionHasErrors('attendance');

        // Manager unlocks employee attendance
        $this->actingAs($pm)
            ->post(route('admin.recaps.unlock', $maleEmp))
            ->assertRedirect();

        $this->actingAs($maleEmp->fresh())
            ->post(route('attendance.clock-in'))
            ->assertRedirect(route('attendance.index'))
            ->assertSessionHasNoErrors();

        // Director > 7 days Hari Raya does NOT lock Director attendance & goes to Owner as notice
        $this->actingAs($director)
            ->post(route('leaves.store'), [
                'leave_type' => LeaveType::Annual->value,
                'leave_detail' => 'Hari Raya Natal',
                'start_date' => '2026-12-20',
                'end_date' => '2026-12-30',
                'reason' => 'Pemberitahuan libur Natal Direksi ke Owner.',
            ])
            ->assertRedirect(route('leaves.index'));

        $dirLeave = Leave::where('user_id', $director->id)->firstOrFail();
        $this->assertTrue($dirLeave->is_director_notice);
        $this->assertFalse($dirLeave->exceeds_limit);
        $this->assertNull($director->fresh()->attendance_locked_reason);

        $this->actingAs($director)->post(route('attendance.clock-in'))->assertRedirect();

        // Owner acknowledges Director notice; Director cannot decide own notice
        $this->actingAs($director)
            ->patch(route('boss.leaves.decide', $dirLeave), ['decision' => 'approve'])
            ->assertForbidden();

        $this->actingAs($owner)
            ->patch(route('boss.leaves.decide', $dirLeave), ['decision' => 'approve', 'note' => 'Dicatat Owner'])
            ->assertRedirect();

        $this->assertSame(LeaveStatus::Approved, $dirLeave->fresh()->status);
    }
}
