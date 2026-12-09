<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\StaffRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_renders_its_own_tailored_dashboard(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();
        $deptHead = User::factory()->departmentHead()->create();
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $this->actingAs($superAdmin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Open Super Admin Console')
            ->assertSee('Recent Login History');

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Administrator Operations')
            ->assertSee('Pending Employee Requests');

        $this->actingAs($deptHead)->get('/dashboard')
            ->assertOk()
            ->assertSee('Department Staff')
            ->assertSee('Department Requests');

        $this->actingAs($employee)->get('/dashboard')
            ->assertOk()
            ->assertSee('Organization-Wide Announcements')
            ->assertSee('My Submitted Requests')
            ->assertDontSee('Admin Control Center');
    }

    public function test_staff_request_workflow_notifies_reviewers_and_requester_and_enforces_department_boundaries(): void
    {
        $hr = Department::factory()->create(['code' => 'HR']);
        $it = Department::factory()->create(['code' => 'IT']);

        $admin = User::factory()->admin()->create(['department_id' => $it->id]);
        $hrHead = User::factory()->departmentHead()->create(['department_id' => $hr->id]);
        $itHead = User::factory()->departmentHead()->create(['department_id' => $it->id]);
        $hrEmployee = User::factory()->create(['department_id' => $hr->id, 'role' => User::ROLE_EMPLOYEE]);

        $hr->update(['head_user_id' => $hrHead->id]);

        // HR employee submits a request
        $this->actingAs($hrEmployee)
            ->post('/requests', [
                'type' => 'equipment',
                'department_id' => $hr->id,
                'subject' => 'New Scanner for HR',
                'description' => 'Need a document scanner for onboarding paperwork.',
            ])
            ->assertRedirect();

        $staffRequest = StaffRequest::query()->firstOrFail();

        // HR Head and Admin received notifications, IT Head did not
        $this->assertSame(1, $hrHead->unreadNotifications()->count());
        $this->assertSame(1, $admin->unreadNotifications()->count());
        $this->assertSame(0, $itHead->unreadNotifications()->count());

        // IT Head cannot view or approve HR request
        $this->actingAs($itHead)->get(route('requests.show', $staffRequest))->assertForbidden();
        $this->actingAs($itHead)->post(route('requests.approve', $staffRequest))->assertForbidden();

        // HR Head approves HR request -> HR employee receives notification
        $this->actingAs($hrHead)
            ->post(route('requests.approve', $staffRequest), ['review_notes' => 'Approved for Q1 budget.'])
            ->assertRedirect();

        $this->assertSame('approved', $staffRequest->fresh()->status);
        $this->assertSame(1, $hrEmployee->unreadNotifications()->count());

        // Employee marks all notifications as read
        $this->actingAs($hrEmployee)->post('/notifications/read-all')->assertRedirect();
        $this->assertSame(0, $hrEmployee->fresh()->unreadNotifications()->count());
    }

    public function test_activity_logs_are_strictly_scoped_by_role(): void
    {
        $hr = Department::factory()->create(['code' => 'HR']);
        $it = Department::factory()->create(['code' => 'IT']);

        $superAdmin = User::factory()->superAdmin()->create(['department_id' => $it->id]);
        $admin = User::factory()->admin()->create(['department_id' => $it->id]);
        $hrHead = User::factory()->departmentHead()->create(['department_id' => $hr->id]);
        $hrEmployee = User::factory()->create(['department_id' => $hr->id, 'role' => User::ROLE_EMPLOYEE]);

        ActivityLog::query()->create([
            'user_id' => $superAdmin->id,
            'department_id' => $it->id,
            'action' => 'system.settings_updated',
            'description' => 'SuperAdmin Secret System Change',
            'created_at' => now(),
        ]);

        ActivityLog::query()->create([
            'user_id' => $hrHead->id,
            'department_id' => $hr->id,
            'action' => 'announcement.created',
            'description' => 'HR Head Created Dept Notice',
            'created_at' => now(),
        ]);

        ActivityLog::query()->create([
            'user_id' => $hrEmployee->id,
            'department_id' => $hr->id,
            'action' => 'request.submitted',
            'description' => 'HR Employee Submitted Own Request',
            'created_at' => now(),
        ]);

        // Employee sees only their own log
        $this->actingAs($hrEmployee)->get('/activity')
            ->assertOk()
            ->assertSee('HR Employee Submitted Own Request')
            ->assertDontSee('HR Head Created Dept Notice')
            ->assertDontSee('SuperAdmin Secret System Change');

        // HR Head sees HR department logs, NOT SuperAdmin IT log
        $this->actingAs($hrHead)->get('/activity')
            ->assertOk()
            ->assertSee('HR Head Created Dept Notice')
            ->assertSee('HR Employee Submitted Own Request')
            ->assertDontSee('SuperAdmin Secret System Change');

        // Standard Admin sees operational logs, NOT SuperAdmin log
        $this->actingAs($admin)->get('/activity')
            ->assertOk()
            ->assertSee('HR Head Created Dept Notice')
            ->assertDontSee('SuperAdmin Secret System Change');

        // Super Admin sees all logs
        $this->actingAs($superAdmin)->get('/activity')
            ->assertOk()
            ->assertSee('SuperAdmin Secret System Change')
            ->assertSee('HR Head Created Dept Notice');
    }
}
