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

        // 4. Supervisor -> Karyawan (creates executable Task)
        $this->actingAs($supervisor)
            ->patch(route('briefs.assign-staff', $brief), [
                'user_id' => $employee->id,
                'supervisor_note' => 'Fokuskan pada endpoint armada dulu.',
                'due_date' => '2026-12-14',
            ])
            ->assertRedirect();

        $brief->refresh();
        $this->assertSame(ClientBriefStatus::AssignedToStaff, $brief->status);
        $task = Task::where('client_brief_id', $brief->id)->firstOrFail();
        $this->assertSame($employee->id, $task->user_id);
        $this->assertStringContainsString('PT Nusantara Logistik', $task->title);

        // 5. Karyawan sees & completes task -> brief updates to Completed
        $this->actingAs($employee)
            ->patch(route('tasks.complete', $task), [
                'completion_proof' => 'Portal armada selesai dan siap UAT klien.',
                'proof_file' => UploadedFile::fake()->image('uat.png'),
            ])
            ->assertRedirect(route('tasks.index'));

        $this->assertSame(ActivityStatus::Completed, $task->fresh()->status);
        $this->assertSame(ClientBriefStatus::Completed, $brief->fresh()->status);
    }
}
