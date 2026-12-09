<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['slug', 'name', 'description'])]
class Role extends Model
{
    /**
     * Get permissions assigned to this role.
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'permission_role');
    }

    /**
     * Check whether a role slug grants the requested permission slug.
     */
    public static function grants(string $roleSlug, string $permissionSlug): bool
    {
        if ($roleSlug === User::ROLE_SUPER_ADMIN) {
            return true;
        }

        return static::query()
            ->where('slug', $roleSlug)
            ->whereHas('permissions', fn ($q) => $q->where('slug', $permissionSlug))
            ->exists();
    }
}
