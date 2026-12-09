@extends('layouts.app')

@section('title', 'Employee Directory — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Employee Directory</h1>
        <p class="tb-page-subtitle">Search and filter staff members across institutional departments.</p>
    </div>
    <div style="display:flex; gap:0.5rem; align-items:center; flex-wrap:wrap;">
        <div class="tb-tabs" style="margin:0;" role="group" aria-label="Directory view mode">
            <button id="dir-view-table-btn" type="button" class="tb-tab-btn active">Table</button>
            <button id="dir-view-grid-btn" type="button" class="tb-tab-btn">Cards</button>
        </div>
        @can('create', \App\Models\User::class)
            <a href="{{ route('employees.create') }}" class="tb-btn tb-btn-primary">+ Add Employee</a>
        @endcan
    </div>
</div>

<div class="tb-card" style="margin-bottom: 1rem;">
    <form method="GET" action="{{ route('employees.index') }}" style="display:flex; gap:0.75rem; flex-wrap:wrap; align-items:end;">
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

        <div style="display:flex; gap:0.45rem;">
            <button type="submit" class="tb-btn tb-btn-navy">Filter</button>
            <a href="{{ route('employees.index') }}" class="tb-btn tb-btn-secondary">Reset</a>
        </div>
    </form>
</div>

{{-- Table View --}}
<div id="dir-table-view" class="tb-card tb-card-flush tb-table-wrap tb-directory-table">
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
                        <div style="display:flex; align-items:center; gap:0.7rem;">
                            @if ($employee->avatar_path)
                                <img src="{{ route('employees.avatar', $employee) }}" alt="{{ $employee->name }}" class="tb-avatar" style="object-fit:cover;">
                            @else
                                <span class="tb-avatar" aria-hidden="true">{{ $empInitials ?: 'TB' }}</span>
                            @endif
                            <div>
                                <a href="{{ route('employees.show', $employee) }}" style="font-weight:600; color:var(--tb-ink); text-decoration:none;">
                                    {{ $employee->name }}
                                </a>
                                <div class="tb-muted" style="font-size:11.5px;">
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
                            <span style="font-size:12.5px; margin-left:0.25rem;">{{ $employee->department->name }}</span>
                        @else
                            <span class="tb-muted">Unassigned</span>
                        @endif
                    </td>
                    <td>
                        <span class="tb-badge {{ $employee->isAdmin() ? 'tb-badge-amber' : ($employee->isDepartmentHead() ? 'tb-badge-indigo' : 'tb-badge-blue') }}">
                            {{ $employee->roleLabel() }}
                        </span>
                        <div style="font-size:12.5px; margin-top:0.2rem;">{{ $employee->job_title ?? '—' }}</div>
                    </td>
                    <td>
                        <div style="font-size:12.5px;">{{ $employee->phone ?? '—' }}</div>
                        <div class="tb-muted" style="font-size:11.5px;">{{ $employee->office_location ?? '' }}</div>
                    </td>
                    <td>
                        @if ($employee->is_active)
                            <span class="tb-badge tb-badge-green"><span class="tb-dot"></span> Active</span>
                        @else
                            <span class="tb-badge tb-badge-red"><span class="tb-dot"></span> Inactive</span>
                        @endif
                    </td>
                    <td>
                        <div style="display:flex; gap:0.35rem;">
                            <a href="{{ route('employees.show', $employee) }}" class="tb-btn tb-btn-secondary tb-btn-sm">View</a>
                            @can('update', $employee)
                                <a href="{{ route('employees.edit', $employee) }}" class="tb-btn tb-btn-secondary tb-btn-sm">Edit</a>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        <div class="tb-empty-state">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                            <p style="margin:0 0 0.75rem; font-weight:600; color:var(--tb-ink);">No employees matched your filter.</p>
                            <a href="{{ route('employees.index') }}" class="tb-btn tb-btn-secondary tb-btn-sm">Clear filters</a>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- Card Grid View --}}
<div id="dir-grid-view" class="tb-directory-grid">
    @forelse ($employees as $employee)
        @php
            $empInitials = collect(preg_split('/\s+/', trim((string) $employee->name)))
                ->filter()
                ->take(2)
                ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
                ->implode('');
        @endphp
        <article class="tb-card" style="display:flex; flex-direction:column; justify-content:space-between; gap:0.85rem;">
            <div>
                <div style="display:flex; align-items:center; gap:0.75rem; margin-bottom:0.75rem;">
                    @if ($employee->avatar_path)
                        <img src="{{ route('employees.avatar', $employee) }}" alt="{{ $employee->name }}" class="tb-avatar" style="width:42px; height:42px; object-fit:cover;">
                    @else
                        <span class="tb-avatar" style="width:42px; height:42px;" aria-hidden="true">{{ $empInitials ?: 'TB' }}</span>
                    @endif
                    <div style="min-width:0;">
                        <a href="{{ route('employees.show', $employee) }}" style="font-weight:700; text-decoration:none; display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $employee->name }}</a>
                        <span class="tb-muted" style="font-size:12px;">{{ $employee->job_title ?? 'Staff Member' }}</span>
                    </div>
                </div>
                <div style="display:flex; gap:0.35rem; flex-wrap:wrap; margin-bottom:0.65rem;">
                    <span class="tb-badge tb-badge-indigo">{{ $employee->roleLabel() }}</span>
                    @if ($employee->department)
                        <span class="tb-badge">{{ $employee->department->code }}</span>
                    @endif
                </div>
                <div class="tb-muted" style="font-size:12px;">
                    <div>{{ $employee->email }}</div>
                    <div>{{ $employee->office_location ?? 'Office not listed' }}</div>
                </div>
            </div>
            <div style="display:flex; gap:0.4rem; padding-top:0.65rem; border-top:1px solid var(--tb-border);">
                <a href="{{ route('employees.show', $employee) }}" class="tb-btn tb-btn-secondary tb-btn-sm" style="flex:1;">Profile</a>
                @can('update', $employee)
                    <a href="{{ route('employees.edit', $employee) }}" class="tb-btn tb-btn-primary tb-btn-sm" style="flex:1;">Edit</a>
                @endcan
            </div>
        </article>
    @empty
        <div class="tb-card tb-empty-state" style="grid-column: 1 / -1;">
            <p style="margin:0;">No employees matched your filter.</p>
        </div>
    @endforelse
</div>

@if ($employees->hasPages())
    <div style="margin-top: 1rem;">
        {{ $employees->links() }}
    </div>
@endif
@endsection
