<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentUploadRequest;
use App\Models\Department;
use App\Models\Document;
use App\Services\SupabaseService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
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
        $category = trim((string) $request->query('category', ''));
        $search = trim((string) $request->query('q', ''));
        $departmentId = $request->query('department_id');
        $user = $request->user();

        $documents = Document::query()
            ->visibleTo($user)
            ->with(['uploader:id,name', 'department:id,name,code'])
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
            'selectedCategory' => $category,
            'selectedDepartment' => $departmentId,
            'search' => $search,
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

        [$departmentId, $isPublicToStaff] = $this->resolveVisibility(
            $request->input('access_scope'),
            $validated['department_id'] ?? null,
            $request->boolean('is_public_to_staff', true),
        );

        $extension = $file->getClientOriginalExtension();
        $storedName = Str::uuid()->toString().($extension !== '' ? '.'.$extension : '');
        $storagePath = $file->storeAs('teamboard-documents', $storedName, 'local');

        $supabase->mirrorDocument(
            $storagePath,
            (string) file_get_contents($file->getRealPath()),
            (string) ($file->getMimeType() ?? 'application/octet-stream'),
        );

        $autoApproved = $user->isManagerOrAdmin();

        $document = Document::query()->create([
            'user_id' => $user->id,
            'department_id' => $departmentId,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'],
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

        Log::channel('teamboard')->info('Document uploaded', [
            'document_id' => $document->id,
            'user_id' => $user->id,
            'filename' => $document->original_filename,
            'is_public_to_staff' => $isPublicToStaff,
            'approval_status' => $document->approval_status,
        ]);

        $statusMessage = $autoApproved
            ? 'Document uploaded and published.'
            : 'Document uploaded and awaiting administrator approval before sharing.';

        return redirect()->route('documents.index')
            ->with('status', $statusMessage);
    }

    /**
     * Show the edit form for updating document metadata and access scope.
     */
    public function edit(Request $request, Document $document): View
    {
        $user = $request->user();

        if ($user === null || (! $user->isAdmin() && $user->id !== $document->user_id)) {
            abort(403);
        }

        return view('documents.edit', [
            'document' => $document,
            'departments' => Department::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Update document title, category, description, and access scope.
     */
    public function update(Request $request, Document $document): RedirectResponse
    {
        $user = $request->user();

        if ($user === null || (! $user->isAdmin() && $user->id !== $document->user_id)) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'category' => ['required', Rule::in(['policy', 'handbook', 'template', 'report', 'other'])],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'access_scope' => ['required', Rule::in(['all_staff', 'department_only', 'private'])],
        ]);

        if ($validated['access_scope'] === 'department_only' && blank($validated['department_id'] ?? null)) {
            return back()->withErrors([
                'department_id' => 'Please select a department when restricting access to Department Only.',
            ])->withInput();
        }

        [$departmentId, $isPublicToStaff] = $this->resolveVisibility(
            $validated['access_scope'],
            $validated['department_id'] ?? null,
            true,
        );

        $document->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'],
            'department_id' => $departmentId,
            'is_public_to_staff' => $isPublicToStaff,
        ]);

        return redirect()->route('documents.index')
            ->with('status', 'Document details updated.');
    }

    /**
     * Preview an authorized document inline in the browser when supported.
     */
    public function preview(Request $request, Document $document): StreamedResponse
    {
        $user = $request->user();

        if ($user === null || ! $document->isAccessibleBy($user)) {
            abort(403, 'You do not have permission to preview this document.');
        }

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
        $user = $request->user();

        if ($user === null || ! $document->isAccessibleBy($user)) {
            abort(403, 'You do not have permission to download this document.');
        }

        if (! Storage::disk('local')->exists($document->storage_path)) {
            abort(404, 'Stored document file not found.');
        }

        $document->increment('download_count');

        return Storage::disk('local')->download(
            $document->storage_path,
            $document->original_filename
        );
    }

    /**
     * Delete a shared document (uploader or admin only).
     */
    public function destroy(Request $request, Document $document): RedirectResponse
    {
        $user = $request->user();

        if ($user === null || (! $user->isAdmin() && $user->id !== $document->user_id)) {
            abort(403);
        }

        if (Storage::disk('local')->exists($document->storage_path)) {
            Storage::disk('local')->delete($document->storage_path);
        }

        $document->delete();

        return redirect()->route('documents.index')
            ->with('status', 'Document deleted.');
    }

    /**
     * Resolve department_id and is_public_to_staff from access_scope or legacy checkbox.
     *
     * @return array{0: int|null, 1: bool}
     */
    private function resolveVisibility(?string $accessScope, mixed $departmentId, bool $fallbackPublic): array
    {
        $resolvedDept = filled($departmentId) ? (int) $departmentId : null;

        return match ($accessScope) {
            'all_staff' => [$resolvedDept, true],
            'department_only' => [$resolvedDept, false],
            'private' => [null, false],
            default => [$resolvedDept, $fallbackPublic],
        };
    }
}
