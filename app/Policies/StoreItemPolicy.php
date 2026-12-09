<?php

namespace App\Policies;

use App\Models\StoreItem;
use App\Models\User;

class StoreItemPolicy
{
    /**
     * All active authenticated staff may browse the internal store catalog.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Only Administrators and Super Administrators may add catalog products.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Only Administrators and Super Administrators may modify catalog products.
     */
    public function update(User $user, StoreItem $storeItem): bool
    {
        return $user->isAdmin();
    }

    /**
     * Only Administrators and Super Administrators may remove catalog products.
     */
    public function delete(User $user, StoreItem $storeItem): bool
    {
        return $user->isAdmin();
    }
}
