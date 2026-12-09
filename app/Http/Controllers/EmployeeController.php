<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeStoreRequest;
use App\Http\Requests\EmployeeUpdateRequest;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    /**
     * Display the employee directory with search and department filters.
     */
    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('q', ''));
        $departmentId = $request->query('department_id');
        $role = trim((string) $request->query('role', ''));

        $employees = User::query()
            ->with('department')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = '%'.mb_strtolower($search).'%';
                $query->where(function (Builder $sub) use ($pattern): void {
                    $sub->whereRaw('LOWER(name) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(COALESCE(job_title, \'\')) LIKE ?', [$pattern]);
                });
            })
            ->when(filled($departmentId), function (Builder $query) use ($departmentId): void {
                $query->where('department_id', (int) $departmentId);
            })
            ->when($role !== '', function (Builder $query) use ($role): void {
                $query->where('role', $role);
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        if ($request->wantsJson()) {
            return response()->json($employees);
        }

        return view('employees.index', [
            'employees' => $employees,
            'departments' => Department::query()->orderBy('name')->get(),
            'search' => $search,
            'selectedDepartment' => $departmentId,
            'selectedRole' => $role,
        ]);
    }

    /**
     * Show the form for adding a new employee (Admin only).
     */
    public function create(Request $request): View
    {
        if (! $request->user()?->isAdmin()) {
            abort(403);
        }

        return view('employees.create', [
            'departments' => Department::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Store a newly created employee record.
     */
    public function store(EmployeeStoreRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $employee = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'department_id' => $validated['department_id'] ?? null,
            'job_title' => $validated['job_title'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'office_location' => $validated['office_location'] ?? null,
            'bio' => $validated['bio'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'approval_status' => 'approved',
            'approved_by' => $request->user()?->id,
            'approved_at' => now(),
        ]);

        Log::channel('teamboard')->info('Employee profile created by admin', [
            'admin_id' => $request->user()?->id,
            'employee_id' => $employee->id,
        ]);

        return redirect()->route('employees.show', $employee)
            ->with('status', 'Employee added to directory.');
    }

    /**
     * Display a specific employee profile card.
     */
    public function show(User $employee): View
    {
        $employee->load(['department', 'announcements' => fn ($q) => $q->latest()->take(5)]);

        return view('employees.show', ['employee' => $employee]);
    }

    /**
     * Show the form for editing an employee profile.
     */
    public function edit(Request $request, User $employee): View
    {
        $actor = $request->user();

        if ($actor === null || (! $actor->isAdmin() && $actor->id !== $employee->id)) {
            abort(403);
        }

        return view('employees.edit', [
            'employee' => $employee,
            'departments' => Department::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Update the specified employee profile.
     */
    public function update(EmployeeUpdateRequest $request, User $employee): RedirectResponse
    {
        $validated = $request->validated();

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'job_title' => $validated['job_title'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'office_location' => $validated['office_location'] ?? null,
            'bio' => $validated['bio'] ?? null,
        ];

        if (filled($validated['password'] ?? null)) {
            $payload['password'] = Hash::make($validated['password']);
        }

        if ($request->user()?->isAdmin()) {
            if (array_key_exists('role', $validated)) {
                $payload['role'] = $validated['role'];
            }
            if (array_key_exists('department_id', $validated)) {
                $payload['department_id'] = $validated['department_id'];
            }
            if ($request->has('is_active')) {
                $payload['is_active'] = $request->boolean('is_active');
            }
        }

        $employee->update($payload);

        return redirect()->route('employees.show', $employee)
            ->with('status', 'Employee profile updated.');
    }

    /**
     * Remove an employee record (Admin only, cannot delete self).
     */
    public function destroy(Request $request, User $employee): RedirectResponse
    {
        $actor = $request->user();

        if ($actor === null || ! $actor->isAdmin()) {
            abort(403);
        }

        if ($actor->id === $employee->id) {
            return back()->withErrors(['employee' => 'You cannot delete your own active administrator account.']);
        }

        $employee->delete();

        return redirect()->route('employees.index')
            ->with('status', 'Employee removed from directory.');
    }
}
