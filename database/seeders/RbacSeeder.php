<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    /**
     * Seed the four canonical RBAC roles, permissions, and default system settings.
     */
    public function run(): void
    {
        $roles = [
            User::ROLE_SUPER_ADMIN => [
                'name' => 'Super Administrator',
                'description' => 'Unrestricted platform authority over administrators, roles, system settings, and all data.',
            ],
            User::ROLE_ADMIN => [
                'name' => 'Administrator',
                'description' => 'Manages daily intranet operations, employees, announcements, documents, and requests.',
            ],
            User::ROLE_DEPARTMENT_HEAD => [
                'name' => 'Department Head',
                'description' => 'Manages departmental employees, departmental notices, documents, and requests.',
            ],
            User::ROLE_EMPLOYEE => [
                'name' => 'Employee',
                'description' => 'Standard staff member with access to directory, authorized notices, documents, and requests.',
            ],
        ];

        $roleModels = [];
        foreach ($roles as $slug => $data) {
            $roleModels[$slug] = Role::query()->updateOrCreate(['slug' => $slug], $data);
        }

        $permissions = [
            ['slug' => 'system.settings', 'name' => 'Manage system settings', 'module' => 'system'],
            ['slug' => 'system.backup', 'name' => 'Create & download system backups', 'module' => 'system'],
            ['slug' => 'admins.manage', 'name' => 'Manage administrator accounts', 'module' => 'users'],
            ['slug' => 'roles.assign', 'name' => 'Assign user roles and permissions', 'module' => 'users'],
            ['slug' => 'employees.manage_all', 'name' => 'Create and manage all employees', 'module' => 'users'],
            ['slug' => 'employees.manage_department', 'name' => 'View & manage department employees', 'module' => 'users'],
            ['slug' => 'departments.manage', 'name' => 'Create, edit, and delete departments', 'module' => 'departments'],
            ['slug' => 'announcements.publish_org', 'name' => 'Publish organization-wide announcements', 'module' => 'announcements'],
            ['slug' => 'announcements.publish_dept', 'name' => 'Publish departmental announcements', 'module' => 'announcements'],
            ['slug' => 'announcements.moderate', 'name' => 'Approve, archive, or delete announcements', 'module' => 'announcements'],
            ['slug' => 'documents.manage_all', 'name' => 'Upload and manage all organizational documents', 'module' => 'documents'],
            ['slug' => 'documents.manage_dept', 'name' => 'Upload and share departmental documents', 'module' => 'documents'],
            ['slug' => 'documents.upload', 'name' => 'Upload permitted documents', 'module' => 'documents'],
            ['slug' => 'requests.review_all', 'name' => 'Review and approve/reject all requests', 'module' => 'requests'],
            ['slug' => 'requests.review_dept', 'name' => 'Review and approve/reject departmental requests', 'module' => 'requests'],
            ['slug' => 'requests.submit', 'name' => 'Submit requests to reviewers', 'module' => 'requests'],
            ['slug' => 'audit_logs.view_all', 'name' => 'View all system audit logs & login history', 'module' => 'audit'],
            ['slug' => 'audit_logs.view_dept', 'name' => 'View departmental activity logs', 'module' => 'audit'],
        ];

        $permissionModels = [];
        foreach ($permissions as $perm) {
            $permissionModels[$perm['slug']] = Permission::query()->updateOrCreate(
                ['slug' => $perm['slug']],
                ['name' => $perm['name'], 'module' => $perm['module']]
            );
        }

        $matrix = [
            User::ROLE_SUPER_ADMIN => array_keys($permissionModels),
            User::ROLE_ADMIN => [
                'employees.manage_all',
                'departments.manage',
                'announcements.publish_org',
                'announcements.publish_dept',
                'announcements.moderate',
                'documents.manage_all',
                'documents.upload',
                'requests.review_all',
                'requests.submit',
                'audit_logs.view_all',
            ],
            User::ROLE_DEPARTMENT_HEAD => [
                'employees.manage_department',
                'announcements.publish_dept',
                'documents.manage_dept',
                'documents.upload',
                'requests.review_dept',
                'requests.submit',
                'audit_logs.view_dept',
            ],
            User::ROLE_EMPLOYEE => [
                'documents.upload',
                'requests.submit',
            ],
        ];

        foreach ($matrix as $roleSlug => $slugs) {
            $ids = array_map(fn (string $s): int => $permissionModels[$s]->id, $slugs);
            $roleModels[$roleSlug]->permissions()->sync($ids);
        }

        $defaults = [
            'organization_name' => ['Foundation Polytechnic, Ikot Ekpene', 'Organization name displayed across the portal'],
            'require_announcement_approval' => ['1', 'Require Admin/Super Admin approval for Department Head & Employee announcements'],
            'require_document_approval' => ['1', 'Require Admin/Super Admin approval for Employee document uploads'],
            'allow_admin_department_management' => ['1', 'Allow standard Administrators to create and update departments'],
            'allow_employee_document_uploads' => ['1', 'Allow standard Employees to submit documents for sharing'],
            'allow_dept_head_org_announcements' => ['0', 'Allow Department Heads to publish organization-wide announcements'],
        ];

        foreach ($defaults as $key => [$val, $desc]) {
            SystemSetting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => $val, 'description' => $desc]
            );
        }
    }
}
