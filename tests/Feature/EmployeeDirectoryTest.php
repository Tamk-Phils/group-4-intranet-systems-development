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
        User::factory()->create(['name' => 'Bob Tanyi', 'department_id' => $hr->id]);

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

    public function test_admin_can_create_employee_and_departments_with_super_admin_restrictions(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();
        $department = Department::factory()->create();

        // Admin cannot create a super_admin or admin account
        $this->actingAs($admin)
            ->post('/employees', [
                'name' => 'Rogue Admin',
                'email' => 'rogue@teamboard.local',
                'password' => 'StrongPass123!',
                'role' => User::ROLE_SUPER_ADMIN,
            ])
            ->assertSessionHasErrors('role');

        // Admin can create an employee account
        $this->actingAs($admin)
            ->post('/employees', [
                'name' => 'New Hire',
                'email' => 'newhire@teamboard.local',
                'password' => 'StrongPass123!',
                'role' => User::ROLE_EMPLOYEE,
                'department_id' => $department->id,
                'job_title' => 'Developer',
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'newhire@teamboard.local',
            'role' => User::ROLE_EMPLOYEE,
        ]);

        // Admin can create/edit department, Super Admin can assign head and delete
        $this->actingAs($admin)
            ->post('/departments', [
                'name' => 'Finance',
                'code' => 'fin',
                'head_name' => 'Sarah',
            ])
            ->assertRedirect(route('departments.index'));

        $fin = Department::query()->where('code', 'FIN')->firstOrFail();

        $this->actingAs($admin)->delete(route('departments.destroy', $fin))->assertForbidden();

        $this->actingAs($superAdmin)
            ->put(route('departments.update', $fin), [
                'name' => 'Finance & Audit',
                'code' => 'fina',
                'head_user_id' => $admin->id,
            ])
            ->assertRedirect(route('departments.index'));

        $this->assertDatabaseHas('departments', [
            'id' => $fin->id,
            'name' => 'Finance & Audit',
            'code' => 'FINA',
            'head_user_id' => $admin->id,
        ]);
    }

    public function test_department_head_can_only_manage_employees_within_own_department(): void
    {
        $hr = Department::factory()->create(['code' => 'HR']);
        $it = Department::factory()->create(['code' => 'IT']);

        $hrHead = User::factory()->departmentHead()->create(['department_id' => $hr->id]);
        $hrStaff = User::factory()->create(['department_id' => $hr->id, 'role' => User::ROLE_EMPLOYEE]);
        $itStaff = User::factory()->create(['department_id' => $it->id, 'role' => User::ROLE_EMPLOYEE]);

        $this->actingAs($hrHead)
            ->put(route('employees.update', $hrStaff), [
                'name' => 'HR Staff Updated',
                'email' => $hrStaff->email,
                'job_title' => 'HR Specialist',
            ])
            ->assertRedirect(route('employees.show', $hrStaff));

        $this->assertSame('HR Staff Updated', $hrStaff->fresh()->name);

        $this->actingAs($hrHead)
            ->put(route('employees.update', $itStaff), [
                'name' => 'Unauthorized Edit',
                'email' => $itStaff->email,
            ])
            ->assertForbidden();
    }

    public function test_employee_can_edit_own_permitted_fields_only_and_not_elevate_role(): void
    {
        $dept1 = Department::factory()->create();
        $dept2 = Department::factory()->create();
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE, 'department_id' => $dept1->id]);
        $other = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $this->actingAs($employee)
            ->put(route('employees.update', $employee), [
                'phone' => '+237 600 111 222',
                'office_location' => 'Room 305',
                'bio' => 'Updated bio',
                'role' => User::ROLE_SUPER_ADMIN,
                'department_id' => $dept2->id,
            ])
            ->assertRedirect(route('employees.show', $employee));

        $fresh = $employee->fresh();
        $this->assertSame('+237 600 111 222', $fresh->phone);
        $this->assertSame(User::ROLE_EMPLOYEE, $fresh->role);
        $this->assertSame($dept1->id, $fresh->department_id);

        $this->actingAs($employee)
            ->put(route('employees.update', $other), [
                'phone' => '000',
            ])
            ->assertForbidden();
    }
}
