<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'department_id',
    'action',
    'subject_type',
    'subject_id',
    'description',
    'metadata',
    'ip_address',
    'created_at',
])]
class ActivityLog extends Model
{
    public $timestamps = false;

    /**
     * Get the attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Get the user who performed the action.
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the department associated with the activity.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Scope activity logs visible to the given user.
     *
     * @param  Builder<ActivityLog>  $query
     * @return Builder<ActivityLog>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        if ($user->isStandardAdmin()) {
            return $query->where(function (Builder $sub): void {
                $sub->whereNull('user_id')
                    ->orWhereHas('actor', fn (Builder $actor) => $actor->where('role', '!=', User::ROLE_SUPER_ADMIN));
            });
        }

        if ($user->isDepartmentHead()) {
            $deptIds = $user->managedDepartmentIds();

            return $query->where(function (Builder $sub) use ($user, $deptIds): void {
                $sub->where('user_id', $user->id);
                if ($deptIds !== []) {
                    $sub->orWhereIn('department_id', $deptIds);
                }
            });
        }

        return $query->where('user_id', $user->id);
    }
}
