@extends('layouts.app')

@section('title', 'Add Employee — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Add Staff Member</h1>
        <p class="tb-page-subtitle">Create a new employee account and assign their department and role.</p>
    </div>
    <a href="{{ route('employees.index') }}" class="tb-btn tb-btn-secondary">&larr; Back to Directory</a>
</div>

<div class="tb-card" style="max-width: 760px;">
    <form method="POST" action="{{ route('employees.store') }}" data-validate="true" novalidate>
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
                <label for="password" class="tb-label">Initial Password (min 8 chars)</label>
                <input id="password" name="password" type="password" class="tb-input" required data-minlength="8">
            </div>
            <div class="tb-form-group">
                <label for="role" class="tb-label">Intranet Role</label>
                <select id="role" name="role" class="tb-select" required>
                    <option value="employee" @selected(old('role') === 'employee')>Employee</option>
                    <option value="manager" @selected(old('role') === 'manager')>Manager</option>
                    <option value="admin" @selected(old('role') === 'admin')>Administrator</option>
                </select>
            </div>
        </div>

        <div class="tb-grid tb-grid-2">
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
            <div class="tb-form-group">
                <label for="job_title" class="tb-label">Job Title</label>
                <input id="job_title" name="job_title" type="text" value="{{ old('job_title') }}" class="tb-input">
            </div>
        </div>

        <div class="tb-grid tb-grid-2">
            <div class="tb-form-group">
                <label for="phone" class="tb-label">Phone</label>
                <input id="phone" name="phone" type="text" value="{{ old('phone') }}" class="tb-input">
            </div>
            <div class="tb-form-group">
                <label for="office_location" class="tb-label">Office Location</label>
                <input id="office_location" name="office_location" type="text" value="{{ old('office_location') }}" class="tb-input">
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
