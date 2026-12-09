<?php

namespace App\Policies;

use App\Models\StaffRequest;
use App\Models\User;

class StaffRequestPolicy
{
    /**
     * Determine whether the user can view the requests portal.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Determine whether the user can view a specific request.
     */
    public function view(User $user, StaffRequest $staffRequest): bool
    {
        if ($user->isAdmin() || $staffRequest->user_id === $user->id || $staffRequest->assigned_to === $user->id) {
            return true;
        }

        return $user->isDepartmentHead() && $user->managesDepartment($staffRequest->department_id);
    }

    /**
     * Determine whether the user can submit a new request.
     */
    public function create(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Determine whether the user can approve or reject a request.
     */
    public function review(User $user, StaffRequest $staffRequest): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($staffRequest->user_id === $user->id) {
            return false;
        }

        if ($user->isStandardAdmin()) {
            return true;
        }

        return $user->isDepartmentHead() && $user->managesDepartment($staffRequest->department_id);
    }

    /**
     * Determine whether the user can forward a request to higher authority.
     */
    public function forward(User $user, StaffRequest $staffRequest): bool
    {
        return $this->review($user, $staffRequest);
    }
}
