<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeStoreRequest;
use App\Http\Requests\EmployeeUpdateRequest;
use App\Models\Department;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeController extends Controller
{
    /**
     * Display the employee directory with search, department, and role filters.
     */
    public function index(Request $request): View|JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $search = trim((string) $request->query('q', ''));
        $departmentId = $request->query('department_id');
        $role = trim((string) $request->query('role', ''));

        $employees = User::query()
            ->with(['department:id,name,code', 'manager:id,name'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = '%'.mb_strtolower($search).'%';
                $query->where(function (Builder $sub) use ($pattern): void {
                    $sub->whereRaw('LOWER(name) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(COALESCE(employee_code, \'\')) LIKE ?', [$pattern])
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
     * Show the form for adding a new employee or admin account.
     */
    public function create(Request $request): View
    {
        $this->authorize('create', User::class);

        $actor = $request->user();

        return view('employees.create', [
            'departments' => Department::query()->orderBy('name')->get(),
            'managers' => User::query()->active()->whereIn('role', [
                User::ROLE_SUPER_ADMIN,
                User::ROLE_ADMIN,
                User::ROLE_DEPARTMENT_HEAD,
            ])->orderBy('name')->get(['id', 'name', 'role']),
            'allowedRoles' => $actor->isSuperAdmin()
                ? [User::ROLE_EMPLOYEE, User::ROLE_DEPARTMENT_HEAD, User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN]
                : [User::ROLE_EMPLOYEE, User::ROLE_DEPARTMENT_HEAD],
        ]);
    }

    /**
     * Store a newly created employee record.
     */
    public function store(EmployeeStoreRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $actor = $request->user();

        $avatarPath = null;
        if ($request->hasFile('avatar')) {
            $ext = $request->file('avatar')->getClientOriginalExtension();
            $avatarPath = $request->file('avatar')->storeAs('teamboard-avatars', Str::uuid()->toString().'.'.$ext, 'local');
        }

        $employee = User::query()->create([
            'employee_code' => $validated['employee_code'] ?? 'EMP-'.str_pad((string) (User::query()->max('id') + 1001), 4, '0', STR_PAD_LEFT),
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'department_id' => $validated['department_id'] ?? null,
            'manager_id' => $validated['manager_id'] ?? null,
            'job_title' => $validated['job_title'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'office_location' => $validated['office_location'] ?? null,
            'hired_at' => $validated['hired_at'] ?? now()->toDateString(),
            'bio' => $validated['bio'] ?? null,
            'avatar_path' => $avatarPath,
            'is_active' => $request->boolean('is_active', true),
            'approval_status' => 'approved',
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);

        ActivityLogger::record(
            $actor,
            'user.created',
            "Created account for {$employee->name} ({$employee->role}).",
            $employee,
            $employee->department_id
        );

        return redirect()->route('employees.show', $employee)
            ->with('status', 'Employee account created and activated.');
    }

    /**
     * Display a specific employee profile card.
     */
    public function show(Request $request, User $employee): View
    {
        $this->authorize('view', $employee);

        $viewer = $request->user();
        $employee->load([
            'department:id,name,code',
            'manager:id,name,job_title',
            'announcements' => fn ($q) => $q->visibleTo($viewer)->latest()->take(5),
        ]);

        return view('employees.show', ['employee' => $employee]);
    }

    /**
     * Serve an employee's profile photograph safely.
     */
    public function avatar(User $employee): StreamedResponse
    {
        $this->authorize('view', $employee);

        if (blank($employee->avatar_path) || ! Storage::disk('local')->exists($employee->avatar_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($employee->avatar_path);
    }

    /**
     * Show the form for editing an employee profile.
     */
    public function edit(Request $request, User $employee): View
    {
        $this->authorize('update', $employee);

        $actor = $request->user();

        return view('employees.edit', [
            'employee' => $employee,
            'departments' => Department::query()->orderBy('name')->get(),
            'managers' => User::query()->active()->where('id', '!=', $employee->id)->orderBy('name')->get(['id', 'name', 'role']),
            'allowedRoles' => $actor->isSuperAdmin()
                ? [User::ROLE_EMPLOYEE, User::ROLE_DEPARTMENT_HEAD, User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN]
                : [User::ROLE_EMPLOYEE, User::ROLE_DEPARTMENT_HEAD],
        ]);
    }

    /**
     * Update the specified employee profile respecting field-level permissions.
     */
    public function update(EmployeeUpdateRequest $request, User $employee): RedirectResponse
    {
        $validated = $request->validated();
        $actor = $request->user();

        $payload = [
            'phone' => $validated['phone'] ?? null,
            'office_location' => $validated['office_location'] ?? null,
            'bio' => $validated['bio'] ?? null,
        ];

        if ($request->hasFile('avatar')) {
            if (filled($employee->avatar_path) && Storage::disk('local')->exists($employee->avatar_path)) {
                Storage::disk('local')->delete($employee->avatar_path);
            }
            $ext = $request->file('avatar')->getClientOriginalExtension();
            $payload['avatar_path'] = $request->file('avatar')->storeAs('teamboard-avatars', Str::uuid()->toString().'.'.$ext, 'local');
        }

        if ($actor->isManagerOrAdmin()) {
            $payload['name'] = $validated['name'];
            $payload['email'] = $validated['email'];
            $payload['job_title'] = $validated['job_title'] ?? null;
        } elseif (array_key_exists('name', $validated)) {
            $payload['name'] = $validated['name'];
        }

        if (filled($validated['password'] ?? null)) {
            $payload['password'] = Hash::make($validated['password']);
        }

        if ($actor->isAdmin()) {
            if (array_key_exists('employee_code', $validated) && filled($validated['employee_code'])) {
                $payload['employee_code'] = $validated['employee_code'];
            }
            if (array_key_exists('department_id', $validated)) {
                $payload['department_id'] = $validated['department_id'];
            }
            if (array_key_exists('manager_id', $validated)) {
                $payload['manager_id'] = $validated['manager_id'];
            }
            if (array_key_exists('hired_at', $validated)) {
                $payload['hired_at'] = $validated['hired_at'];
            }
            if (array_key_exists('role', $validated) && $actor->can('assignRole', [$employee, $validated['role']])) {
                $payload['role'] = $validated['role'];
            }
            if ($request->has('is_active') && $actor->can('manageStatus', $employee)) {
                $payload['is_active'] = $request->boolean('is_active');
            }
        }

        $employee->update($payload);

        ActivityLogger::record(
            $actor,
            'user.updated',
            "Updated profile for {$employee->name}.",
            $employee,
            $employee->department_id
        );

        return redirect()->route('employees.show', $employee)
            ->with('status', 'Employee profile updated.');
    }

    /**
     * Remove an employee record (authorized via UserPolicy).
     */
    public function destroy(Request $request, User $employee): RedirectResponse
    {
        $this->authorize('delete', $employee);

        $name = $employee->name;
        $departmentId = $employee->department_id;

        if (filled($employee->avatar_path) && Storage::disk('local')->exists($employee->avatar_path)) {
            Storage::disk('local')->delete($employee->avatar_path);
        }

        ActivityLogger::record(
            $request->user(),
            'user.deleted',
            "Deleted account for {$name}.",
            $employee,
            $departmentId
        );

        $employee->delete();

        return redirect()->route('employees.index')
            ->with('status', 'Employee removed from directory.');
    }
}
