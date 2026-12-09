<?php

namespace App\Policies;

use App\Models\StoreOrder;
use App\Models\User;

class StoreOrderPolicy
{
    /**
     * Active staff members can view their scoped orders list.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Users can inspect their own orders; Department Heads can inspect departmental orders; Admins see all.
     */
    public function view(User $user, StoreOrder $storeOrder): bool
    {
        if ($user->isAdmin() || $storeOrder->user_id === $user->id) {
            return true;
        }

        return $user->isDepartmentHead() && $user->managesDepartment($storeOrder->department_id);
    }

    /**
     * Admins/Super Admins can review/fulfill any order; Department Heads can review their department's orders (excluding self-approval).
     */
    public function review(User $user, StoreOrder $storeOrder): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isStandardAdmin()) {
            return $storeOrder->user_id !== $user->id;
        }

        if ($user->isDepartmentHead() && $user->managesDepartment($storeOrder->department_id)) {
            return $storeOrder->user_id !== $user->id;
        }

        return false;
    }
}
