<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Masuk ke Sistem');
    }

    public function test_employee_redirects_to_attendance_after_login(): void
    {
        $employee = User::factory()->create([
            'username' => 'budi',
            'password' => 'secret123',
            'role' => UserRole::Employee,
        ]);

        $this->post('/login', [
            'username' => 'budi',
            'password' => 'secret123',
        ])->assertRedirect(route('attendance.index'));

        $this->assertAuthenticatedAs($employee);
    }

    public function test_admin_redirects_to_dashboard_after_login(): void
    {
        $admin = User::factory()->admin()->create([
            'username' => 'admin_hr',
            'password' => 'secret123',
        ]);

        $this->post('/login', [
            'username' => 'admin_hr',
            'password' => 'secret123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_invalid_credentials_fail_login(): void
    {
        User::factory()->create(['username' => 'budi', 'password' => 'secret123']);

        $this->from('/login')
            ->post('/login', ['username' => 'budi', 'password' => 'wrong'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }
}
