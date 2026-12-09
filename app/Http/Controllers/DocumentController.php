<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentUploadRequest;
use App\Models\Department;
use App\Models\Document;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\TeamBoardNotification;
use App\Services\ActivityLogger;
use App\Services\SupabaseService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    /**
     * Display shared company documents visible to the authenticated user.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Document::class);

        $category = trim((string) $request->query('category', ''));
        $search = trim((string) $request->query('q', ''));
        $departmentId = $request->query('department_id');
        $user = $request->user();

        $documents = Document::query()
            ->visibleTo($user)
            ->with(['uploader:id,name', 'department:id,name,code', 'allowedUsers:id,name'])
            ->when($category !== '', fn (Builder $q): Builder => $q->where('category', $category))
            ->when(filled($departmentId), fn (Builder $q): Builder => $q->where('department_id', (int) $departmentId))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $pattern = '%'.mb_strtolower($search).'%';
                $q->where(function (Builder $sub) use ($pattern): void {
                    $sub->whereRaw('LOWER(title) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(original_filename) LIKE ?', [$pattern]);
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('documents.index', [
            'documents' => $documents,
            'departments' => Department::query()->orderBy('name')->get(),
            'staffUsers' => User::query()->active()->orderBy('name')->get(['id', 'name', 'department_id']),
            'selectedCategory' => $category,
            'selectedDepartment' => $departmentId,
            'search' => $search,
            'canUpload' => $user->can('create', Document::class),
        ]);
    }

    /**
     * Store an uploaded document securely outside the public webroot.
     */
    public function store(DocumentUploadRequest $request, SupabaseService $supabase): RedirectResponse
    {
        $validated = $request->validated();
        $file = $request->file('file');
        $user = $request->user();

        [$visibility, $departmentId, $isPublicToStaff] = $this->resolveVisibility(
            $request->input('visibility') ?? $request->input('access_scope'),
            $validated['department_id'] ?? null,
            $request->boolean('is_public_to_staff', true),
        );

        // Department heads can upload departmental docs directly; regular employees follow approval setting
        if ($user->isDepartmentHead() && $visibility === 'organization' && ! SystemSetting::isEnabled('allow_dept_head_org_announcements', false)) {
            // Dept head uploading org-wide doc requires approval when enabled
            $autoApproved = ! SystemSetting::isEnabled('require_document_approval', true);
        } elseif ($user->isDepartmentHead() && $visibility === 'department') {
            if (! $user->managesDepartment($departmentId)) {
                abort(403, 'Department Heads can only upload departmental documents for their own department.');
            }
            $autoApproved = true;
        } elseif ($user->isAdmin()) {
            $autoApproved = true;
        } else {
            $autoApproved = ! SystemSetting::isEnabled('require_document_approval', true);
        }

        if ($visibility === 'admins_only' && ! $user->isAdmin()) {
            $visibility = 'selected_users';
        }

        $extension = $file->getClientOriginalExtension();
        $storedName = Str::uuid()->toString().($extension !== '' ? '.'.$extension : '');
        $storagePath = $file->storeAs('teamboard-documents', $storedName, 'local');

        $supabase->mirrorDocument(
            $storagePath,
            (string) file_get_contents($file->getRealPath()),
            (string) ($file->getMimeType() ?? 'application/octet-stream'),
        );

        $document = Document::query()->create([
            'user_id' => $user->id,
            'department_id' => $departmentId,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'],
            'visibility' => $visibility,
            'original_filename' => basename((string) $file->getClientOriginalName()),
            'storage_path' => $storagePath,
            'mime_type' => (string) ($file->getMimeType() ?? 'application/octet-stream'),
            'file_size' => (int) $file->getSize(),
            'download_count' => 0,
            'is_public_to_staff' => $isPublicToStaff,
            'approval_status' => $autoApproved ? 'approved' : 'pending',
            'approved_by' => $autoApproved ? $user->id : null,
            'approved_at' => $autoApproved ? now() : null,
        ]);

        if ($visibility === 'selected_users') {
            $allowedIds = array_values(array_unique(array_merge($validated['allowed_user_ids'] ?? [], [$user->id])));
            $document->allowedUsers()->sync($allowedIds);
        }

        ActivityLogger::record(
            $user,
            'document.uploaded',
            "Uploaded document \"{$document->title}\" ({$document->visibility}).",
            $document,
            $document->department_id,
            ['filename' => $document->original_filename, 'approval_status' => $document->approval_status]
        );

        if ($autoApproved) {
            $this->notifyRecipients($document, $user);
        } else {
            $this->notifyReviewersOfPending($document, $user);
        }

        $statusMessage = $autoApproved
            ? 'Document uploaded and published.'
            : 'Document uploaded and awaiting approval before sharing.';

        return redirect()->route('documents.index')
            ->with('status', $statusMessage);
    }

    /**
     * Show the edit form for updating document metadata and access scope.
     */
    public function edit(Document $document): View
    {
        $this->authorize('update', $document);

        return view('documents.edit', [
            'document' => $document->load('allowedUsers:id'),
            'departments' => Department::query()->orderBy('name')->get(),
            'staffUsers' => User::query()->active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Update document title, category, description, and visibility rules.
     */
    public function update(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('update', $document);

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'category' => ['required', Rule::in(['policy', 'handbook', 'template', 'report', 'other'])],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'visibility' => ['sometimes', Rule::in(['organization', 'department', 'selected_users', 'admins_only'])],
            'access_scope' => ['sometimes', Rule::in(['all_staff', 'department_only', 'selected_users', 'admins_only', 'private'])],
            'allowed_user_ids' => ['nullable', 'array'],
            'allowed_user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $scope = $validated['visibility'] ?? $validated['access_scope'] ?? $document->visibility;

        if (in_array($scope, ['department', 'department_only'], true) && blank($validated['department_id'] ?? null)) {
            return back()->withErrors([
                'department_id' => 'Please select a department when restricting access to Department Only.',
            ])->withInput();
        }

        if ($scope === 'selected_users' && empty($validated['allowed_user_ids'] ?? [])) {
            return back()->withErrors([
                'allowed_user_ids' => 'Please select at least one user when sharing with Selected Users.',
            ])->withInput();
        }

        [$visibility, $departmentId, $isPublicToStaff] = $this->resolveVisibility(
            $scope,
            $validated['department_id'] ?? null,
            true,
        );

        $document->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'],
            'visibility' => $visibility,
            'department_id' => $departmentId,
            'is_public_to_staff' => $isPublicToStaff,
        ]);

        if ($visibility === 'selected_users') {
            $allowedIds = array_values(array_unique(array_merge($validated['allowed_user_ids'] ?? [], [$document->user_id])));
            $document->allowedUsers()->sync($allowedIds);
        } else {
            $document->allowedUsers()->detach();
        }

        ActivityLogger::record(
            $request->user(),
            'document.updated',
            "Updated document \"{$document->title}\" ({$document->visibility}).",
            $document,
            $document->department_id
        );

        return redirect()->route('documents.index')
            ->with('status', 'Document details updated.');
    }

    /**
     * Preview an authorized document inline in the browser when supported.
     */
    public function preview(Document $document): StreamedResponse
    {
        $this->authorize('view', $document);

        if (! Storage::disk('local')->exists($document->storage_path)) {
            abort(404, 'Stored document file not found.');
        }

        return Storage::disk('local')->response(
            $document->storage_path,
            $document->original_filename,
            ['Content-Type' => $document->mime_type],
        );
    }

    /**
     * Download a shared document with authorization and download tracking.
     */
    public function download(Request $request, Document $document): StreamedResponse
    {
        $this->authorize('view', $document);

        if (! Storage::disk('local')->exists($document->storage_path)) {
            abort(404, 'Stored document file not found.');
        }

        $document->increment('download_count');

        ActivityLogger::record(
            $request->user(),
            'document.downloaded',
            "Downloaded document \"{$document->title}\".",
            $document,
            $document->department_id
        );

        return Storage::disk('local')->download(
            $document->storage_path,
            $document->original_filename
        );
    }

    /**
     * Delete a shared document (authorized via DocumentPolicy).
     */
    public function destroy(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('delete', $document);

        $title = $document->title;
        $departmentId = $document->department_id;

        if (Storage::disk('local')->exists($document->storage_path)) {
            Storage::disk('local')->delete($document->storage_path);
        }

        ActivityLogger::record(
            $request->user(),
            'document.deleted',
            "Deleted document \"{$title}\".",
            $document,
            $departmentId
        );

        $document->delete();

        return redirect()->route('documents.index')
            ->with('status', 'Document deleted.');
    }

    /**
     * Map new 4-level visibility options and legacy access_scope values to canonical fields.
     *
     * @return array{0: string, 1: int|null, 2: bool}
     */
    private function resolveVisibility(?string $scope, mixed $departmentId, bool $fallbackPublic): array
    {
        $resolvedDept = filled($departmentId) ? (int) $departmentId : null;

        return match ($scope) {
            'organization', 'all_staff' => ['organization', $resolvedDept, true],
            'department', 'department_only' => ['department', $resolvedDept, false],
            'selected_users' => ['selected_users', $resolvedDept, false],
            'admins_only', 'private' => ['admins_only', null, false],
            default => [$fallbackPublic ? 'organization' : ($resolvedDept ? 'department' : 'admins_only'), $resolvedDept, $fallbackPublic],
        };
    }

    /**
     * Notify authorized recipients when a document is shared.
     */
    private function notifyRecipients(Document $document, User $actor): void
    {
        $query = User::query()->active()->where('id', '!=', $actor->id);

        if ($document->visibility === 'department' && $document->department_id !== null) {
            $query->where('department_id', $document->department_id);
        } elseif ($document->visibility === 'selected_users') {
            $ids = $document->allowedUsers()->pluck('users.id')->all();
            $query->whereIn('id', $ids);
        } elseif ($document->visibility === 'admins_only') {
            $query->whereIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN]);
        }

        $users = $query->get();
        if ($users->isNotEmpty()) {
            Notification::send($users, new TeamBoardNotification(
                title: 'New Document Shared: '.$document->title,
                message: "{$actor->name} shared {$document->original_filename} ({$document->accessLabel()}).",
                category: 'document',
                url: route('documents.index'),
                actorName: $actor->name,
            ));
        }
    }

    /**
     * Notify reviewers when an uploaded document requires approval.
     */
    private function notifyReviewersOfPending(Document $document, User $actor): void
    {
        $admins = User::query()->active()->whereIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN])->get();
        if ($admins->isNotEmpty()) {
            Notification::send($admins, new TeamBoardNotification(
                title: 'Document Pending Approval',
                message: "{$actor->name} uploaded \"{$document->title}\" awaiting approval.",
                category: 'approval',
                url: route('admin.index'),
                actorName: $actor->name,
            ));
        }
    }
}
