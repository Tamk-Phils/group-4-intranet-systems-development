<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\StaffRequest;
use App\Models\User;
use App\Notifications\TeamBoardNotification;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffRequestController extends Controller
{
    /**
     * Display requests visible to the authenticated user.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', StaffRequest::class);

        $status = trim((string) $request->query('status', ''));
        $type = trim((string) $request->query('type', ''));
        $user = $request->user();

        $requests = StaffRequest::query()
            ->visibleTo($user)
            ->with(['requester:id,name,role', 'department:id,name,code', 'reviewer:id,name', 'assignee:id,name'])
            ->when($status !== '', fn (Builder $q): Builder => $q->where('status', $status))
            ->when($type !== '', fn (Builder $q): Builder => $q->where('type', $type))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('requests.index', [
            'requests' => $requests,
            'selectedStatus' => $status,
            'selectedType' => $type,
        ]);
    }

    /**
     * Show the form to submit a new staff request.
     */
    public function create(Request $request): View
    {
        $this->authorize('create', StaffRequest::class);

        return view('requests.create', [
            'departments' => Department::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Persist a new staff request and notify the Department Head & Admins.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', StaffRequest::class);

        $validated = $request->validate([
            'type' => ['required', Rule::in(['leave', 'equipment', 'document_access', 'it_support', 'general'])],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'subject' => ['required', 'string', 'min:3', 'max:200'],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        $user = $request->user();
        $departmentId = $validated['department_id'] ?? $user->department_id;
        $department = $departmentId !== null ? Department::query()->find($departmentId) : null;

        $staffRequest = StaffRequest::query()->create([
            'user_id' => $user->id,
            'department_id' => $departmentId,
            'type' => $validated['type'],
            'subject' => $validated['subject'],
            'description' => $validated['description'],
            'status' => 'pending',
            'assigned_to' => $department?->head_user_id,
        ]);

        ActivityLogger::record(
            $user,
            'request.submitted',
            "Submitted request: {$staffRequest->subject}",
            $staffRequest,
            $departmentId,
            ['type' => $staffRequest->type]
        );

        $reviewers = User::query()
            ->active()
            ->where('id', '!=', $user->id)
            ->where(function (Builder $q) use ($department): void {
                $q->whereIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN]);
                if ($department?->head_user_id !== null) {
                    $q->orWhere('id', $department->head_user_id);
                } elseif ($department !== null) {
                    $q->orWhere(fn (Builder $h) => $h->where('role', User::ROLE_DEPARTMENT_HEAD)->where('department_id', $department->id));
                }
            })
            ->get();

        if ($reviewers->isNotEmpty()) {
            Notification::send($reviewers, new TeamBoardNotification(
                title: 'New Staff Request Submitted',
                message: "{$user->name} submitted \"{$staffRequest->subject}\" for review.",
                category: 'request',
                url: route('requests.show', $staffRequest),
                actorName: $user->name,
            ));
        }

        return redirect()->route('requests.show', $staffRequest)
            ->with('status', 'Your request has been submitted for review.');
    }

    /**
     * Display a specific staff request.
     */
    public function show(StaffRequest $staffRequest): View
    {
        $this->authorize('view', $staffRequest);

        $staffRequest->load(['requester:id,name,email,role,department_id', 'department:id,name,code', 'reviewer:id,name,role', 'assignee:id,name,role']);

        $forwardTargets = User::query()
            ->active()
            ->whereIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN])
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        return view('requests.show', [
            'staffRequest' => $staffRequest,
            'forwardTargets' => $forwardTargets,
        ]);
    }

    /**
     * Approve a staff request.
     */
    public function approve(Request $request, StaffRequest $staffRequest): RedirectResponse
    {
        $this->authorize('review', $staffRequest);

        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $actor = $request->user();

        $staffRequest->update([
            'status' => 'approved',
            'reviewed_by' => $actor->id,
            'review_notes' => $validated['review_notes'] ?? null,
            'reviewed_at' => now(),
        ]);

        ActivityLogger::record(
            $actor,
            'request.approved',
            "Approved request #{$staffRequest->id}: {$staffRequest->subject}",
            $staffRequest,
            $staffRequest->department_id
        );

        $staffRequest->requester?->notify(new TeamBoardNotification(
            title: 'Request Approved',
            message: "Your request \"{$staffRequest->subject}\" was approved by {$actor->name}.",
            category: 'success',
            url: route('requests.show', $staffRequest),
            actorName: $actor->name,
        ));

        return back()->with('status', 'Request approved.');
    }

    /**
     * Reject a staff request.
     */
    public function reject(Request $request, StaffRequest $staffRequest): RedirectResponse
    {
        $this->authorize('review', $staffRequest);

        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $actor = $request->user();

        $staffRequest->update([
            'status' => 'rejected',
            'reviewed_by' => $actor->id,
            'review_notes' => $validated['review_notes'] ?? null,
            'reviewed_at' => now(),
        ]);

        ActivityLogger::record(
            $actor,
            'request.rejected',
            "Declined request #{$staffRequest->id}: {$staffRequest->subject}",
            $staffRequest,
            $staffRequest->department_id
        );

        $staffRequest->requester?->notify(new TeamBoardNotification(
            title: 'Request Declined',
            message: "Your request \"{$staffRequest->subject}\" was declined by {$actor->name}.",
            category: 'warning',
            url: route('requests.show', $staffRequest),
            actorName: $actor->name,
        ));

        return back()->with('status', 'Request declined.');
    }

    /**
     * Forward a request to a higher administrator or specific reviewer.
     */
    public function forward(Request $request, StaffRequest $staffRequest): RedirectResponse
    {
        $this->authorize('forward', $staffRequest);

        $validated = $request->validate([
            'assigned_to' => ['required', 'integer', 'exists:users,id'],
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $actor = $request->user();
        $target = User::query()->findOrFail($validated['assigned_to']);

        if (! $target->isAdmin()) {
            return back()->withErrors(['assigned_to' => 'Requests can only be forwarded to an Administrator or Super Administrator.']);
        }

        $staffRequest->update([
            'status' => 'forwarded',
            'assigned_to' => $target->id,
            'reviewed_by' => $actor->id,
            'review_notes' => $validated['review_notes'] ?? null,
            'reviewed_at' => now(),
        ]);

        ActivityLogger::record(
            $actor,
            'request.forwarded',
            "Forwarded request #{$staffRequest->id} to {$target->name}",
            $staffRequest,
            $staffRequest->department_id
        );

        $target->notify(new TeamBoardNotification(
            title: 'Forwarded Staff Request',
            message: "{$actor->name} forwarded \"{$staffRequest->subject}\" to you.",
            category: 'request',
            url: route('requests.show', $staffRequest),
            actorName: $actor->name,
        ));

        $staffRequest->requester?->notify(new TeamBoardNotification(
            title: 'Request Forwarded',
            message: "Your request \"{$staffRequest->subject}\" was forwarded to {$target->name}.",
            category: 'info',
            url: route('requests.show', $staffRequest),
            actorName: $actor->name,
        ));

        return back()->with('status', "Request forwarded to {$target->name}.");
    }
}
