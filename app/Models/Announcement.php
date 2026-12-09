<?php

namespace App\Models;

use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'department_id',
    'title',
    'category',
    'visibility',
    'status',
    'body',
    'attachment_path',
    'attachment_name',
    'is_pinned',
    'approval_status',
    'approved_by',
    'approved_at',
    'published_at',
    'expires_at',
])]
class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use HasFactory;

    /**
     * Get the attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Get the author of the announcement.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the target department (null for organization-wide).
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Get explicit recipients for private/targeted announcements.
     */
    public function recipients(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'announcement_recipients');
    }

    /**
     * Get comments attached to this announcement.
     */
    public function comments(): HasMany
    {
        return $this->hasMany(AnnouncementComment::class)->latest();
    }

    /**
     * Scope announcements ordered with pinned items first, then newest.
     *
     * @param  Builder<Announcement>  $query
     * @return Builder<Announcement>
     */
    public function scopePinnedFirst(Builder $query): Builder
    {
        return $query->orderByDesc('is_pinned')->latest('published_at')->latest('id');
    }

    /**
     * Scope announcements that are currently active (not expired and not archived).
     *
     * @param  Builder<Announcement>  $query
     * @return Builder<Announcement>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', '!=', 'archived')
            ->where(function (Builder $subQuery): void {
                $subQuery->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    /**
     * Scope strictly published and approved announcements.
     *
     * @param  Builder<Announcement>  $query
     * @return Builder<Announcement>
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('approval_status', 'approved')->where('status', 'published');
    }

    /**
     * Scope announcements visible to the given staff member according to RBAC visibility rules.
     *
     * @param  Builder<Announcement>  $query
     * @return Builder<Announcement>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        $managedDeptIds = $user->isDepartmentHead() ? $user->managedDepartmentIds() : [];

        return $query->where(function (Builder $outer) use ($user, $managedDeptIds): void {
            // Authors always see their own drafts/pending/archived notices
            $outer->where('user_id', $user->id);

            // Department heads can view pending notices within their department for moderation
            if ($managedDeptIds !== []) {
                $outer->orWhere(function (Builder $deptMod) use ($managedDeptIds): void {
                    $deptMod->whereIn('department_id', $managedDeptIds)
                        ->whereIn('status', ['pending', 'published']);
                });
            }

            // Published & approved notices filtered by visibility tier
            $outer->orWhere(function (Builder $pub) use ($user, $managedDeptIds): void {
                $pub->where('approval_status', 'approved')
                    ->where('status', 'published')
                    ->where(function (Builder $vis) use ($user, $managedDeptIds): void {
                        $vis->where('visibility', 'organization');

                        if ($user->department_id !== null || $managedDeptIds !== []) {
                            $vis->orWhere(function (Builder $deptVis) use ($user, $managedDeptIds): void {
                                $deptIds = array_values(array_unique(array_filter(array_merge(
                                    $managedDeptIds,
                                    $user->department_id !== null ? [$user->department_id] : []
                                ))));
                                $deptVis->where('visibility', 'department')
                                    ->whereIn('department_id', $deptIds);
                            });
                        }

                        $vis->orWhere(function (Builder $privVis) use ($user): void {
                            $privVis->where('visibility', 'private')
                                ->whereHas('recipients', fn (Builder $r) => $r->where('users.id', $user->id));
                        });
                    });
            });
        });
    }

    /**
     * Determine whether a user can view this announcement.
     */
    public function isAccessibleBy(User $user): bool
    {
        if ($user->isAdmin() || $this->user_id === $user->id) {
            return true;
        }

        if ($user->isDepartmentHead() && $user->managesDepartment($this->department_id)) {
            return in_array($this->status, ['pending', 'published'], true);
        }

        if ($this->approval_status !== 'approved' || $this->status !== 'published') {
            return false;
        }

        return match ($this->visibility) {
            'organization' => true,
            'department' => $this->department_id !== null && $user->department_id === $this->department_id,
            'private' => $this->recipients()->where('users.id', $user->id)->exists(),
            default => false,
        };
    }

    /**
     * Return a human-readable visibility badge label.
     */
    public function visibilityLabel(): string
    {
        return match ($this->visibility) {
            'department' => ($this->department?->code ?? 'Department').' Only',
            'private' => 'Private / Targeted',
            default => 'Organization-Wide',
        };
    }
}
