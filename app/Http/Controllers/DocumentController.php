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
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    /**
     * Display shared company documents.
     */
    public function index(Request $request): View
    {
        $category = trim((string) $request->query('category', ''));
        $search = trim((string) $request->query('q', ''));
        $user = $request->user();

        $documents = Document::query()
            ->visibleTo($user)
            ->with(['uploader:id,name', 'department:id,name,code'])
            ->when($category !== '', fn (Builder $q): Builder => $q->where('category', $category))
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
            'department_id' => $validated['department_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'],
            'original_filename' => basename((string) $file->getClientOriginalName()),
            'storage_path' => $storagePath,
            'mime_type' => (string) ($file->getMimeType() ?? 'application/octet-stream'),
            'file_size' => (int) $file->getSize(),
            'download_count' => 0,
            'is_public_to_staff' => $request->boolean('is_public_to_staff', true),
        ]);

        Log::channel('teamboard')->info('Document uploaded', [
            'document_id' => $document->id,
            'user_id' => $user->id,
            'filename' => $document->original_filename,
        ]);

        return redirect()->route('documents.index')
            ->with('status', 'Document uploaded successfully.');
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
}
