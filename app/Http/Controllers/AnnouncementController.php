<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnnouncementRequest;
use App\Models\Announcement;
use App\Models\AnnouncementComment;
use App\Models\Department;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    /**
     * Display the internal notice board feed.
     */
    public function index(Request $request): View
    {
        $category = trim((string) $request->query('category', ''));
        $search = trim((string) $request->query('q', ''));
        $departmentId = $request->query('department_id');

        $announcements = Announcement::query()
            ->visibleTo($request->user())
            ->with(['author:id,name,role', 'department:id,name,code'])
            ->withCount('comments')
            ->active()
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
            'search' => $search,
        ]);
    }

    /**
     * Show the form for creating a new announcement.
     */
    public function create(): View
    {
        return view('announcements.create', [
            'departments' => Department::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Store a newly posted announcement.
     */
    public function store(AnnouncementRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $autoApproved = $user->isManagerOrAdmin();

        $announcement = Announcement::query()->create([
            'user_id' => $user->id,
            'department_id' => $validated['department_id'] ?? null,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'body' => $validated['body'],
            'is_pinned' => $autoApproved && $request->boolean('is_pinned'),
            'approval_status' => $autoApproved ? 'approved' : 'pending',
            'approved_by' => $autoApproved ? $user->id : null,
            'approved_at' => $autoApproved ? now() : null,
            'published_at' => now(),
            'expires_at' => $validated['expires_at'] ?? null,
        ]);

        Log::channel('teamboard')->info('Announcement submitted', [
            'announcement_id' => $announcement->id,
            'user_id' => $user->id,
            'approval_status' => $announcement->approval_status,
        ]);

        $statusMessage = $autoApproved
            ? 'Announcement published to the notice board.'
            : 'Announcement submitted and is awaiting administrator approval.';

        return redirect()->route('announcements.show', $announcement)
            ->with('status', $statusMessage);
    }

    /**
     * Display a single announcement and its comments.
     */
    public function show(Request $request, Announcement $announcement): View
    {
        $user = $request->user();

        if ($announcement->approval_status !== 'approved' && ! $user->isManagerOrAdmin() && $user->id !== $announcement->user_id) {
            abort(403, 'This announcement is awaiting administrator approval.');
        }

        $announcement->load(['author:id,name,job_title', 'department:id,name,code', 'comments.author:id,name']);

        return view('announcements.show', ['announcement' => $announcement]);
    }

    /**
     * Show the form for editing an announcement.
     */
    public function edit(Request $request, Announcement $announcement): View
    {
        $user = $request->user();

        if ($user === null || (! $user->isManagerOrAdmin() && $user->id !== $announcement->user_id)) {
            abort(403);
        }

        return view('announcements.edit', [
            'announcement' => $announcement,
            'departments' => Department::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Update an existing announcement.
     */
    public function update(AnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $user = $request->user();

        if ($user === null || (! $user->isManagerOrAdmin() && $user->id !== $announcement->user_id)) {
            abort(403);
        }

        $validated = $request->validated();

        $announcement->update([
            'department_id' => $validated['department_id'] ?? null,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'body' => $validated['body'],
            'is_pinned' => $user->isManagerOrAdmin() ? $request->boolean('is_pinned') : $announcement->is_pinned,
            'expires_at' => $validated['expires_at'] ?? null,
        ]);

        return redirect()->route('announcements.show', $announcement)
            ->with('status', 'Announcement updated.');
    }

    /**
     * Delete an announcement.
     */
    public function destroy(Request $request, Announcement $announcement): RedirectResponse
    {
        $user = $request->user();

        if ($user === null || (! $user->isManagerOrAdmin() && $user->id !== $announcement->user_id)) {
            abort(403);
        }

        $announcement->delete();

        return redirect()->route('announcements.index')
            ->with('status', 'Announcement deleted.');
    }

    /**
     * Store a comment on an announcement (supports both form POST and AJAX fetch with X-CSRF-TOKEN).
     */
    public function storeComment(Request $request, Announcement $announcement): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:1000'],
        ]);

        $comment = $announcement->comments()->create([
            'user_id' => $request->user()->id,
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
     * Toggle the pinned status of an announcement (Managers & Admins only).
     */
    public function togglePin(Request $request, Announcement $announcement): RedirectResponse
    {
        if (! $request->user()?->isManagerOrAdmin()) {
            abort(403);
        }

        $announcement->update(['is_pinned' => ! $announcement->is_pinned]);

        return back()->with('status', $announcement->is_pinned ? 'Announcement pinned to top.' : 'Announcement unpinned.');
    }

    /**
     * Delete a comment (author or Manager/Admin only).
     */
    public function destroyComment(Request $request, Announcement $announcement, AnnouncementComment $comment): RedirectResponse
    {
        if ($comment->announcement_id !== $announcement->id) {
            abort(404);
        }

        $user = $request->user();

        if ($user === null || (! $user->isManagerOrAdmin() && $user->id !== $comment->user_id)) {
            abort(403);
        }

        $comment->delete();

        return redirect()->route('announcements.show', $announcement)
            ->with('status', 'Comment removed.');
    }
}
