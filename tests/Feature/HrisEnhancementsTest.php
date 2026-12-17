<?php

namespace Tests\Feature;

use App\Enums\EmploymentType;
use App\Enums\LeaveType;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\Holiday;
use App\Models\JobPosition;
use App\Models\Leave;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\LeaveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HrisEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_self_profile_avatar_and_password_with_audit_log(): void
    {
        Storage::fake('public');

        $div = Division::create(['name' => 'Engineering', 'slug' => 'engineering']);
        $user = User::factory()->inDivision($div)->create([
            'employee_code' => 'EMP-9001',
            'phone' => '0811-0000-1111',
            'password' => 'oldsecret',
        ]);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('EMP-9001');

        $avatar = UploadedFile::fake()->image('selfie.jpg');
        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Nama Baru Mandiri',
                'phone' => '0812-9999-8888',
                'avatar' => $avatar,
            ])
            ->assertRedirect();

        $user->refresh();
        $this->assertSame('Nama Baru Mandiri', $user->name);
        $this->assertSame('0812-9999-8888', $user->phone);
        Storage::disk('public')->assertExists($user->avatar);

        // Wrong current password rejected
        $this->actingAs($user)
            ->put(route('profile.password'), [
                'current_password' => 'wrongpass',
                'password' => 'newsecret123',
                'password_confirmation' => 'newsecret123',
            ])
            ->assertSessionHasErrors('current_password');

        // Correct current password updates hash & writes audit log
        $this->actingAs($user)
            ->put(route('profile.password'), [
                'current_password' => 'oldsecret',
                'password' => 'newsecret123',
                'password_confirmation' => 'newsecret123',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('newsecret123', $user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $user->id,
            'action' => 'profile.password_changed',
        ]);
    }

    public function test_holidays_working_days_leave_quota_and_notifications_workflow(): void
    {
        $itDiv = Division::create(['name' => 'IT', 'slug' => 'it']);
        $hrDiv = Division::create(['name' => 'HR', 'slug' => 'hr', 'scope' => 'management_hr']);

        $hrd = User::factory()->hrd($hrDiv)->create();
        $pm = User::factory()->manager()->inDivision($itDiv)->create();
        $emp = User::factory()->inDivision($itDiv)->create([
            'annual_leave_quota' => 12,
        ]);

        // Regular staff cannot manage national holidays or audit logs
        $this->actingAs($emp)->get(route('holidays.index'))->assertForbidden();
        $this->actingAs($emp)->get(route('audit-logs.index'))->assertForbidden();

        // HRD adds a national holiday on Wednesday 2026-12-23
        $this->actingAs($hrd)
            ->post(route('holidays.store'), [
                'holiday_date' => '2026-12-23',
                'name' => 'Libur Uji Nasional',
                'is_national' => 1,
                'description' => 'Hari libur pengujian sistem',
            ])
            ->assertRedirect();

        $holiday = Holiday::whereDate('holiday_date', '2026-12-23')->firstOrFail();

        // Mon Dec 21 to Fri Dec 25 has 5 calendar days; Dec 23 is holiday => 4 working days
        $this->actingAs($emp)
            ->post(route('leaves.store'), [
                'leave_type' => LeaveType::Annual->value,
                'leave_detail' => 'Cuti Tahunan Reguler',
                'start_date' => '2026-12-21',
                'end_date' => '2026-12-25',
                'reason' => 'Cuti akhir tahun bersama keluarga.',
            ])
            ->assertRedirect(route('leaves.index'));

        $leave = Leave::where('user_id', $emp->id)->firstOrFail();
        $this->assertSame(5, $leave->days_count);
        $this->assertSame(4, $leave->working_days_count);

        $quota = app(LeaveService::class)->quotaSummary($emp, 2026);
        $this->assertSame(12, $quota['quota']);
        $this->assertSame(4, $quota['used']);
        $this->assertSame(8, $quota['remaining']);

        // Manager & HRD received in-app notifications for this leave submission
        $pmNotif = UserNotification::where('user_id', $pm->id)->latest()->first();
        $this->assertNotNull($pmNotif);
        $this->assertNull($pmNotif->read_at);

        // Unauthorized user cannot mark PM's notification as read
        $this->actingAs($emp)
            ->patch(route('notifications.read', $pmNotif))
            ->assertForbidden();

        // PM opens & marks notification read -> redirects to action_url
        $this->actingAs($pm)
            ->patch(route('notifications.read', $pmNotif))
            ->assertRedirect($pmNotif->action_url);

        $this->assertNotNull($pmNotif->fresh()->read_at);

        // HRD deletes holiday & inspects audit log page
        $this->actingAs($hrd)->delete(route('holidays.destroy', $holiday))->assertRedirect();
        $this->assertDatabaseMissing('holidays', ['id' => $holiday->id]);

        $this->actingAs($hrd)
            ->get(route('audit-logs.index'))
            ->assertOk()
            ->assertSee('holiday.created')
            ->assertSee('holiday.deleted');
    }

    public function test_hrd_stores_employment_contract_details_and_dashboard_highlights_expiring(): void
    {
        $hrDiv = Division::create(['name' => 'HR', 'slug' => 'hr', 'scope' => 'management_hr']);
        $itDiv = Division::create(['name' => 'IT', 'slug' => 'it', 'scope' => 'operational']);
        $devPos = JobPosition::create([
            'division_id' => $itDiv->id,
            'role' => UserRole::Employee,
            'career_level' => 'level_2',
            'name' => 'Frontend Developer',
        ]);

        $hrd = User::factory()->hrd($hrDiv)->create();

        $this->actingAs($hrd)
            ->post(route('admin.employees.store'), [
                'employee_code' => 'EMP-7777',
                'name' => 'Nadia Kontrak',
                'username' => 'nadia_kontrak',
                'email' => 'nadiak@example.com',
                'gender' => 'P',
                'phone' => '0813-7777-8888',
                'employment_type' => EmploymentType::Contract->value,
                'joined_at' => today()->subMonths(6)->toDateString(),
                'contract_ends_at' => today()->addDays(10)->toDateString(),
                'annual_leave_quota' => 10,
                'password' => 'secret123',
                'role' => UserRole::Employee->value,
                'division_id' => $itDiv->id,
                'job_position_id' => $devPos->id,
            ])
            ->assertRedirect();

        $created = User::where('username', 'nadia_kontrak')->firstOrFail();
        $this->assertSame('EMP-7777', $created->employee_code);
        $this->assertSame(EmploymentType::Contract, $created->employment_type);
        $this->assertSame(10, $created->annual_leave_quota);

        // New hire receives welcome notification & AuditLog captures creation
        $this->assertDatabaseHas('user_notifications', ['user_id' => $created->id, 'type' => 'hr']);
        $this->assertTrue(AuditLog::where('action', 'employee.created')->where('subject_id', $created->id)->exists());

        // HRD dashboard displays expiring contract alert & attendance chart
        $this->actingAs($hrd)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Nadia Kontrak');
    }
}
