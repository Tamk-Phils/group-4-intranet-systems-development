<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Department;
use App\Models\Document;
use App\Models\User;
use App\Services\SupabaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminController extends Controller
{
    /**
     * Display the full Admin Control Center.
     */
    public function index(SupabaseService $supabase): View
    {
        $snapshot = $this->buildLiveSnapshot();

        $users = User::query()
            ->with('department:id,name,code')
            ->orderByRaw("CASE WHEN approval_status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $departments = Department::query()->withCount('employees')->orderBy('name')->get();

        $supabaseStatus = app()->environment('testing')
            ? ['configured' => $supabase->isConfigured(), 'reachable' => false, 'status_code' => null, 'message' => 'Test environment']
            : $supabase->checkStatus();

        return view('admin.index', [
            'snapshot' => $snapshot,
            'users' => $users,
            'departments' => $departments,
            'supabaseMeta' => $supabase->metadata(),
            'supabaseStatus' => $supabaseStatus,
        ]);
    }

    /**
     * Return live real-time admin metrics, approval queues, backups, and audit logs.
     */
    public function live(): JsonResponse
    {
        return response()->json($this->buildLiveSnapshot());
    }

    /**
     * Approve a pending employee registration.
     */
    public function approveUser(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $user->update([
            'is_active' => true,
            'approval_status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        Log::channel('teamboard')->info('Admin approved staff account', [
            'admin_id' => $request->user()->id,
            'approved_user_id' => $user->id,
            'email' => $user->email,
        ]);

        return $this->respond($request, "Approved {$user->name} ({$user->email}).");
    }

    /**
     * Reject a pending employee registration.
     */
    public function rejectUser(Request $request, User $user): JsonResponse|RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return $this->respondError($request, 'You cannot reject your own administrator account.', 422);
        }

        $user->update([
            'is_active' => false,
            'approval_status' => 'rejected',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        Log::channel('teamboard')->warning('Admin rejected staff account', [
            'admin_id' => $request->user()->id,
            'rejected_user_id' => $user->id,
        ]);

        return $this->respond($request, "Declined {$user->name}'s registration.");
    }

    /**
     * Update a user's intranet role in real time.
     */
    public function updateUserRole(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(['admin', 'manager', 'employee'])],
        ]);

        if ($user->id === $request->user()->id && $validated['role'] !== 'admin') {
            return $this->respondError($request, 'You cannot demote your own active administrator account.', 422);
        }

        $user->update(['role' => $validated['role']]);

        Log::channel('teamboard')->info('Admin changed user role', [
            'admin_id' => $request->user()->id,
            'target_user_id' => $user->id,
            'new_role' => $validated['role'],
        ]);

        return $this->respond($request, "Updated {$user->name}'s role to ".ucfirst($validated['role']).'.');
    }

    /**
     * Activate or suspend a user account in real time.
     */
    public function toggleUserActive(Request $request, User $user): JsonResponse|RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return $this->respondError($request, 'You cannot suspend your own active administrator account.', 422);
        }

        $nextActive = ! $user->is_active;

        $user->update([
            'is_active' => $nextActive,
            'approval_status' => $nextActive ? 'approved' : $user->approval_status,
            'approved_by' => $nextActive ? $request->user()->id : $user->approved_by,
            'approved_at' => $nextActive ? now() : $user->approved_at,
        ]);

        Log::channel('teamboard')->info('Admin toggled user active status', [
            'admin_id' => $request->user()->id,
            'target_user_id' => $user->id,
            'is_active' => $nextActive,
        ]);

        return $this->respond($request, $nextActive ? "Activated {$user->name}." : "Suspended {$user->name}.");
    }

    /**
     * Reset a staff member's password as administrator.
     */
    public function resetUserPassword(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:8'],
        ]);

        $user->update([
            'password' => Hash::make($validated['new_password']),
        ]);

        Log::channel('teamboard')->info('Admin reset staff password', [
            'admin_id' => $request->user()->id,
            'target_user_id' => $user->id,
        ]);

        return $this->respond($request, "Password reset for {$user->name}.");
    }

    /**
     * Approve and publish a pending announcement.
     */
    public function approveAnnouncement(Request $request, Announcement $announcement): JsonResponse|RedirectResponse
    {
        $announcement->update([
            'approval_status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'published_at' => $announcement->published_at ?? now(),
        ]);

        Log::channel('teamboard')->info('Admin approved announcement', [
            'admin_id' => $request->user()->id,
            'announcement_id' => $announcement->id,
        ]);

        return $this->respond($request, "Announcement \"{$announcement->title}\" approved and published.");
    }

    /**
     * Reject a pending announcement.
     */
    public function rejectAnnouncement(Request $request, Announcement $announcement): JsonResponse|RedirectResponse
    {
        $announcement->update([
            'approval_status' => 'rejected',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        Log::channel('teamboard')->warning('Admin rejected announcement', [
            'admin_id' => $request->user()->id,
            'announcement_id' => $announcement->id,
        ]);

        return $this->respond($request, "Announcement \"{$announcement->title}\" declined.");
    }

    /**
     * Approve a pending shared document.
     */
    public function approveDocument(Request $request, Document $document): JsonResponse|RedirectResponse
    {
        $document->update([
            'approval_status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        Log::channel('teamboard')->info('Admin approved document', [
            'admin_id' => $request->user()->id,
            'document_id' => $document->id,
        ]);

        return $this->respond($request, "Document \"{$document->title}\" approved for sharing.");
    }

    /**
     * Reject a pending shared document.
     */
    public function rejectDocument(Request $request, Document $document): JsonResponse|RedirectResponse
    {
        $document->update([
            'approval_status' => 'rejected',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        Log::channel('teamboard')->warning('Admin rejected document', [
            'admin_id' => $request->user()->id,
            'document_id' => $document->id,
        ]);

        return $this->respond($request, "Document \"{$document->title}\" declined.");
    }

    /**
     * Trigger an immediate database backup from the Admin Control Center.
     */
    public function runBackup(Request $request): JsonResponse|RedirectResponse
    {
        Artisan::call('teamboard:backup', ['--format' => 'json']);

        return $this->respond($request, 'Database backup created successfully.');
    }

    /**
     * Download a previously generated database backup file.
     */
    public function downloadBackup(string $filename): BinaryFileResponse
    {
        $safeName = basename($filename);
        $fullPath = storage_path('app/private/backups/'.$safeName);

        if ($safeName === '' || ! is_file($fullPath)) {
            abort(404, 'Backup file not found.');
        }

        return response()->download($fullPath, $safeName);
    }

    /**
     * Clear application and compiled view caches.
     */
    public function clearCache(Request $request): JsonResponse|RedirectResponse
    {
        Artisan::call('cache:clear');
        Artisan::call('view:clear');

        Log::channel('teamboard')->info('Admin cleared application caches', [
            'admin_id' => $request->user()->id,
        ]);

        return $this->respond($request, 'Application and view caches cleared.');
    }

    /**
     * Build the real-time admin snapshot payload.
     *
     * @return array<string, mixed>
     */
    private function buildLiveSnapshot(): array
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
                'department' => $a->department?->code ?? 'All Staff',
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

        return [
            'timestamp' => now()->format('H:i:s'),
            'counts' => [
                'pending_users' => $pendingUsersCount,
                'pending_announcements' => $pendingAnnouncementsCount,
                'pending_documents' => $pendingDocumentsCount,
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
            'audit_logs' => $this->readRecentAuditLogs(),
            'backups' => $this->listBackupFiles(),
        ];
    }

    /**
     * Read the latest audit log lines from the teamboard channel.
     *
     * @return list<string>
     */
    private function readRecentAuditLogs(): array
    {
        $files = glob(storage_path('logs/teamboard-audit*.log')) ?: [];
        rsort($files);

        if ($files === []) {
            return [];
        }

        $lines = @file($files[0], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (! is_array($lines)) {
            return [];
        }

        return array_values(array_reverse(array_slice($lines, -15)));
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
                'snapshot' => $this->buildLiveSnapshot(),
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
