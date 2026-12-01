<?php

namespace Tests\Feature;

use App\Enums\ActivityStatus;
use App\Enums\TaskPriority;
use App\Models\Activity;
use App\Models\Overtime;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OvertimeAndActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_assign_and_delete_overtime_for_employee(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();

        $this->actingAs($employee)
            ->get('/lembur')
            ->assertNotFound();

        $this->actingAs($admin)
            ->post(route('admin.overtimes.store'), [
                'user_id' => $employee->id,
                'overtime_date' => '2026-12-01',
                'started_at' => '08:00',
                'ended_at' => '19:30',
                'agenda' => 'Migrasi Server',
                'official_note' => 'Nota Dinas #10',
            ])
            ->assertRedirect();

        $overtime = Overtime::firstOrFail();
        $this->assertSame($admin->id, $overtime->assigned_by);
        $this->assertSame('8 jam + 3 jam 30 menit', $overtime->duration_breakdown);

        $this->actingAs($admin)
            ->delete(route('admin.overtimes.destroy', $overtime))
            ->assertRedirect();

        $this->assertDatabaseCount('overtimes', 0);
    }

    public function test_employee_activity_connects_to_task_requires_edit_reason_and_completion_proof(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.tasks.store'), [
                'user_id' => $employee->id,
                'title' => 'Integrasi Tailwind',
                'description' => 'Rapikan UI komponen',
                'priority' => TaskPriority::High->value,
                'start_date' => '2026-12-01',
                'due_date' => '2026-12-05',
            ])
            ->assertRedirect();

        $task = Task::firstOrFail();

        // Store activity without status input -> defaults to Proses
        $this->actingAs($employee)
            ->post(route('activity.store'), [
                'task_id' => $task->id,
                'title' => 'Kerjakan card UI',
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-02',
                'detail' => 'Membuat komponen card dan tombol.',
            ])
            ->assertRedirect(route('activity.index'));

        $activity = Activity::firstOrFail();
        $this->assertSame(ActivityStatus::Process, $activity->status);
        $this->assertSame($task->id, $activity->task_id);

        // Edit without edit_reason fails validation
        $this->actingAs($employee)
            ->patch(route('activity.update', $activity), [
                'title' => 'Kerjakan card & modal UI',
                'detail' => 'Revisi detail pekerjaan.',
                'edit_reason' => '',
            ])
            ->assertSessionHasErrors('edit_reason');

        // Edit with clear edit_reason succeeds
        $this->actingAs($employee)
            ->patch(route('activity.update', $activity), [
                'title' => 'Kerjakan card & modal UI',
                'detail' => 'Revisi detail pekerjaan.',
                'edit_reason' => 'Menambahkan cakupan modal pada komponen UI',
            ])
            ->assertRedirect();

        $this->assertSame('Menambahkan cakupan modal pada komponen UI', $activity->fresh()->edit_reason);

        // Complete without proof fails validation
        $this->actingAs($employee)
            ->patch(route('activity.complete', $activity), [
                'completion_proof' => '',
            ])
            ->assertSessionHasErrors('completion_proof');

        // Complete with proof + file completes activity & linked task
        $file = UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf');
        $this->actingAs($employee)
            ->patch(route('activity.complete', $activity), [
                'completion_proof' => 'Sudah build Vite dan lolos uji semua halaman.',
                'proof_file' => $file,
                'complete_task' => 1,
            ])
            ->assertRedirect();

        $activity->refresh();
        $this->assertSame(ActivityStatus::Completed, $activity->status);
        $this->assertNotNull($activity->proof_file);
        Storage::disk('public')->assertExists($activity->proof_file);
        $this->assertSame(ActivityStatus::Completed, $task->fresh()->status);
    }
}
