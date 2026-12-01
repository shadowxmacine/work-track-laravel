<?php

namespace Tests\Feature;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Models\Leave;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_leave_flows_from_employee_to_admin_verification_then_boss_approval(): void
    {
        $boss = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();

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

        // Boss cannot decide before Admin validates
        $this->actingAs($boss)
            ->patch(route('boss.leaves.decide', $leave), [
                'decision' => 'approve',
                'note' => 'OK',
            ])
            ->assertSessionHasErrors('leave');

        // Admin validates and forwards to Boss
        $this->actingAs($admin)
            ->patch(route('admin.leaves.verify', $leave), [
                'decision' => 'approve',
                'note' => 'Jadwal tim aman, valid diteruskan ke Boss.',
            ])
            ->assertRedirect();

        $this->assertSame(LeaveStatus::PendingBoss, $leave->fresh()->status);

        // Boss approves leave
        $this->actingAs($boss)
            ->patch(route('boss.leaves.decide', $leave), [
                'decision' => 'approve',
                'note' => 'Disetujui, selamat berlibur.',
            ])
            ->assertRedirect();

        $this->assertSame(LeaveStatus::Approved, $leave->fresh()->status);
    }

    public function test_admin_can_reject_invalid_leave_request(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();

        $leave = Leave::create([
            'user_id' => $employee->id,
            'leave_type' => LeaveType::Urgent,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-10',
            'days_count' => 1,
            'reason' => 'Izin mendadak',
            'status' => LeaveStatus::PendingAdmin,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.leaves.verify', $leave), [
                'decision' => 'reject',
                'note' => 'Bentrok dengan deadline rilis klien.',
            ])
            ->assertRedirect();

        $this->assertSame(LeaveStatus::RejectedAdmin, $leave->fresh()->status);
    }
}
