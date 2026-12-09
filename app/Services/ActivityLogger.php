<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class ActivityLogger
{
    /**
     * Persist a structured activity log record to the database and file audit channel.
     *
     * @param  array<string, mixed>  $metadata
     */
    public static function record(
        ?User $actor,
        string $action,
        string $description,
        ?Model $subject = null,
        ?int $departmentId = null,
        array $metadata = [],
    ): void {
        $resolvedDepartmentId = $departmentId ?? $actor?->department_id;

        ActivityLog::query()->create([
            'user_id' => $actor?->id,
            'department_id' => $resolvedDepartmentId,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'metadata' => $metadata !== [] ? $metadata : null,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);

        Log::channel('teamboard')->info($description, array_merge([
            'action' => $action,
            'user_id' => $actor?->id,
            'role' => $actor?->role,
            'department_id' => $resolvedDepartmentId,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
        ], $metadata));
    }
}
