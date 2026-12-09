@extends('layouts.app')

@section('title', 'Departments — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Company Departments</h1>
        <p class="tb-page-subtitle">Organizational units, assigned Department Heads, and active staffing counts.</p>
    </div>
</div>

<div class="tb-split-main">
    <div class="tb-card tb-card-flush tb-table-wrap">
        <table class="tb-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Department</th>
                    <th>Department Head</th>
                    <th>Staff</th>
                    @if (auth()->user()->isAdmin())
                        <th>Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($departments as $department)
                    <tr>
                        <td><span class="tb-badge tb-badge-indigo">{{ $department->code }}</span></td>
                        <td>
                            <strong>{{ $department->name }}</strong>
                            @if ($department->description)
                                <div class="tb-muted" style="font-size:0.8rem;">{{ $department->description }}</div>
                            @endif
                        </td>
                        <td>{{ $department->resolvedHeadName() }}</td>
                        <td>
                            <a href="{{ route('employees.index', ['department_id' => $department->id]) }}" class="tb-badge tb-badge-teal" style="text-decoration:none;">
                                {{ $department->employees_count }} staff &rarr;
                            </a>
                        </td>
                        @if (auth()->user()->isAdmin())
                            <td>
                                <div style="display:flex; gap:0.35rem;">
                                    @can('update', $department)
                                        <a href="{{ route('departments.edit', $department) }}" class="tb-btn tb-btn-secondary tb-btn-sm">Edit</a>
                                    @endcan
                                    @can('delete', $department)
                                        <form method="POST" action="{{ route('departments.destroy', $department) }}" onsubmit="return confirm('Delete this department?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="tb-btn tb-btn-danger tb-btn-sm">Delete</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="5" class="tb-muted" style="text-align:center; padding:2rem;">No departments configured yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @can('create', \App\Models\Department::class)
        <div class="tb-card">
            <h2 style="margin-top:0; font-size:1.15rem; margin-bottom:0.25rem;">Create Department</h2>
            <p class="tb-muted" style="margin-top:0; margin-bottom:1.1rem; font-size:0.84rem;">Add a new organizational unit.</p>
            <form method="POST" action="{{ route('departments.store') }}" data-validate="true" novalidate>
                @csrf

                <div class="tb-form-group">
                    <label for="name" class="tb-label">Department Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" class="tb-input" required>
                </div>

                <div class="tb-form-group">
                    <label for="code" class="tb-label">Short Code (e.g. FIN)</label>
                    <input id="code" name="code" type="text" value="{{ old('code') }}" class="tb-input" required maxlength="20">
                </div>

                @can('assignHead', \App\Models\Department::class)
                    <div class="tb-form-group">
                        <label for="head_user_id" class="tb-label">Assign Department Head (Super Admin)</label>
                        <select id="head_user_id" name="head_user_id" class="tb-select">
                            <option value="">-- Unassigned --</option>
                            @foreach ($headCandidates as $candidate)
                                <option value="{{ $candidate->id }}" @selected(old('head_user_id') == $candidate->id)>
                                    {{ $candidate->name }} ({{ $candidate->roleLabel() }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <div class="tb-form-group">
                        <label for="head_name" class="tb-label">Department Head Name</label>
                        <input id="head_name" name="head_name" type="text" value="{{ old('head_name') }}" class="tb-input">
                    </div>
                @endcan

                <div class="tb-form-group">
                    <label for="description" class="tb-label">Description</label>
                    <textarea id="description" name="description" rows="3" class="tb-textarea">{{ old('description') }}</textarea>
                </div>

                <button type="submit" class="tb-btn tb-btn-primary" style="width:100%;">Add Department</button>
            </form>
        </div>
    @endcan
</div>
@endsection
