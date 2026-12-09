<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnnouncementRequest;
use App\Models\Announcement;
use App\Models\AnnouncementComment;
use App\Models\Department;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\TeamBoardNotification;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnnouncementController extends Controller
{
    /**
     * Display the internal notice board feed scoped to the user's visibility rules.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Announcement::class);

        $category = trim((string) $request->query('category', ''));
        $search = trim((string) $request->query('q', ''));
        $departmentId = $request->query('department_id');
        $statusFilter = trim((string) $request->query('status', ''));

        $announcements = Announcement::query()
            ->visibleTo($request->user())
            ->with(['author:id,name,role', 'department:id,name,code'])
            ->withCount('comments')
            ->when($statusFilter === 'archived', fn (Builder $q): Builder => $q->where('status', 'archived'), fn (Builder $q): Builder => $q->active())
            ->when($statusFilter !== '' && $statusFilter !== 'archived', fn (Builder $q): Builder => $q->where('status', $statusFilter))
            ->when($category !== '', fn (Builder $q): Builder => $q->where('category', $category))
            ->when(filled($departmentId), fn (Builder $q): Builder => $q->where('department_id', (int) $departmentId))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $pattern = '%'.mb_strtolower($search).'%';
                $q->where(function (Builder $sub) use ($pattern): void {
                    $sub->whereRaw('LOWER(title) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(body) LIKE ?', [$pattern]);
                });
            })
            ->pinnedFirst()
            ->paginate(10)
            ->withQueryString();

        return view('announcements.index', [
            'announcements' => $announcements,
            'departments' => Department::query()->orderBy('name')->get(),
            'selectedCategory' => $category,
            'selectedDepartment' => $departmentId,
            'selectedStatus' => $statusFilter,
            'search' => $search,
        ]);
    }

    /**
     * Show the form for creating a new announcement.
     */
    public function create(Request $request): View
    {
        $this->authorize('create', Announcement::class);

        $user = $request->user();
        $departments = $user->isAdmin()
            ? Department::query()->orderBy('name')->get()
            : Department::query()->whereIn('id', $user->managedDepartmentIds())->orderBy('name')->get();

        return view('announcements.create', [
            'departments' => $departments,
            'staffUsers' => User::query()->active()->orderBy('name')->get(['id', 'name', 'department_id']),
            'canPublishOrg' => $user->isAdmin() || SystemSetting::isEnabled('allow_dept_head_org_announcements', false),
        ]);
    }

    /**
     * Store a newly posted announcement according to RBAC visibility and approval rules.
     */
    public function store(AnnouncementRequest $request): RedirectResponse
    {
        $this->authorize('create', Announcement::class);

        $validated = $request->validated();
        $user = $request->user();

        $visibility = $validated['visibility'] ?? (filled($validated['department_id'] ?? null) ? 'department' : 'organization');
        $departmentId = $visibility === 'department' ? ($validated['department_id'] ?? $user->department_id) : null;

        if (! $user->can('publishWithVisibility', [Announcement::class, $visibility, $departmentId ? (int) $departmentId : null])) {
            abort(403, 'You are not authorized to publish announcements with that visibility scope.');
        }

        $requestedStatus = $validated['status'] ?? 'published';
        $requiresApproval = ! $user->isAdmin() && SystemSetting::isEnabled('require_announcement_approval', true);

        if ($requestedStatus === 'draft') {
            $status = 'draft';
            $approvalStatus = $user->isAdmin() ? 'approved' : 'pending';
        } elseif ($requiresApproval) {
            $status = 'pending';
            $approvalStatus = 'pending';
        } else {
            $status = 'published';
            $approvalStatus = 'approved';
        }

        [$attachmentPath, $attachmentName] = $this->handleAttachmentUpload($request);

        $announcement = Announcement::query()->create([
            'user_id' => $user->id,
            'department_id' => $departmentId,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'visibility' => $visibility,
            'status' => $status,
            'body' => $validated['body'],
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'is_pinned' => $user->isAdmin() && $request->boolean('is_pinned'),
            'approval_status' => $approvalStatus,
            'approved_by' => $approvalStatus === 'approved' ? $user->id : null,
            'approved_at' => $approvalStatus === 'approved' ? now() : null,
            'published_at' => $status === 'published' ? now() : null,
            'expires_at' => $validated['expires_at'] ?? null,
        ]);

        if ($visibility === 'private') {
            $recipientIds = array_values(array_unique(array_merge($validated['recipient_ids'] ?? [], [$user->id])));
            $announcement->recipients()->sync($recipientIds);
        }

        ActivityLogger::record(
            $user,
            'announcement.created',
            "Created announcement \"{$announcement->title}\" ({$announcement->visibility}, {$announcement->status}).",
            $announcement,
            $announcement->department_id
        );

        if ($status === 'published' && $approvalStatus === 'approved') {
            $this->notifyRecipients($announcement, $user);
        } elseif ($status === 'pending') {
            $this->notifyAdminsOfPending($announcement, $user);
        }

        $statusMessage = match ($status) {
            'draft' => 'Announcement saved as draft.',
            'pending' => 'Announcement submitted and is awaiting administrator approval.',
            default => 'Announcement published.',
        };

        return redirect()->route('announcements.show', $announcement)
            ->with('status', $statusMessage);
    }

    /**
     * Display a single announcement and its comments.
     */
    public function show(Request $request, Announcement $announcement): View
    {
        $this->authorize('view', $announcement);

        $announcement->load([
            'author:id,name,role,job_title',
            'department:id,name,code',
            'recipients:id,name',
            'comments.author:id,name,role',
        ]);

        return view('announcements.show', ['announcement' => $announcement]);
    }

    /**
     * Show the form for editing an announcement.
     */
    public function edit(Request $request, Announcement $announcement): View
    {
        $this->authorize('update', $announcement);

        $user = $request->user();
        $departments = $user->isAdmin()
            ? Department::query()->orderBy('name')->get()
            : Department::query()->whereIn('id', $user->managedDepartmentIds())->orderBy('name')->get();

        return view('announcements.edit', [
            'announcement' => $announcement->load('recipients:id'),
            'departments' => $departments,
            'staffUsers' => User::query()->active()->orderBy('name')->get(['id', 'name', 'department_id']),
            'canPublishOrg' => $user->isAdmin() || SystemSetting::isEnabled('allow_dept_head_org_announcements', false),
        ]);
    }

    /**
     * Update an existing announcement.
     */
    public function update(AnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $this->authorize('update', $announcement);

        $validated = $request->validated();
        $user = $request->user();

        $visibility = $validated['visibility'] ?? $announcement->visibility;
        $departmentId = $visibility === 'department' ? ($validated['department_id'] ?? $announcement->department_id) : null;

        if (! $user->can('publishWithVisibility', [Announcement::class, $visibility, $departmentId ? (int) $departmentId : null])) {
            abort(403, 'You are not authorized to set this visibility scope.');
        }

        $requestedStatus = $validated['status'] ?? $announcement->status;
        $status = $requestedStatus;
        $approvalStatus = $announcement->approval_status;

        if ($requestedStatus === 'published' && ! $user->isAdmin() && SystemSetting::isEnabled('require_announcement_approval', true) && $announcement->approval_status !== 'approved') {
            $status = 'pending';
            $approvalStatus = 'pending';
        } elseif ($requestedStatus === 'published' && $user->isAdmin()) {
            $approvalStatus = 'approved';
        }

        [$attachmentPath, $attachmentName] = $this->handleAttachmentUpload($request);

        $announcement->update([
            'department_id' => $departmentId,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'visibility' => $visibility,
            'status' => $status,
            'body' => $validated['body'],
            'attachment_path' => $attachmentPath ?? $announcement->attachment_path,
            'attachment_name' => $attachmentName ?? $announcement->attachment_name,
            'is_pinned' => $user->can('pin', $announcement) ? $request->boolean('is_pinned') : $announcement->is_pinned,
            'approval_status' => $approvalStatus,
            'published_at' => $status === 'published' ? ($announcement->published_at ?? now()) : $announcement->published_at,
            'expires_at' => $validated['expires_at'] ?? null,
        ]);

        if ($visibility === 'private') {
            $recipientIds = array_values(array_unique(array_merge($validated['recipient_ids'] ?? [], [$announcement->user_id])));
            $announcement->recipients()->sync($recipientIds);
        } else {
            $announcement->recipients()->detach();
        }

        ActivityLogger::record(
            $user,
            'announcement.updated',
            "Updated announcement \"{$announcement->title}\" ({$announcement->status}).",
            $announcement,
            $announcement->department_id
        );

        return redirect()->route('announcements.show', $announcement)
            ->with('status', 'Announcement updated.');
    }

    /**
     * Archive an announcement without deleting its audit trail.
     */
    public function archive(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->authorize('update', $announcement);

        $announcement->update(['status' => 'archived']);

        ActivityLogger::record(
            $request->user(),
            'announcement.archived',
            "Archived announcement \"{$announcement->title}\".",
            $announcement,
            $announcement->department_id
        );

        return redirect()->route('announcements.index')
            ->with('status', 'Announcement archived.');
    }

    /**
     * Download an announcement attachment if authorized to view the announcement.
     */
    public function downloadAttachment(Announcement $announcement): StreamedResponse
    {
        $this->authorize('view', $announcement);

        if (blank($announcement->attachment_path) || ! Storage::disk('local')->exists($announcement->attachment_path)) {
            abort(404, 'Attachment not found.');
        }

        return Storage::disk('local')->download(
            $announcement->attachment_path,
            $announcement->attachment_name ?? basename($announcement->attachment_path)
        );
    }

    /**
     * Delete an announcement.
     */
    public function destroy(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->authorize('delete', $announcement);

        $title = $announcement->title;
        $departmentId = $announcement->department_id;

        if (filled($announcement->attachment_path) && Storage::disk('local')->exists($announcement->attachment_path)) {
            Storage::disk('local')->delete($announcement->attachment_path);
        }

        ActivityLogger::record(
            $request->user(),
            'announcement.deleted',
            "Deleted announcement \"{$title}\".",
            $announcement,
            $departmentId
        );

        $announcement->delete();

        return redirect()->route('announcements.index')
            ->with('status', 'Announcement deleted.');
    }

    /**
     * Store a comment on an announcement (only for users authorized to view the announcement).
     */
    public function storeComment(Request $request, Announcement $announcement): RedirectResponse|JsonResponse
    {
        $this->authorize('view', $announcement);

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:1000'],
        ]);

        $user = $request->user();

        $comment = $announcement->comments()->create([
            'user_id' => $user->id,
            'body' => $validated['body'],
        ]);

        $comment->load('author:id,name');

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Comment added.',
                'comment' => [
                    'id' => $comment->id,
                    'body' => $comment->body,
                    'author' => $comment->author?->name,
                    'created_at' => $comment->created_at?->diffForHumans(),
                ],
            ], 201);
        }

        return redirect()->route('announcements.show', $announcement)
            ->with('status', 'Comment posted.');
    }

    /**
     * Toggle the pinned status of an announcement.
     */
    public function togglePin(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->authorize('pin', $announcement);

        $announcement->update(['is_pinned' => ! $announcement->is_pinned]);

        ActivityLogger::record(
            $request->user(),
            'announcement.pin_toggled',
            ($announcement->is_pinned ? 'Pinned' : 'Unpinned')." announcement \"{$announcement->title}\".",
            $announcement,
            $announcement->department_id
        );

        return back()->with('status', $announcement->is_pinned ? 'Announcement pinned to top.' : 'Announcement unpinned.');
    }

    /**
     * Delete a comment (author or Admin/Dept Head within scope).
     */
    public function destroyComment(Request $request, Announcement $announcement, AnnouncementComment $comment): RedirectResponse
    {
        if ($comment->announcement_id !== $announcement->id) {
            abort(404);
        }

        $user = $request->user();
        $canModerate = $user->isAdmin() || ($user->isDepartmentHead() && $user->managesDepartment($announcement->department_id));

        if ($user->id !== $comment->user_id && ! $canModerate) {
            abort(403);
        }

        $comment->delete();

        return redirect()->route('announcements.show', $announcement)
            ->with('status', 'Comment removed.');
    }

    /**
     * Store optional announcement attachment securely on the private local disk.
     *
     * @return array{0: string|null, 1: string|null}
     */
    private function handleAttachmentUpload(AnnouncementRequest $request): array
    {
        if (! $request->hasFile('attachment')) {
            return [null, null];
        }

        $file = $request->file('attachment');
        $ext = $file->getClientOriginalExtension();
        $storedName = Str::uuid()->toString().($ext !== '' ? '.'.$ext : '');
        $path = $file->storeAs('teamboard-attachments', $storedName, 'local');

        return [$path, basename((string) $file->getClientOriginalName())];
    }

    /**
     * Notify authorized audience members when an announcement is published.
     */
    private function notifyRecipients(Announcement $announcement, User $actor): void
    {
        $query = User::query()->active()->where('id', '!=', $actor->id);

        if ($announcement->visibility === 'department' && $announcement->department_id !== null) {
            $query->where('department_id', $announcement->department_id);
        } elseif ($announcement->visibility === 'private') {
            $recipientIds = $announcement->recipients()->pluck('users.id')->all();
            $query->whereIn('id', $recipientIds);
        }

        $users = $query->get();
        if ($users->isNotEmpty()) {
            Notification::send($users, new TeamBoardNotification(
                title: 'New Announcement: '.$announcement->title,
                message: Str::limit($announcement->body, 110),
                category: 'announcement',
                url: route('announcements.show', $announcement),
                actorName: $actor->name,
            ));
        }
    }

    /**
     * Notify Admins when a Department Head submits an announcement requiring approval.
     */
    private function notifyAdminsOfPending(Announcement $announcement, User $actor): void
    {
        $admins = User::query()->active()->whereIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN])->get();
        if ($admins->isNotEmpty()) {
            Notification::send($admins, new TeamBoardNotification(
                title: 'Announcement Pending Approval',
                message: "{$actor->name} submitted \"{$announcement->title}\" for approval.",
                category: 'approval',
                url: route('admin.index'),
                actorName: $actor->name,
            ));
        }
    }
}
