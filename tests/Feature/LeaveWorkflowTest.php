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
            'leave_type' => LeaveType::Urgent,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-10',
            'days_count' => 1,
            'reason' => 'Izin mendadak',
            'status' => LeaveStatus::PendingAdmin,
        ]);

        $this->actingAs($pm)
            ->patch(route('admin.leaves.verify', $leave), [
                'decision' => 'reject',
                'note' => 'Bentrok dengan deadline rilis klien.',
            ])
            ->assertRedirect();

        $this->assertSame(LeaveStatus::RejectedAdmin, $leave->fresh()->status);
    }
}
