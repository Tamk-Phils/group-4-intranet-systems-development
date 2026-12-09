<?php

namespace App\Models;

use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'department_id',
    'title',
    'description',
    'category',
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
     * Rules:
     * - Admins see all documents.
     * - Uploaders always see their own documents.
     * - Public-to-staff documents (`is_public_to_staff = true`) are visible to all staff (department_id is informational).
     * - Restricted documents (`is_public_to_staff = false`) with a `department_id` are visible only to that department's staff.
     * - Restricted documents with `department_id = null` are private to the uploader and admins.
     *
     * @param  Builder<Document>  $query
     * @return Builder<Document>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $visibility) use ($user): void {
            $visibility->where('user_id', $user->id)
                ->orWhere(function (Builder $approved) use ($user): void {
                    $approved->where('approval_status', 'approved')
                        ->where(function (Builder $scope) use ($user): void {
                            $scope->where('is_public_to_staff', true);

                            if ($user->department_id !== null) {
                                $scope->orWhere(function (Builder $deptOnly) use ($user): void {
                                    $deptOnly->where('is_public_to_staff', false)
                                        ->where('department_id', $user->department_id);
                                });
                            }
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

        if ($this->approval_status !== 'approved') {
            return false;
        }

        if ($this->is_public_to_staff) {
            return true;
        }

        return $this->department_id !== null && $this->department_id === $user->department_id;
    }

    /**
     * Return a human-readable access scope label for this document.
     */
    public function accessLabel(): string
    {
        if ($this->is_public_to_staff) {
            return 'All Staff';
        }

        if ($this->department) {
            return $this->department->code.' Only';
        }

        return 'Private (Owner & Admin)';
    }
}
