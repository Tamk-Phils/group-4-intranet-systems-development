@extends('layouts.app')

@section('title', 'Employee Directory — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Employee Directory</h1>
        <p class="tb-page-subtitle">Search and filter staff members across institutional departments.</p>
    </div>
    @can('create', \App\Models\User::class)
        <a href="{{ route('employees.create') }}" class="tb-btn tb-btn-primary">+ Add Employee</a>
    @endcan
</div>

<div class="tb-card" style="margin-bottom: 1.25rem;">
    <form method="GET" action="{{ route('employees.index') }}" style="display:flex; gap:0.85rem; flex-wrap:wrap; align-items:end;">
        <div style="flex: 2; min-width: 220px;">
            <label for="q" class="tb-label">Search Name, Employee ID, Email, or Title</label>
            <input id="q" name="q" type="search" value="{{ $search }}" class="tb-input" placeholder="e.g. EMP-0005 or Analyst">
        </div>

        <div style="flex: 1; min-width: 170px;">
            <label for="department_id" class="tb-label">Department</label>
            <select id="department_id" name="department_id" class="tb-select">
                <option value="">All Departments</option>
                @foreach ($departments as $department)
                    <option value="{{ $department->id }}" @selected((string) $selectedDepartment === (string) $department->id)>
                        {{ $department->name }} ({{ $department->code }})
                    </option>
                @endforeach
            </select>
        </div>

        <div style="flex: 1; min-width: 150px;">
            <label for="role" class="tb-label">Role</label>
            <select id="role" name="role" class="tb-select">
                <option value="">All Roles</option>
                @foreach ([\App\Models\User::ROLE_SUPER_ADMIN, \App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_DEPARTMENT_HEAD, \App\Models\User::ROLE_EMPLOYEE] as $roleOption)
                    <option value="{{ $roleOption }}" @selected($selectedRole === $roleOption)>{{ ucwords(str_replace('_', ' ', $roleOption)) }}</option>
                @endforeach
            </select>
        </div>

        <div style="display:flex; gap:0.5rem;">
            <button type="submit" class="tb-btn tb-btn-navy">Filter</button>
            <a href="{{ route('employees.index') }}" class="tb-btn tb-btn-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="tb-card tb-card-flush tb-table-wrap">
    <table class="tb-table">
        <thead>
            <tr>
                <th>Employee</th>
                <th>Department</th>
                <th>Role &amp; Title</th>
                <th>Contact &amp; Office</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($employees as $employee)
                @php
                    $empInitials = collect(preg_split('/\s+/', trim((string) $employee->name)))
                        ->filter()
                        ->take(2)
                        ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
                        ->implode('');
                @endphp
                <tr>
                    <td>
                        <div style="display:flex; align-items:center; gap:0.75rem;">
                            @if ($employee->avatar_path)
                                <img src="{{ route('employees.avatar', $employee) }}" alt="{{ $employee->name }}" class="tb-avatar" style="object-fit:cover;">
                            @else
                                <span class="tb-avatar" aria-hidden="true">{{ $empInitials ?: 'TB' }}</span>
                            @endif
                            <div>
                                <a href="{{ route('employees.show', $employee) }}" style="font-weight:700; color:var(--tb-ink); text-decoration:none;">
                                    {{ $employee->name }}
                                </a>
                                <div class="tb-muted" style="font-size:0.78rem;">
                                    @if ($employee->employee_code)
                                        <code>{{ $employee->employee_code }}</code> &middot;
                                    @endif
                                    {{ $employee->email }}
                                </div>
                            </div>
                        </div>
                    </td>
                    <td>
                        @if ($employee->department)
                            <span class="tb-badge tb-badge-indigo">{{ $employee->department->code }}</span>
                            <span style="font-size:0.86rem; margin-left:0.25rem;">{{ $employee->department->name }}</span>
                        @else
                            <span class="tb-muted">Unassigned</span>
                        @endif
                    </td>
                    <td>
                        <span class="tb-badge {{ $employee->isAdmin() ? 'tb-badge-amber' : ($employee->isDepartmentHead() ? 'tb-badge-indigo' : 'tb-badge-blue') }}">
                            {{ $employee->roleLabel() }}
                        </span>
                        <div style="font-size:0.86rem; margin-top:0.25rem;">{{ $employee->job_title ?? '—' }}</div>
                    </td>
                    <td>
                        <div style="font-size:0.88rem;">{{ $employee->phone ?? '—' }}</div>
                        <div class="tb-muted" style="font-size:0.79rem;">{{ $employee->office_location ?? '' }}</div>
                    </td>
                    <td>
                        @if ($employee->is_active)
                            <span class="tb-badge tb-badge-green"><span class="tb-dot"></span> Active</span>
                        @else
                            <span class="tb-badge tb-badge-red"><span class="tb-dot"></span> Inactive</span>
                        @endif
                    </td>
                    <td>
                        <div style="display:flex; gap:0.4rem;">
                            <a href="{{ route('employees.show', $employee) }}" class="tb-btn tb-btn-secondary tb-btn-sm">View</a>
                            @can('update', $employee)
                                <a href="{{ route('employees.edit', $employee) }}" class="tb-btn tb-btn-secondary tb-btn-sm">Edit</a>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="tb-muted" style="text-align:center; padding:2rem;">No employees matched your filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($employees->hasPages())
    <div style="margin-top: 1rem;">
        {{ $employees->links() }}
    </div>
@endif
@endsection
