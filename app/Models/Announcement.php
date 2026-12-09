<?php

namespace App\Models;

use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'department_id',
    'title',
    'category',
    'body',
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
     * Get the target department (null means organization-wide).
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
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
     * Scope announcements that are currently active (not expired).
     *
     * @param  Builder<Announcement>  $query
     * @return Builder<Announcement>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where(function (Builder $subQuery): void {
            $subQuery->whereNull('expires_at')->orWhere('expires_at', '>', now());
        });
    }

    /**
     * Scope announcements visible to the given staff member (approved, or own submissions).
     *
     * @param  Builder<Announcement>  $query
     * @return Builder<Announcement>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isManagerOrAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $subQuery) use ($user): void {
            $subQuery->where('approval_status', 'approved')
                ->orWhere('user_id', $user->id);
        });
    }

    /**
     * Scope strictly approved announcements (for dashboard/API feeds).
     *
     * @param  Builder<Announcement>  $query
     * @return Builder<Announcement>
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('approval_status', 'approved');
    }
}
