<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'employee_code',
    'name',
    'email',
    'password',
    'role',
    'department_id',
    'manager_id',
    'job_title',
    'phone',
    'office_location',
    'avatar_path',
    'bio',
    'hired_at',
    'last_login_at',
    'is_active',
    'approval_status',
    'approved_by',
    'approved_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_DEPARTMENT_HEAD = 'department_head';

    public const ROLE_EMPLOYEE = 'employee';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'hired_at' => 'date',
            'last_login_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * Get the department that the employee belongs to.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Get the reporting manager for this employee.
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /**
     * Get direct reports managed by this user.
     */
    public function directReports(): HasMany
    {
        return $this->hasMany(User::class, 'manager_id');
    }

    /**
     * Get departments headed by this user.
     */
    public function headedDepartments(): HasMany
    {
        return $this->hasMany(Department::class, 'head_user_id');
    }

    /**
     * Get announcements authored by this employee.
     */
    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }

    /**
     * Get targeted private announcements assigned to this employee.
     */
    public function targetedAnnouncements(): BelongsToMany
    {
        return $this->belongsToMany(Announcement::class, 'announcement_recipients');
    }

    /**
     * Get comments authored by this employee.
     */
    public function announcementComments(): HasMany
    {
        return $this->hasMany(AnnouncementComment::class);
    }

    /**
     * Get documents uploaded by this employee.
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * Get documents explicitly shared with this user.
     */
    public function permittedDocuments(): BelongsToMany
    {
        return $this->belongsToMany(Document::class, 'document_permissions')->withPivot('can_download');
    }

    /**
     * Get requests submitted by this employee.
     */
    public function staffRequests(): HasMany
    {
        return $this->hasMany(StaffRequest::class);
    }

    /**
     * Get activity log records for this user.
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * Determine whether the user is the Super Administrator.
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    /**
     * Determine whether the user is a standard Administrator.
     */
    public function isStandardAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Determine whether the user has administrative authority (Super Admin or Admin).
     */
    public function isAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_SUPER_ADMIN, self::ROLE_ADMIN], true);
    }

    /**
     * Determine whether the user is a Department Head.
     */
    public function isDepartmentHead(): bool
    {
        return $this->role === self::ROLE_DEPARTMENT_HEAD;
    }

    /**
     * Determine whether the user is a standard Employee.
     */
    public function isEmployee(): bool
    {
        return $this->role === self::ROLE_EMPLOYEE;
    }

    /**
     * Determine whether the user is a Department Head or Administrator.
     */
    public function isManagerOrAdmin(): bool
    {
        return in_array($this->role, [
            self::ROLE_SUPER_ADMIN,
            self::ROLE_ADMIN,
            self::ROLE_DEPARTMENT_HEAD,
        ], true);
    }

    /**
     * Check whether this user's role grants the given permission slug.
     */
    public function hasPermission(string $permissionSlug): bool
    {
        return Role::grants((string) $this->role, $permissionSlug);
    }

    /**
     * Return all department IDs managed by this Department Head.
     *
     * @return list<int>
     */
    public function managedDepartmentIds(): array
    {
        $ids = $this->headedDepartments()->pluck('id')->all();

        if ($this->department_id !== null && ! in_array($this->department_id, $ids, true)) {
            $ids[] = $this->department_id;
        }

        return array_values(array_map('intval', $ids));
    }

    /**
     * Determine whether the user manages the given department ID.
     */
    public function managesDepartment(?int $departmentId): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if (! $this->isDepartmentHead() || $departmentId === null) {
            return false;
        }

        return in_array($departmentId, $this->managedDepartmentIds(), true);
    }

    /**
     * Return a human-readable role title.
     */
    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_SUPER_ADMIN => 'Super Administrator',
            self::ROLE_ADMIN => 'Administrator',
            self::ROLE_DEPARTMENT_HEAD => 'Department Head',
            default => 'Employee',
        };
    }

    /**
     * Scope query to active and approved employees.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('approval_status', 'approved');
    }

    /**
     * Scope query to accounts awaiting administrator approval.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopePendingApproval(Builder $query): Builder
    {
        return $query->where('approval_status', 'pending');
    }
}
