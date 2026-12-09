<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    /**
     * Display all departments with employee counts and assigned heads.
     */
    public function index(): View
    {
        $this->authorize('viewAny', Department::class);

        $departments = Department::query()
            ->with('headUser:id,name,email')
            ->withCount('employees')
            ->orderBy('name')
            ->get();

        return view('departments.index', [
            'departments' => $departments,
            'headCandidates' => User::query()->active()->whereIn('role', [
                User::ROLE_DEPARTMENT_HEAD,
                User::ROLE_ADMIN,
                User::ROLE_SUPER_ADMIN,
            ])->orderBy('name')->get(['id', 'name', 'role']),
        ]);
    }

    /**
     * Store a newly created department.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Department::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('departments', 'name')],
            'code' => ['required', 'string', 'max:20', Rule::unique('departments', 'code')],
            'description' => ['nullable', 'string', 'max:500'],
            'head_name' => ['nullable', 'string', 'max:120'],
            'head_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $actor = $request->user();
        $headUserId = ($actor->can('assignHead', Department::class) && filled($validated['head_user_id'] ?? null))
            ? (int) $validated['head_user_id']
            : null;
        $headUser = $headUserId !== null ? User::query()->find($headUserId) : null;

        $department = Department::query()->create([
            'name' => $validated['name'],
            'code' => strtoupper($validated['code']),
            'description' => $validated['description'] ?? null,
            'head_user_id' => $headUserId,
            'head_name' => $headUser?->name ?? ($validated['head_name'] ?? null),
        ]);

        ActivityLogger::record(
            $actor,
            'department.created',
            "Created department {$department->name} ({$department->code}).",
            $department,
            $department->id
        );

        return redirect()->route('departments.index')
            ->with('status', 'Department created.');
    }

    /**
     * Show the edit form for a department.
     */
    public function edit(Department $department): View
    {
        $this->authorize('update', $department);

        return view('departments.edit', [
            'department' => $department,
            'headCandidates' => User::query()->active()->whereIn('role', [
                User::ROLE_DEPARTMENT_HEAD,
                User::ROLE_ADMIN,
                User::ROLE_SUPER_ADMIN,
            ])->orderBy('name')->get(['id', 'name', 'role']),
        ]);
    }

    /**
     * Update an existing department.
     */
    public function update(Request $request, Department $department): RedirectResponse
    {
        $this->authorize('update', $department);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('departments', 'name')->ignore($department->id)],
            'code' => ['required', 'string', 'max:20', Rule::unique('departments', 'code')->ignore($department->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'head_name' => ['nullable', 'string', 'max:120'],
            'head_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $actor = $request->user();
        $payload = [
            'name' => $validated['name'],
            'code' => strtoupper($validated['code']),
            'description' => $validated['description'] ?? null,
            'head_name' => $validated['head_name'] ?? $department->head_name,
        ];

        if ($actor->can('assignHead', Department::class) && $request->has('head_user_id')) {
            $headUser = filled($validated['head_user_id'] ?? null)
                ? User::query()->find((int) $validated['head_user_id'])
                : null;
            $payload['head_user_id'] = $headUser?->id;
            if ($headUser !== null) {
                $payload['head_name'] = $headUser->name;
                if ($headUser->department_id === null) {
                    $headUser->update(['department_id' => $department->id]);
                }
            }
        }

        $department->update($payload);

        ActivityLogger::record(
            $actor,
            'department.updated',
            "Updated department {$department->name} ({$department->code}).",
            $department,
            $department->id
        );

        return redirect()->route('departments.index')
            ->with('status', 'Department updated.');
    }

    /**
     * Remove a department (Super Admin only via DepartmentPolicy).
     */
    public function destroy(Request $request, Department $department): RedirectResponse
    {
        $this->authorize('delete', $department);

        $name = $department->name;
        ActivityLogger::record(
            $request->user(),
            'department.deleted',
            "Deleted department {$name}.",
            $department,
            $department->id
        );

        $department->delete();

        return redirect()->route('departments.index')
            ->with('status', 'Department removed.');
    }
}
