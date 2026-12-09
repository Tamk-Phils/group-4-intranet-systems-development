<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    /**
     * Display all departments with employee counts.
     */
    public function index(): View
    {
        $departments = Department::query()
            ->withCount('employees')
            ->orderBy('name')
            ->get();

        return view('departments.index', ['departments' => $departments]);
    }

    /**
     * Store a newly created department (Admin only via route middleware).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('departments', 'name')],
            'code' => ['required', 'string', 'max:20', Rule::unique('departments', 'code')],
            'description' => ['nullable', 'string', 'max:500'],
            'head_name' => ['nullable', 'string', 'max:120'],
        ]);

        Department::query()->create([
            'name' => $validated['name'],
            'code' => strtoupper($validated['code']),
            'description' => $validated['description'] ?? null,
            'head_name' => $validated['head_name'] ?? null,
        ]);

        return redirect()->route('departments.index')
            ->with('status', 'Department created.');
    }

    /**
     * Show the edit form for a department (Admin only).
     */
    public function edit(Department $department): View
    {
        return view('departments.edit', ['department' => $department]);
    }

    /**
     * Update an existing department (Admin only).
     */
    public function update(Request $request, Department $department): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('departments', 'name')->ignore($department->id)],
            'code' => ['required', 'string', 'max:20', Rule::unique('departments', 'code')->ignore($department->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'head_name' => ['nullable', 'string', 'max:120'],
        ]);

        $department->update([
            'name' => $validated['name'],
            'code' => strtoupper($validated['code']),
            'description' => $validated['description'] ?? null,
            'head_name' => $validated['head_name'] ?? null,
        ]);

        return redirect()->route('departments.index')
            ->with('status', 'Department updated.');
    }

    /**
     * Remove a department (Admin only via route middleware).
     */
    public function destroy(Department $department): RedirectResponse
    {
        $department->delete();

        return redirect()->route('departments.index')
            ->with('status', 'Department removed.');
    }
}
