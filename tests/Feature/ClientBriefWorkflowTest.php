<?php

namespace Tests\Feature;

use App\Enums\ActivityStatus;
use App\Enums\ClientBriefStatus;
use App\Enums\TaskPriority;
use App\Models\ClientBrief;
use App\Models\Division;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientBriefWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_brief_chain_from_marketing_to_gm_manager_supervisor_to_employee(): void
    {
        Storage::fake('public');

        $mktDiv = Division::create(['name' => 'Pemasaran & Klien', 'slug' => 'pemasaran-klien', 'scope' => 'operational']);
        $itDiv = Division::create(['name' => 'Engineering & Dev', 'slug' => 'engineering-dev', 'scope' => 'operational']);
        $hrDiv = Division::create(['name' => 'HR & Ops', 'slug' => 'hr-ops', 'scope' => 'management_hr']);

        $marketing = User::factory()->female()->inDivision($mktDiv)->create(['name' => 'Rina Marketing']);
        $gm = User::factory()->generalManager($hrDiv)->create(['name' => 'Dimas GM']);
        $manager = User::factory()->manager()->inDivision($itDiv)->create(['name' => 'Andi Manajer IT']);
        $supervisor = User::factory()->supervisor()->inDivision($itDiv)->create(['name' => 'Fajar SPV IT']);
        $employee = User::factory()->inDivision($itDiv)->create(['name' => 'Budi Developer']);

        // Non-marketing staff CANNOT originate client brief
        $this->actingAs($employee)
            ->post(route('briefs.store'), [
                'client_name' => 'PT Uji',
                'title' => 'Tidak Valid',
                'description' => 'Harusnya ditolak',
                'priority' => TaskPriority::Medium->value,
                'start_date' => '2026-12-01',
                'due_date' => '2026-12-10',
            ])
            ->assertForbidden();

        // 1. Client -> Pemasaran: Marketing creates brief after agreement
        $doc = UploadedFile::fake()->create('kesepakatan.pdf', 120, 'application/pdf');
        $this->actingAs($marketing)
            ->post(route('briefs.store'), [
                'client_name' => 'PT Nusantara Logistik',
                'client_contact' => 'Pak Gunawan',
                'title' => 'Sistem Monitoring Armada',
                'description' => 'Kesepakatan klien untuk portal monitoring armada real-time.',
                'priority' => TaskPriority::High->value,
                'start_date' => '2026-12-01',
                'due_date' => '2026-12-15',
                'attachment' => $doc,
            ])
            ->assertRedirect();

        $brief = ClientBrief::firstOrFail();
        $this->assertSame(ClientBriefStatus::PendingGm, $brief->status);
        Storage::disk('public')->assertExists($brief->attachment);

        // 2. Pemasaran -> General Manager: GM routes to IT Manager
        $this->actingAs($manager)
            ->patch(route('briefs.forward-manager', $brief), ['manager_id' => $manager->id])
            ->assertForbidden();

        $this->actingAs($gm)
            ->patch(route('briefs.forward-manager', $brief), [
                'manager_id' => $manager->id,
                'gm_note' => 'Tolong prioritaskan modul tracking ini.',
            ])
            ->assertRedirect();

        $brief->refresh();
        $this->assertSame(ClientBriefStatus::PendingManager, $brief->status);
        $this->assertSame($itDiv->id, $brief->division_id);
        $this->assertSame($manager->id, $brief->manager_id);

        // 3. General Manager -> Manager -> Supervisor
        $this->actingAs($manager)
            ->patch(route('briefs.forward-supervisor', $brief), [
                'supervisor_id' => $supervisor->id,
                'manager_note' => 'Pecah menjadi sprint backend dan frontend.',
            ])
            ->assertRedirect();

        $this->assertSame(ClientBriefStatus::PendingSupervisor, $brief->fresh()->status);

        // 4. Supervisor splits Brief across 2 Staff executors (multi-task split)
        $qaStaff = User::factory()->inDivision($itDiv)->create(['name' => 'Rani QA']);

        $this->actingAs($supervisor)
            ->patch(route('briefs.assign-staff', $brief), [
                'user_id' => $employee->id,
                'task_title' => 'Backend Endpoint Armada',
                'supervisor_note' => 'Fokuskan pada endpoint armada dulu.',
                'due_date' => '2026-12-14',
            ])
            ->assertRedirect();

        $this->actingAs($supervisor)
            ->patch(route('briefs.assign-staff', $brief), [
                'user_id' => $qaStaff->id,
                'task_title' => 'Pengujian QA Armada',
                'due_date' => '2026-12-15',
            ])
            ->assertRedirect();

        $brief->refresh();
        $this->assertSame(ClientBriefStatus::AssignedToStaff, $brief->status);
        $this->assertSame(2, $brief->tasks()->count());

        $devTask = Task::where('client_brief_id', $brief->id)->where('user_id', $employee->id)->firstOrFail();
        $qaTask = Task::where('client_brief_id', $brief->id)->where('user_id', $qaStaff->id)->firstOrFail();

        // Discussion comment on brief
        $this->actingAs($employee)
            ->post(route('briefs.comment', $brief), [
                'body' => 'Endpoint sudah ready di staging untuk mulai QA.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('brief_comments', [
            'client_brief_id' => $brief->id,
            'user_id' => $employee->id,
        ]);

        // Kanban view renders cleanly
        $this->actingAs($gm)
            ->get(route('briefs.index', ['view' => 'kanban']))
            ->assertOk()
            ->assertSee('PT Nusantara Logistik');

        // 5. Dev completes first task -> brief stays AssignedToStaff until QA finishes
        $this->actingAs($employee)
            ->patch(route('tasks.complete', $devTask), [
                'completion_proof' => 'API armada selesai.',
                'proof_file' => UploadedFile::fake()->image('api.png'),
            ])
            ->assertRedirect(route('tasks.index'));

        $this->assertSame(ActivityStatus::Completed, $devTask->fresh()->status);
        $this->assertSame(ClientBriefStatus::AssignedToStaff, $brief->fresh()->status);

        // QA completes second task -> brief automatically transitions to Completed
        $this->actingAs($qaStaff)
            ->patch(route('tasks.complete', $qaTask), [
                'completion_proof' => 'UAT selesai dan lolos semua kasus.',
                'proof_file' => UploadedFile::fake()->image('uat.png'),
            ])
            ->assertRedirect(route('tasks.index'));

        $this->assertSame(ClientBriefStatus::Completed, $brief->fresh()->status);
    }
}
