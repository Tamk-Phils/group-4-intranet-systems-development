<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_protected_intranet_routes(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/employees')->assertRedirect(route('login'));
        $this->get('/announcements')->assertRedirect(route('login'));
        $this->get('/documents')->assertRedirect(route('login'));
    }

    public function test_security_headers_are_attached_to_responses(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_registration_enforces_employee_role_and_prevents_privilege_escalation(): void
    {
        $department = Department::factory()->create();

        $response = $this->post('/register', [
            'name' => 'Jane Doe',
            'email' => 'jane@teamboard.local',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
            'department_id' => $department->id,
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertGuest();

        $user = User::query()->where('email', 'jane@teamboard.local')->firstOrFail();
        $this->assertSame('employee', $user->role);
        $this->assertFalse($user->is_active);
        $this->assertSame('pending', $user->approval_status);
    }

    public function test_inactive_users_cannot_sign_in(): void
    {
        User::factory()->create([
            'email' => 'inactive@teamboard.local',
            'password' => 'SecretPass123!',
            'is_active' => false,
        ]);

        $response = $this->post('/login', [
            'email' => 'inactive@teamboard.local',
            'password' => 'SecretPass123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_non_admin_employees_cannot_access_admin_actions(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);

        $this->actingAs($employee)
            ->get('/employees/create')
            ->assertForbidden();

        $this->actingAs($employee)
            ->post('/departments', ['name' => 'Finance', 'code' => 'FIN'])
            ->assertForbidden();
    }

    public function test_authenticated_user_can_view_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Welcome back, '.$user->name);
    }
}
