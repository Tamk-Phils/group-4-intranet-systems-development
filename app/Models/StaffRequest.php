<?php

namespace App\Models;

use Database\Factories\StaffRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'department_id',
    'type',
    'subject',
    'description',
    'status',
    'assigned_to',
    'reviewed_by',
    'review_notes',
    'reviewed_at',
])]
class StaffRequest extends Model
{
    /** @use HasFactory<StaffRequestFactory> */
    use HasFactory;

    /**
     * Get the attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Get the employee who submitted the request.
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the department associated with the request.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Get the assigned reviewer (if specifically forwarded/assigned).
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Get the administrator or department head who reviewed the request.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Scope requests visible to the given user based on RBAC rules.
     *
     * @param  Builder<StaffRequest>  $query
     * @return Builder<StaffRequest>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        if ($user->isDepartmentHead()) {
            $deptIds = $user->managedDepartmentIds();

            return $query->where(function (Builder $sub) use ($user, $deptIds): void {
                $sub->where('user_id', $user->id)
                    ->orWhere('assigned_to', $user->id);

                if ($deptIds !== []) {
                    $sub->orWhereIn('department_id', $deptIds);
                }
            });
        }

        return $query->where('user_id', $user->id);
    }
}
