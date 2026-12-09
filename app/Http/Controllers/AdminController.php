<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\Document;
use App\Models\StaffRequest;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\TeamBoardNotification;
use App\Services\ActivityLogger;
use App\Services\SupabaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminController extends Controller
{
    /**
     * Display the Admin / Super Admin Control Center.
     */
    public function index(Request $request, SupabaseService $supabase): View
    {
        $actor = $request->user();
        $snapshot = $this->buildLiveSnapshot($actor);

        $users = User::query()
            ->with('department:id,name,code')
            ->orderByRaw("CASE WHEN approval_status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $departments = Department::query()->with('headUser:id,name')->withCount('employees')->orderBy('name')->get();

        $settings = SystemSetting::query()->orderBy('key')->get();

        $supabaseStatus = app()->environment('testing')
            ? ['configured' => $supabase->isConfigured(), 'reachable' => false, 'status_code' => null, 'message' => 'Test environment']
            : $supabase->checkStatus();

        return view('admin.index', [
            'snapshot' => $snapshot,
            'users' => $users,
            'departments' => $departments,
            'settings' => $settings,
            'supabaseMeta' => $supabase->metadata(),
            'supabaseStatus' => $supabaseStatus,
        ]);
    }

    /**
     * Return live real-time admin metrics, approval queues, backups, and activity logs.
     */
    public function live(Request $request): JsonResponse
    {
        return response()->json($this->buildLiveSnapshot($request->user()));
    }

    /**
     * Approve a pending employee registration.
     */
    public function approveUser(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $this->authorize('manageStatus', $user);

        $actor = $request->user();
        $user->update([
            'is_active' => true,
            'approval_status' => 'approved',
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);

        ActivityLogger::record($actor, 'user.approved', "Approved staff account {$user->name} ({$user->email}).", $user, $user->department_id);

        return $this->respond($request, "Approved {$user->name} ({$user->email}).");
    }

    /**
     * Reject a pending employee registration.
     */
    public function rejectUser(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $this->authorize('manageStatus', $user);

        $actor = $request->user();
        $user->update([
            'is_active' => false,
            'approval_status' => 'rejected',
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);

        ActivityLogger::record($actor, 'user.rejected', "Declined registration for {$user->name}.", $user, $user->department_id);

        return $this->respond($request, "Declined {$user->name}'s registration.");
    }

    /**
     * Update a user's intranet role (enforced via UserPolicy).
     */
    public function updateUserRole(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in([
                User::ROLE_SUPER_ADMIN,
                User::ROLE_ADMIN,
                User::ROLE_DEPARTMENT_HEAD,
                User::ROLE_EMPLOYEE,
            ])],
        ]);

        $actor = $request->user();
        if (! $actor->can('assignRole', [$user, $validated['role']])) {
            return $this->respondError($request, 'You do not have permission to assign this role.', 403);
        }

        $oldRole = $user->role;
        $user->update(['role' => $validated['role']]);

        ActivityLogger::record(
            $actor,
            'user.role_changed',
            "Changed {$user->name}'s role from {$oldRole} to {$validated['role']}.",
            $user,
            $user->department_id,
            ['old_role' => $oldRole, 'new_role' => $validated['role']]
        );

        $user->notify(new TeamBoardNotification(
            title: 'Account Role Updated',
            message: "Your intranet role was updated to {$user->roleLabel()} by {$actor->name}.",
            category: 'info',
            url: route('dashboard'),
            actorName: $actor->name,
        ));

        return $this->respond($request, "Updated {$user->name}'s role to {$user->roleLabel()}.");
    }

    /**
     * Activate or suspend a user account in real time.
     */
    public function toggleUserActive(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $this->authorize('manageStatus', $user);

        $actor = $request->user();
        $nextActive = ! $user->is_active;

        $user->update([
            'is_active' => $nextActive,
            'approval_status' => $nextActive ? 'approved' : $user->approval_status,
            'approved_by' => $nextActive ? $actor->id : $user->approved_by,
            'approved_at' => $nextActive ? now() : $user->approved_at,
        ]);

        ActivityLogger::record(
            $actor,
            $nextActive ? 'user.activated' : 'user.suspended',
            ($nextActive ? 'Activated' : 'Suspended')." account for {$user->name}.",
            $user,
            $user->department_id
        );

        return $this->respond($request, $nextActive ? "Activated {$user->name}." : "Suspended {$user->name}.");
    }

    /**
     * Reset a staff member's password (respects Super Admin protection).
     */
    public function resetUserPassword(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $this->authorize('manageStatus', $user);

        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:8'],
        ]);

        $user->update(['password' => Hash::make($validated['new_password'])]);

        ActivityLogger::record($request->user(), 'user.password_reset', "Reset password for {$user->name}.", $user, $user->department_id);

        return $this->respond($request, "Password reset for {$user->name}.");
    }

    /**
     * Approve and publish a pending announcement.
     */
    public function approveAnnouncement(Request $request, Announcement $announcement): JsonResponse|RedirectResponse
    {
        $this->authorize('approve', $announcement);

        $actor = $request->user();
        $announcement->update([
            'approval_status' => 'approved',
            'status' => 'published',
            'approved_by' => $actor->id,
            'approved_at' => now(),
            'published_at' => $announcement->published_at ?? now(),
        ]);

        ActivityLogger::record($actor, 'announcement.approved', "Approved and published announcement \"{$announcement->title}\".", $announcement, $announcement->department_id);

        $announcement->author?->notify(new TeamBoardNotification(
            title: 'Announcement Approved',
            message: "Your announcement \"{$announcement->title}\" is now published.",
            category: 'success',
            url: route('announcements.show', $announcement),
            actorName: $actor->name,
        ));

        return $this->respond($request, "Announcement \"{$announcement->title}\" approved and published.");
    }

    /**
     * Reject/decline a pending announcement.
     */
    public function rejectAnnouncement(Request $request, Announcement $announcement): JsonResponse|RedirectResponse
    {
        $this->authorize('approve', $announcement);

        $actor = $request->user();
        $announcement->update([
            'approval_status' => 'rejected',
            'status' => 'archived',
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);

        ActivityLogger::record($actor, 'announcement.rejected', "Declined announcement \"{$announcement->title}\".", $announcement, $announcement->department_id);

        $announcement->author?->notify(new TeamBoardNotification(
            title: 'Announcement Declined',
            message: "Your announcement \"{$announcement->title}\" was declined by {$actor->name}.",
            category: 'warning',
            url: route('announcements.show', $announcement),
            actorName: $actor->name,
        ));

        return $this->respond($request, "Announcement \"{$announcement->title}\" declined.");
    }

    /**
     * Approve a pending shared document.
     */
    public function approveDocument(Request $request, Document $document): JsonResponse|RedirectResponse
    {
        $this->authorize('approve', $document);

        $actor = $request->user();
        $document->update([
            'approval_status' => 'approved',
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);

        ActivityLogger::record($actor, 'document.approved', "Approved document \"{$document->title}\" for sharing.", $document, $document->department_id);

        $document->uploader?->notify(new TeamBoardNotification(
            title: 'Document Approved',
            message: "Your document \"{$document->title}\" has been approved and shared.",
            category: 'success',
            url: route('documents.index'),
            actorName: $actor->name,
        ));

        return $this->respond($request, "Document \"{$document->title}\" approved for sharing.");
    }

    /**
     * Reject a pending shared document.
     */
    public function rejectDocument(Request $request, Document $document): JsonResponse|RedirectResponse
    {
        $this->authorize('approve', $document);

        $actor = $request->user();
        $document->update([
            'approval_status' => 'rejected',
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);

        ActivityLogger::record($actor, 'document.rejected', "Declined document \"{$document->title}\".", $document, $document->department_id);

        return $this->respond($request, "Document \"{$document->title}\" declined.");
    }

    /**
     * Update Super Administrator system settings (Super Admin only).
     */
    public function updateSettings(Request $request): JsonResponse|RedirectResponse
    {
        $this->authorize('manage-system-settings');

        $validated = $request->validate([
            'organization_name' => ['required', 'string', 'max:160'],
            'require_announcement_approval' => ['nullable', 'boolean'],
            'require_document_approval' => ['nullable', 'boolean'],
            'allow_admin_department_management' => ['nullable', 'boolean'],
            'allow_employee_document_uploads' => ['nullable', 'boolean'],
            'allow_dept_head_org_announcements' => ['nullable', 'boolean'],
        ]);

        SystemSetting::setValue('organization_name', $validated['organization_name']);

        foreach ([
            'require_announcement_approval',
            'require_document_approval',
            'allow_admin_department_management',
            'allow_employee_document_uploads',
            'allow_dept_head_org_announcements',
        ] as $toggleKey) {
            SystemSetting::setValue($toggleKey, $request->boolean($toggleKey) ? '1' : '0');
        }

        ActivityLogger::record(
            $request->user(),
            'system.settings_updated',
            'Updated system configuration and approval workflow policies.'
        );

        return $this->respond($request, 'System settings updated.');
    }

    /**
     * Trigger an immediate database backup (Super Admin only).
     */
    public function runBackup(Request $request): JsonResponse|RedirectResponse
    {
        $this->authorize('manage-system-settings');

        Artisan::call('teamboard:backup', ['--format' => 'json']);
        ActivityLogger::record($request->user(), 'system.backup', 'Triggered manual database backup.');

        return $this->respond($request, 'Database backup created successfully.');
    }

    /**
     * Download a previously generated database backup file (Super Admin only).
     */
    public function downloadBackup(string $filename): BinaryFileResponse
    {
        $this->authorize('manage-system-settings');

        $safeName = basename($filename);
        $fullPath = storage_path('app/private/backups/'.$safeName);

        if ($safeName === '' || ! is_file($fullPath)) {
            abort(404, 'Backup file not found.');
        }

        return response()->download($fullPath, $safeName);
    }

    /**
     * Clear application and compiled view caches (Super Admin only).
     */
    public function clearCache(Request $request): JsonResponse|RedirectResponse
    {
        $this->authorize('manage-system-settings');

        Artisan::call('cache:clear');
        Artisan::call('view:clear');

        ActivityLogger::record($request->user(), 'system.cache_cleared', 'Cleared application and compiled view caches.');

        return $this->respond($request, 'Application and view caches cleared.');
    }

    /**
     * Build the real-time admin snapshot payload.
     *
     * @return array<string, mixed>
     */
    private function buildLiveSnapshot(User $actor): array
    {
        $pendingUsers = User::query()
            ->with('department:id,name,code')
            ->pendingApproval()
            ->latest()
            ->get()
            ->map(fn (User $u): array => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'job_title' => $u->job_title,
                'department' => $u->department?->code ?? 'N/A',
                'created_at' => $u->created_at?->diffForHumans(),
            ])->all();

        $pendingAnnouncements = Announcement::query()
            ->with(['author:id,name', 'department:id,name,code'])
            ->where('approval_status', 'pending')
            ->latest()
            ->get()
            ->map(fn (Announcement $a): array => [
                'id' => $a->id,
                'title' => $a->title,
                'category' => ucfirst($a->category),
                'author' => $a->author?->name ?? 'Staff',
                'department' => $a->department?->code ?? 'Org-Wide',
                'created_at' => $a->created_at?->diffForHumans(),
                'show_url' => route('announcements.show', $a),
            ])->all();

        $pendingDocuments = Document::query()
            ->with(['uploader:id,name', 'department:id,name,code'])
            ->where('approval_status', 'pending')
            ->latest()
            ->get()
            ->map(fn (Document $d): array => [
                'id' => $d->id,
                'title' => $d->title,
                'filename' => $d->original_filename,
                'size' => $d->formattedSize(),
                'uploader' => $d->uploader?->name ?? 'Staff',
                'access_label' => $d->accessLabel(),
                'created_at' => $d->created_at?->diffForHumans(),
                'preview_url' => route('documents.preview', $d),
            ])->all();

        $pendingUsersCount = count($pendingUsers);
        $pendingAnnouncementsCount = count($pendingAnnouncements);
        $pendingDocumentsCount = count($pendingDocuments);
        $pendingRequestsCount = StaffRequest::query()->whereIn('status', ['pending', 'forwarded'])->count();

        $recentDbLogs = ActivityLog::query()
            ->visibleTo($actor)
            ->with('actor:id,name,role')
            ->latest('created_at')
            ->take(15)
            ->get()
            ->map(fn (ActivityLog $log): string => sprintf(
                '[%s] %s (%s): %s',
                $log->created_at?->format('Y-m-d H:i:s') ?? '-',
                $log->actor?->name ?? 'System',
                $log->action,
                $log->description
            ))
            ->all();

        return [
            'timestamp' => now()->format('H:i:s'),
            'counts' => [
                'pending_users' => $pendingUsersCount,
                'pending_announcements' => $pendingAnnouncementsCount,
                'pending_documents' => $pendingDocumentsCount,
                'pending_requests' => $pendingRequestsCount,
                'total_pending' => $pendingUsersCount + $pendingAnnouncementsCount + $pendingDocumentsCount,
                'active_users' => User::query()->active()->count(),
                'total_users' => User::query()->count(),
                'total_departments' => Department::query()->count(),
                'approved_announcements' => Announcement::query()->approved()->count(),
                'approved_documents' => Document::query()->where('approval_status', 'approved')->count(),
                'total_downloads' => (int) Document::query()->sum('download_count'),
            ],
            'pending_users' => $pendingUsers,
            'pending_announcements' => $pendingAnnouncements,
            'pending_documents' => $pendingDocuments,
            'audit_logs' => $recentDbLogs,
            'backups' => $actor->isSuperAdmin() ? $this->listBackupFiles() : [],
        ];
    }

    /**
     * List available local database backup files.
     *
     * @return list<array{name: string, size: string, modified: string, download_url: string}>
     */
    private function listBackupFiles(): array
    {
        $files = Storage::disk('local')->files('backups');
        rsort($files);

        $result = [];
        foreach (array_slice($files, 0, 8) as $relativePath) {
            $name = basename($relativePath);
            $bytes = Storage::disk('local')->size($relativePath);
            $lastMod = Storage::disk('local')->lastModified($relativePath);

            $result[] = [
                'name' => $name,
                'size' => $bytes >= 1024 ? number_format($bytes / 1024, 1).' KB' : $bytes.' B',
                'modified' => date('M d, Y H:i', $lastMod),
                'download_url' => route('admin.system.backup.download', ['filename' => $name]),
            ];
        }

        return $result;
    }

    private function respond(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return response()->json([
                'message' => $message,
                'snapshot' => $this->buildLiveSnapshot($request->user()),
            ]);
        }

        return back()->with('status', $message);
    }

    private function respondError(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return back()->withErrors(['admin' => $message]);
    }
}
