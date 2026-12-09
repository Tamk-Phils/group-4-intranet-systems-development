<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_employees_can_search_and_filter_directory(): void
    {
        $it = Department::factory()->create(['name' => 'IT', 'code' => 'IT']);
        $hr = Department::factory()->create(['name' => 'HR', 'code' => 'HR']);

        $alice = User::factory()->create(['name' => 'Alice Ngwa', 'department_id' => $it->id]);
        $bob = User::factory()->create(['name' => 'Bob Tanyi', 'department_id' => $hr->id]);

        $this->actingAs($alice)
            ->get('/employees?q=Alice&department_id='.$it->id)
            ->assertOk()
            ->assertSee('Alice Ngwa')
            ->assertDontSee('Bob Tanyi');
    }

    public function test_sql_injection_payload_in_search_is_safely_parameterized(): void
    {
        $viewer = User::factory()->create(['name' => 'Viewer Staff']);
        User::factory()->create(['name' => 'Hidden Target Employee']);

        $this->actingAs($viewer)
            ->get("/employees?q=' OR '1'='1")
            ->assertOk()
            ->assertSee('No employees matched your filter.')
            ->assertDontSee('Hidden Target Employee');
    }

    public function test_admin_can_create_employee_and_departments(): void
    {
        $admin = User::factory()->admin()->create();
        $department = Department::factory()->create();

        $this->actingAs($admin)
            ->post('/departments', [
                'name' => 'Finance',
                'code' => 'fin',
                'head_name' => 'Sarah',
            ])
            ->assertRedirect(route('departments.index'));

        $this->assertDatabaseHas('departments', ['code' => 'FIN']);

        $this->actingAs($admin)
            ->post('/employees', [
                'name' => 'New Hire',
                'email' => 'newhire@teamboard.local',
                'password' => 'StrongPass123!',
                'role' => 'employee',
                'department_id' => $department->id,
                'job_title' => 'Developer',
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'newhire@teamboard.local',
            'role' => 'employee',
        ]);

        $fin = Department::query()->where('code', 'FIN')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('departments.update', $fin), [
                'name' => 'Finance & Audit',
                'code' => 'fina',
                'head_name' => 'Grace',
            ])
            ->assertRedirect(route('departments.index'));

        $this->assertDatabaseHas('departments', [
            'id' => $fin->id,
            'name' => 'Finance & Audit',
            'code' => 'FINA',
        ]);
    }

    public function test_employee_can_edit_own_profile_but_not_others(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);
        $other = User::factory()->create(['role' => 'employee']);

        $this->actingAs($employee)
            ->put(route('employees.update', $employee), [
                'name' => 'Updated Self',
                'email' => $employee->email,
                'job_title' => 'Senior Analyst',
            ])
            ->assertRedirect(route('employees.show', $employee));

        $this->assertSame('Updated Self', $employee->fresh()->name);

        $this->actingAs($employee)
            ->put(route('employees.update', $other), [
                'name' => 'Hacked Name',
                'email' => $other->email,
            ])
            ->assertForbidden();
    }
}
