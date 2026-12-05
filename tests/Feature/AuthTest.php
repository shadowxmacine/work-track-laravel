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

    public function test_executors_redirect_to_attendance_after_login(): void
    {
        $intern = User::factory()->intern()->create([
            'username' => 'intern_test',
            'password' => 'secret123',
        ]);

        $this->post('/login', ['username' => 'intern_test', 'password' => 'secret123'])
            ->assertRedirect(route('attendance.index'));

        $this->assertAuthenticatedAs($intern);
    }

    public function test_leaders_and_executives_redirect_to_dashboard_after_login(): void
    {
        foreach ([UserRole::Supervisor, UserRole::Manager, UserRole::GeneralManager, UserRole::Hrd, UserRole::Director, UserRole::Owner] as $role) {
            $user = User::factory()->create([
                'username' => 'user_'.$role->value,
                'password' => 'secret123',
                'role' => $role,
            ]);

            $this->post('/login', ['username' => $user->username, 'password' => 'secret123'])
                ->assertRedirect(route('dashboard'));

            $this->post('/logout');
        }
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
}
