@extends('layouts.app')

@section('title', 'Add Employee — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Add Staff Member</h1>
        <p class="tb-page-subtitle">Create a new account and assign employee ID, department, reporting manager, and role.</p>
    </div>
    <a href="{{ route('employees.index') }}" class="tb-btn tb-btn-secondary">&larr; Back to Directory</a>
</div>

<div class="tb-card" style="max-width: 800px;">
    <form method="POST" action="{{ route('employees.store') }}" enctype="multipart/form-data" data-validate="true" novalidate>
        @csrf

        <div class="tb-grid tb-grid-2">
            <div class="tb-form-group">
                <label for="name" class="tb-label">Full Name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" class="tb-input" required>
            </div>
            <div class="tb-form-group">
                <label for="email" class="tb-label">Work Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="tb-input" required>
            </div>
        </div>

        <div class="tb-grid tb-grid-2">
            <div class="tb-form-group">
                <label for="employee_code" class="tb-label">Employee ID (Optional — auto-generated if blank)</label>
                <input id="employee_code" name="employee_code" type="text" value="{{ old('employee_code') }}" class="tb-input" placeholder="e.g. EMP-0010">
            </div>
            <div class="tb-form-group">
                <label for="password" class="tb-label">Initial Password (min 8 chars)</label>
                <input id="password" name="password" type="password" class="tb-input" required data-minlength="8">
            </div>
        </div>

        <div class="tb-grid tb-grid-2">
            <div class="tb-form-group">
                <label for="role" class="tb-label">Intranet Role</label>
                <select id="role" name="role" class="tb-select" required>
                    @foreach ($allowedRoles as $roleOption)
                        <option value="{{ $roleOption }}" @selected(old('role', 'employee') === $roleOption)>
                            {{ ucwords(str_replace('_', ' ', $roleOption)) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="tb-form-group">
                <label for="department_id" class="tb-label">Department</label>
                <select id="department_id" name="department_id" class="tb-select">
                    <option value="">-- Unassigned --</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>
                            {{ $department->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="tb-grid tb-grid-2">
            <div class="tb-form-group">
                <label for="manager_id" class="tb-label">Reporting Manager</label>
                <select id="manager_id" name="manager_id" class="tb-select">
                    <option value="">-- None --</option>
                    @foreach ($managers as $mgr)
                        <option value="{{ $mgr->id }}" @selected(old('manager_id') == $mgr->id)>{{ $mgr->name }} ({{ $mgr->roleLabel() }})</option>
                    @endforeach
                </select>
            </div>
            <div class="tb-form-group">
                <label for="hired_at" class="tb-label">Date Employed</label>
                <input id="hired_at" name="hired_at" type="date" value="{{ old('hired_at', now()->toDateString()) }}" class="tb-input">
            </div>
        </div>

        <div class="tb-grid tb-grid-2">
            <div class="tb-form-group">
                <label for="job_title" class="tb-label">Job Title</label>
                <input id="job_title" name="job_title" type="text" value="{{ old('job_title') }}" class="tb-input">
            </div>
            <div class="tb-form-group">
                <label for="phone" class="tb-label">Phone</label>
                <input id="phone" name="phone" type="text" value="{{ old('phone') }}" class="tb-input">
            </div>
        </div>

        <div class="tb-grid tb-grid-2">
            <div class="tb-form-group">
                <label for="office_location" class="tb-label">Office Location</label>
                <input id="office_location" name="office_location" type="text" value="{{ old('office_location') }}" class="tb-input">
            </div>
            <div class="tb-form-group">
                <label for="avatar" class="tb-label">Profile Photograph (Optional, max 2 MB)</label>
                <input id="avatar" name="avatar" type="file" accept="image/*" class="tb-input">
            </div>
        </div>

        <div class="tb-form-group">
            <label for="bio" class="tb-label">Short Bio</label>
            <textarea id="bio" name="bio" rows="3" class="tb-textarea">{{ old('bio') }}</textarea>
        </div>

        <div class="tb-form-group">
            <label style="display:inline-flex; align-items:center; gap:0.45rem; font-size:0.9rem;">
                <input type="checkbox" name="is_active" value="1" checked>
                Active employee account
            </label>
        </div>

        <button type="submit" class="tb-btn tb-btn-primary">Create Employee</button>
    </form>
</div>
@endsection
