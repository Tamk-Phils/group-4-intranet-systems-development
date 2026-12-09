<?php

namespace App\Policies;

use App\Models\Department;
use App\Models\SystemSetting;
use App\Models\User;

class DepartmentPolicy
{
    /**
     * Determine whether the user can view departments.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Determine whether the user can view a specific department.
     */
    public function view(User $user, Department $department): bool
    {
        return $user->is_active;
    }

    /**
     * Determine whether the user can create departments.
     */
    public function create(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isStandardAdmin()
            && SystemSetting::isEnabled('allow_admin_department_management', true);
    }

    /**
     * Determine whether the user can update a department.
     */
    public function update(User $user, Department $department): bool
    {
        return $this->create($user);
    }

    /**
     * Determine whether the user can assign a Department Head (Super Admin only).
     */
    public function assignHead(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    /**
     * Determine whether the user can delete a department.
     */
    public function delete(User $user, Department $department): bool
    {
        return $user->isSuperAdmin();
    }
}
