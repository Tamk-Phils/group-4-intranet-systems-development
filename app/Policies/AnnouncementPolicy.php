<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\SystemSetting;
use App\Models\User;

class AnnouncementPolicy
{
    /**
     * Determine whether the user can view the notice board.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Determine whether the user can view a specific announcement.
     */
    public function view(User $user, Announcement $announcement): bool
    {
        return $announcement->isAccessibleBy($user);
    }

    /**
     * Determine whether the user can create announcements.
     */
    public function create(User $user): bool
    {
        return $user->isManagerOrAdmin();
    }

    /**
     * Determine whether the user can publish an announcement with the requested visibility.
     */
    public function publishWithVisibility(User $user, string $visibility, ?int $departmentId): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->isDepartmentHead()) {
            return false;
        }

        if ($visibility === 'organization') {
            return SystemSetting::isEnabled('allow_dept_head_org_announcements', false);
        }

        if ($visibility === 'department') {
            return $user->managesDepartment($departmentId);
        }

        return $visibility === 'private';
    }

    /**
     * Determine whether the user can edit or archive the announcement.
     */
    public function update(User $user, Announcement $announcement): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isDepartmentHead() && $announcement->user_id === $user->id;
    }

    /**
     * Determine whether the user can approve/reject announcements.
     */
    public function approve(User $user, Announcement $announcement): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can pin or unpin announcements.
     */
    public function pin(User $user, Announcement $announcement): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isDepartmentHead() && $user->managesDepartment($announcement->department_id);
    }

    /**
     * Determine whether the user can delete the announcement.
     */
    public function delete(User $user, Announcement $announcement): bool
    {
        return $this->update($user, $announcement);
    }
}
