<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can view the employee directory.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->approval_status === 'approved';
    }

    /**
     * Determine whether the user can view an employee profile.
     */
    public function view(User $user, User $target): bool
    {
        return $user->is_active && $user->approval_status === 'approved';
    }

    /**
     * Determine whether the user can create employee or admin accounts.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the target user account.
     */
    public function update(User $user, User $target): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isStandardAdmin()) {
            return ! $target->isSuperAdmin() && ($target->id === $user->id || ! $target->isAdmin());
        }

        if ($user->isDepartmentHead()) {
            return $user->id === $target->id
                || ($target->isEmployee() && $user->managesDepartment($target->department_id));
        }

        return $user->id === $target->id;
    }

    /**
     * Determine whether the user can assign roles (only Super Admin can assign Admin/Super Admin roles).
     */
    public function assignRole(User $user, User $target, ?string $newRole = null): bool
    {
        if ($user->isSuperAdmin()) {
            return $user->id !== $target->id || $newRole === User::ROLE_SUPER_ADMIN || $newRole === null;
        }

        if ($user->isStandardAdmin()) {
            if ($target->isAdmin() || $user->id === $target->id) {
                return false;
            }

            return $newRole === null
                || in_array($newRole, [User::ROLE_EMPLOYEE, User::ROLE_DEPARTMENT_HEAD], true);
        }

        return false;
    }

    /**
     * Determine whether the user can activate, suspend, approve, or reset passwords for a user.
     */
    public function manageStatus(User $user, User $target): bool
    {
        if ($user->id === $target->id) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isStandardAdmin()) {
            return ! $target->isAdmin();
        }

        return false;
    }

    /**
     * Determine whether the user can delete the target account.
     */
    public function delete(User $user, User $target): bool
    {
        if ($user->id === $target->id) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isStandardAdmin() && ! $target->isAdmin();
    }
}
