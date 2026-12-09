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
        $this->get('/requests')->assertRedirect(route('login'));
        $this->get('/notifications')->assertRedirect(route('login'));
    }

    public function test_security_headers_are_attached_to_responses(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_registration_enforces_employee_role_and_requires_admin_approval(): void
    {
        $department = Department::factory()->create();

        $response = $this->post('/register', [
            'name' => 'Jane Doe',
            'email' => 'jane@teamboard.local',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
            'department_id' => $department->id,
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $response->assertRedirect(route('login'));
        $this->assertGuest();

        $user = User::query()->where('email', 'jane@teamboard.local')->firstOrFail();
        $this->assertSame(User::ROLE_EMPLOYEE, $user->role);
        $this->assertFalse($user->is_active);
        $this->assertSame('pending', $user->approval_status);
    }

    public function test_inactive_users_cannot_sign_in_and_deactivated_users_lose_access_immediately(): void
    {
        User::factory()->create([
            'email' => 'inactive@teamboard.local',
            'password' => 'SecretPass123!',
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => 'inactive@teamboard.local',
            'password' => 'SecretPass123!',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Active user signs in, then gets deactivated mid-session
        $active = User::factory()->create([
            'email' => 'active@teamboard.local',
            'password' => 'SecretPass123!',
            'is_active' => true,
        ]);

        $this->post('/login', [
            'email' => 'active@teamboard.local',
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($active);

        $active->update(['is_active' => false]);

        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_non_admin_employees_cannot_access_admin_actions(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $this->actingAs($employee)->get('/admin')->assertForbidden();
        $this->actingAs($employee)->get('/employees/create')->assertForbidden();
        $this->actingAs($employee)->post('/departments', ['name' => 'Finance', 'code' => 'FIN'])->assertForbidden();
    }
}
