<?php

namespace App\Models;

use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'user_id',
    'department_id',
    'title',
    'description',
    'category',
    'visibility',
    'original_filename',
    'storage_path',
    'mime_type',
    'file_size',
    'download_count',
    'is_public_to_staff',
    'approval_status',
    'approved_by',
    'approved_at',
])]
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    /**
     * Get the attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'download_count' => 'integer',
            'is_public_to_staff' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * Get the employee who uploaded the document.
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the department associated with this document.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Get users explicitly granted access when visibility is `selected_users`.
     */
    public function allowedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'document_permissions')->withPivot('can_download');
    }

    /**
     * Return a human-readable file size string.
     */
    public function formattedSize(): string
    {
        $bytes = $this->file_size;

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }

    /**
     * Scope documents to those the given user is permitted to view.
     *
     * Visibility options:
     * 1. organization: visible to all active staff once approved.
     * 2. department: visible to members/head of `department_id` once approved.
     * 3. selected_users: visible to users listed in `document_permissions` once approved.
     * 4. admins_only: visible strictly to Super Admin, Admin, and uploader.
     *
     * @param  Builder<Document>  $query
     * @return Builder<Document>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        $managedDeptIds = $user->isDepartmentHead() ? $user->managedDepartmentIds() : [];

        return $query->where(function (Builder $visibility) use ($user, $managedDeptIds): void {
            $visibility->where('user_id', $user->id);

            // Department heads can review pending documents in their own department
            if ($managedDeptIds !== []) {
                $visibility->orWhere(function (Builder $deptMod) use ($managedDeptIds): void {
                    $deptMod->whereIn('department_id', $managedDeptIds)
                        ->where('visibility', 'department');
                });
            }

            $visibility->orWhere(function (Builder $approved) use ($user, $managedDeptIds): void {
                $approved->where('approval_status', 'approved')
                    ->where(function (Builder $scope) use ($user, $managedDeptIds): void {
                        $scope->where('visibility', 'organization');

                        if ($user->department_id !== null || $managedDeptIds !== []) {
                            $deptIds = array_values(array_unique(array_filter(array_merge(
                                $managedDeptIds,
                                $user->department_id !== null ? [$user->department_id] : []
                            ))));
                            $scope->orWhere(function (Builder $deptOnly) use ($deptIds): void {
                                $deptOnly->where('visibility', 'department')
                                    ->whereIn('department_id', $deptIds);
                            });
                        }

                        $scope->orWhere(function (Builder $selected) use ($user): void {
                            $selected->where('visibility', 'selected_users')
                                ->whereHas('allowedUsers', fn (Builder $u) => $u->where('users.id', $user->id));
                        });
                    });
            });
        });
    }

    /**
     * Determine whether the given user is permitted to view or download this document.
     */
    public function isAccessibleBy(User $user): bool
    {
        if ($user->isAdmin() || $this->user_id === $user->id) {
            return true;
        }

        if ($user->isDepartmentHead() && $this->visibility === 'department' && $user->managesDepartment($this->department_id)) {
            return true;
        }

        if ($this->approval_status !== 'approved') {
            return false;
        }

        return match ($this->visibility) {
            'organization' => true,
            'department' => $this->department_id !== null && ($user->department_id === $this->department_id || $user->managesDepartment($this->department_id)),
            'selected_users' => $this->allowedUsers()->where('users.id', $user->id)->exists(),
            'admins_only' => false,
            default => false,
        };
    }

    /**
     * Return a human-readable access scope label for this document.
     */
    public function accessLabel(): string
    {
        return match ($this->visibility) {
            'department' => ($this->department?->code ?? 'Dept').' Only',
            'selected_users' => 'Selected Users',
            'admins_only' => 'Admins Only',
            default => 'Organization-Wide',
        };
    }
}
