@extends('layouts.app')

@section('title', 'Departments — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Company Departments</h1>
        <p class="tb-muted" style="margin:0.25rem 0 0;">Organizational units across the intranet.</p>
    </div>
</div>

<div class="tb-grid tb-grid-2">
    <div class="tb-card tb-table-wrap">
        <h2 style="margin-top:0; font-size:1.1rem;">All Departments</h2>
        <table class="tb-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Head</th>
                    <th>Staff</th>
                    @if (auth()->user()->isAdmin())
                        <th>Action</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($departments as $department)
                    <tr>
                        <td><span class="tb-badge tb-badge-blue">{{ $department->code }}</span></td>
                        <td>
                            <strong>{{ $department->name }}</strong>
                            @if ($department->description)
                                <div class="tb-muted" style="font-size:0.82rem;">{{ $department->description }}</div>
                            @endif
                        </td>
                        <td>{{ $department->head_name ?? '—' }}</td>
                        <td>{{ $department->employees_count }}</td>
                        @if (auth()->user()->isAdmin())
                            <td>
                                <form method="POST" action="{{ route('departments.destroy', $department) }}" onsubmit="return confirm('Delete this department?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="tb-btn tb-btn-danger tb-btn-sm">Delete</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="5" class="tb-muted">No departments configured yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if (auth()->user()->isAdmin())
        <div class="tb-card">
            <h2 style="margin-top:0; font-size:1.1rem;">Create Department</h2>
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

                <div class="tb-form-group">
                    <label for="head_name" class="tb-label">Department Head</label>
                    <input id="head_name" name="head_name" type="text" value="{{ old('head_name') }}" class="tb-input">
                </div>

                <div class="tb-form-group">
                    <label for="description" class="tb-label">Description</label>
                    <textarea id="description" name="description" rows="3" class="tb-textarea">{{ old('description') }}</textarea>
                </div>

                <button type="submit" class="tb-btn tb-btn-primary">Add Department</button>
            </form>
        </div>
    @endif
</div>
@endsection
