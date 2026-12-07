@extends('layouts.app')

@section('title', 'Employee Directory — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Employee Directory</h1>
        <p class="tb-muted" style="margin:0.25rem 0 0;">Search and filter staff members across departments.</p>
    </div>
    @if (auth()->user()->isAdmin())
        <a href="{{ route('employees.create') }}" class="tb-btn tb-btn-primary">+ Add Employee</a>
    @endif
</div>

<div class="tb-card" style="margin-bottom: 1.25rem;">
    <form method="GET" action="{{ route('employees.index') }}" style="display:flex; gap:0.75rem; flex-wrap:wrap; align-items:end;">
        <div style="flex: 2; min-width: 220px;">
            <label for="q" class="tb-label">Search Name, Email, or Job Title</label>
            <input id="q" name="q" type="search" value="{{ $search }}" class="tb-input" placeholder="e.g. Analyst or admin@teamboard.local">
        </div>

        <div style="flex: 1; min-width: 180px;">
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

        <div style="display:flex; gap:0.5rem;">
            <button type="submit" class="tb-btn tb-btn-primary">Filter</button>
            <a href="{{ route('employees.index') }}" class="tb-btn tb-btn-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="tb-card tb-table-wrap">
    <table class="tb-table">
        <thead>
            <tr>
                <th>Employee</th>
                <th>Department</th>
                <th>Job Title</th>
                <th>Contact</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($employees as $employee)
                <tr>
                    <td>
                        <a href="{{ route('employees.show', $employee) }}" style="font-weight:600; color:var(--tb-primary); text-decoration:none;">
                            {{ $employee->name }}
                        </a>
                        <div class="tb-muted" style="font-size:0.82rem;">{{ $employee->email }}</div>
                    </td>
                    <td>{{ $employee->department?->name ?? 'Unassigned' }}</td>
                    <td>{{ $employee->job_title ?? '—' }}</td>
                    <td>
                        <div>{{ $employee->phone ?? '—' }}</div>
                        <div class="tb-muted" style="font-size:0.82rem;">{{ $employee->office_location ?? '' }}</div>
                    </td>
                    <td>
                        @if ($employee->is_active)
                            <span class="tb-badge tb-badge-green">Active</span>
                        @else
                            <span class="tb-badge tb-badge-red">Inactive</span>
                        @endif
                    </td>
                    <td>
                        <div style="display:flex; gap:0.4rem;">
                            <a href="{{ route('employees.show', $employee) }}" class="tb-btn tb-btn-secondary tb-btn-sm">View</a>
                            @if (auth()->user()->isAdmin() || auth()->id() === $employee->id)
                                <a href="{{ route('employees.edit', $employee) }}" class="tb-btn tb-btn-secondary tb-btn-sm">Edit</a>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="tb-muted">No employees matched your filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 1rem;">
        {{ $employees->links() }}
    </div>
</div>
@endsection
