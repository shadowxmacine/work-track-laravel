<?php

namespace Tests\Feature;

use App\Enums\ActivityStatus;
use App\Enums\TaskPriority;
use App\Models\Activity;
use App\Models\Division;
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

    public function test_manager_can_assign_overtime_only_to_same_division_employee(): void
    {
        $itDiv = Division::create(['name' => 'IT', 'slug' => 'it']);
        $accDiv = Division::create(['name' => 'Accounting', 'slug' => 'accounting']);

        $pm = User::factory()->manager()->inDivision($itDiv)->create();
        $itEmp = User::factory()->inDivision($itDiv)->create();
        $accEmp = User::factory()->inDivision($accDiv)->create();

        $this->actingAs($itEmp)->get('/lembur')->assertNotFound();

        $this->actingAs($pm)
            ->post(route('admin.overtimes.store'), [
                'user_id' => $accEmp->id,
                'overtime_date' => '2026-12-01',
                'started_at' => '08:00',
                'ended_at' => '19:30',
                'agenda' => 'Cross div',
                'official_note' => 'Nota',
            ])
            ->assertSessionHasErrors('user_id');

        $this->actingAs($pm)
            ->post(route('admin.overtimes.store'), [
                'user_id' => $itEmp->id,
                'overtime_date' => '2026-12-01',
                'started_at' => '08:00',
                'ended_at' => '19:30',
                'agenda' => 'Migrasi Server',
                'official_note' => 'Nota Dinas #10',
            ])
            ->assertRedirect();

        $overtime = Overtime::firstOrFail();
        $this->assertSame($pm->id, $overtime->assigned_by);
        $this->assertSame('8 jam + 3 jam 30 menit', $overtime->duration_breakdown);

        $this->actingAs($pm)
            ->delete(route('admin.overtimes.destroy', $overtime))
            ->assertRedirect();

        $this->assertDatabaseCount('overtimes', 0);
    }

    public function test_task_progress_daily_and_completion_rules(): void
    {
        Storage::fake('public');
        $itDiv = Division::create(['name' => 'IT', 'slug' => 'it']);
        $pm = User::factory()->manager()->inDivision($itDiv)->create();
        $dev = User::factory()->inDivision($itDiv)->create();

        $taskPhoto = UploadedFile::fake()->image('referensi.png');

        $this->actingAs($pm)
            ->post(route('admin.tasks.store'), [
                'user_id' => $dev->id,
                'title' => 'Integrasi Tailwind',
                'description' => 'Rapikan UI komponen',
                'priority' => TaskPriority::High->value,
                'start_date' => '2026-12-01',
                'due_date' => '2026-12-05',
                'attachment' => $taskPhoto,
            ])
            ->assertRedirect();

        $task = Task::firstOrFail();
        $this->assertNotNull($task->attachment);
        Storage::disk('public')->assertExists($task->attachment);

        $this->actingAs($dev)->get(route('tasks.index'))->assertOk()->assertSee('Integrasi Tailwind');

        // Store daily progress without start_date / end_date
        $this->actingAs($dev)
            ->post(route('activity.store'), [
                'task_id' => $task->id,
                'title' => 'Kerjakan card UI',
                'detail' => 'Membuat komponen card dan tombol.',
            ])
            ->assertRedirect();

        $activity = Activity::firstOrFail();
        $this->assertSame(ActivityStatus::Process, $activity->status);
        $this->assertSame(today()->toDateString(), $activity->logged_date->toDateString());

        // Edit requires edit_reason
        $this->actingAs($dev)
            ->patch(route('activity.update', $activity), [
                'title' => 'Kerjakan card & modal UI',
                'detail' => 'Revisi detail pekerjaan.',
                'edit_reason' => '',
            ])
            ->assertSessionHasErrors('edit_reason');

        $this->actingAs($dev)
            ->patch(route('activity.update', $activity), [
                'title' => 'Kerjakan card & modal UI',
                'detail' => 'Revisi detail pekerjaan.',
                'edit_reason' => 'Menambahkan cakupan modal pada komponen UI',
            ])
            ->assertRedirect();

        // Complete task on /tugas with proof
        $proofFile = UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf');
        $this->actingAs($dev)
            ->patch(route('tasks.complete', $task), [
                'completion_proof' => 'Sudah build Vite dan lolos uji semua halaman.',
                'proof_file' => $proofFile,
            ])
            ->assertRedirect(route('tasks.index'));

        $this->assertSame(ActivityStatus::Completed, $task->fresh()->status);
        $this->assertSame(ActivityStatus::Completed, $activity->fresh()->status);

        // Manager /admin/tugas without employee selected hides completed task from #tasks-table
        $this->actingAs($pm)
            ->get(route('admin.tasks.index'))
            ->assertOk()
            ->assertSee('Tidak ada tugas')
            ->assertDontSee('id="tasks-table"', false);

        // Manager /admin/tugas WITH employee selected shows completed task in table
        $withEmp = $this->actingAs($pm)
            ->get(route('admin.tasks.index', ['employee_id' => $dev->id]))
            ->assertOk()
            ->assertSee('id="tasks-table"', false)
            ->assertSee('Integrasi Tailwind');

        $this->assertStringContainsString('Integrasi Tailwind', $withEmp->getContent());

        // Completed task disappears from /tugas active list and shows locked in /aktivitas/rekap
        $this->actingAs($dev)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('Tidak ada tugas aktif')
            ->assertDontSee('my-task-drawer-'.$task->id, false);
        $this->actingAs($dev)->get(route('activity.index'))->assertOk()->assertSee('Integrasi Tailwind');

        $this->actingAs($dev)
            ->patch(route('activity.update', $activity), [
                'title' => 'Coba ubah lagi',
                'detail' => 'Seharusnya ditolak',
                'edit_reason' => 'Alasan edit setelah tuntas',
            ])
            ->assertForbidden();

        // Proof file & attachment routes serve inline files with proper authorization and in-page modal buttons
        $this->actingAs($dev)
            ->get(route('activity.index'))
            ->assertOk()
            ->assertSee('data-file-preview')
            ->assertSee(route('files.activity-proof', $activity->fresh()), false);

        $this->actingAs($dev)
            ->get(route('files.activity-proof', $activity->fresh()))
            ->assertOk()
            ->assertHeader('content-disposition', 'inline; filename="'.basename($activity->fresh()->proof_file).'"');

        $this->actingAs($pm)
            ->get(route('files.task-proof', $task->fresh()).'?download=1')
            ->assertOk();

        $otherMgr = User::factory()->manager()->create();
        $this->actingAs($otherMgr)
            ->get(route('files.activity-proof', $activity->fresh()))
            ->assertForbidden();
    }

    public function test_supervisor_and_manager_can_view_and_complete_tasks_assigned_by_superiors(): void
    {
        Storage::fake('public');
        $itDiv = Division::create(['name' => 'IT', 'slug' => 'it']);
        $gm = User::factory()->generalManager()->create();
        $pm = User::factory()->manager()->inDivision($itDiv)->create();

        $this->actingAs($gm)
            ->post(route('admin.tasks.store'), [
                'user_id' => $pm->id,
                'title' => 'Audit Infrastruktur Q4',
                'description' => 'Susun evaluasi kapasitas server.',
                'priority' => TaskPriority::High->value,
                'start_date' => '2026-12-01',
                'due_date' => '2026-12-10',
            ])
            ->assertRedirect();

        $task = Task::where('user_id', $pm->id)->firstOrFail();

        $this->actingAs($pm)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('Audit Infrastruktur Q4');

        $this->actingAs($pm)
            ->patch(route('tasks.complete', $task), [
                'completion_proof' => 'Dokumen audit telah difinalisasi.',
                'proof_file' => UploadedFile::fake()->image('audit.png'),
            ])
            ->assertRedirect(route('tasks.index'));

        $this->assertSame(ActivityStatus::Completed, $task->fresh()->status);
        $this->actingAs($pm)
            ->get(route('activity.index'))
            ->assertOk()
            ->assertSee('Audit Infrastruktur Q4');
    }
}
