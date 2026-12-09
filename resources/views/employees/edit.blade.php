@extends('layouts.app')

@section('title', 'Edit Profile — '.$employee->name)

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Edit Profile: {{ $employee->name }}</h1>
        <p class="tb-page-subtitle">Update contact details, office location, and credentials.</p>
    </div>
    <a href="{{ route('employees.show', $employee) }}" class="tb-btn tb-btn-secondary">&larr; Back to Profile</a>
</div>

<div class="tb-card" style="max-width: 760px;">
    <form method="POST" action="{{ route('employees.update', $employee) }}" data-validate="true" novalidate>
        @csrf
        @method('PUT')

        <div class="tb-grid tb-grid-2">
            <div class="tb-form-group">
                <label for="name" class="tb-label">Full Name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $employee->name) }}" class="tb-input" required>
            </div>
            <div class="tb-form-group">
                <label for="email" class="tb-label">Work Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $employee->email) }}" class="tb-input" required>
            </div>
        </div>

        <div class="tb-grid tb-grid-2">
            <div class="tb-form-group">
                <label for="job_title" class="tb-label">Job Title</label>
                <input id="job_title" name="job_title" type="text" value="{{ old('job_title', $employee->job_title) }}" class="tb-input">
            </div>
            <div class="tb-form-group">
                <label for="phone" class="tb-label">Phone</label>
                <input id="phone" name="phone" type="text" value="{{ old('phone', $employee->phone) }}" class="tb-input">
            </div>
        </div>

        <div class="tb-form-group">
            <label for="office_location" class="tb-label">Office Location</label>
            <input id="office_location" name="office_location" type="text" value="{{ old('office_location', $employee->office_location) }}" class="tb-input">
        </div>

        <div class="tb-form-group">
            <label for="bio" class="tb-label">Bio</label>
            <textarea id="bio" name="bio" rows="3" class="tb-textarea">{{ old('bio', $employee->bio) }}</textarea>
        </div>

        @if (auth()->user()->isAdmin())
            <div class="tb-grid tb-grid-2">
                <div class="tb-form-group">
                    <label for="role" class="tb-label">Role</label>
                    <select id="role" name="role" class="tb-select">
                        <option value="employee" @selected(old('role', $employee->role) === 'employee')>Employee</option>
                        <option value="manager" @selected(old('role', $employee->role) === 'manager')>Manager</option>
                        <option value="admin" @selected(old('role', $employee->role) === 'admin')>Administrator</option>
                    </select>
                </div>
                <div class="tb-form-group">
                    <label for="department_id" class="tb-label">Department</label>
                    <select id="department_id" name="department_id" class="tb-select">
                        <option value="">-- Unassigned --</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected(old('department_id', $employee->department_id) == $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="tb-form-group">
                <label style="display:inline-flex; align-items:center; gap:0.45rem; font-size:0.9rem;">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $employee->is_active))>
                    Active account
                </label>
            </div>
        @endif

        <div class="tb-form-group">
            <label for="password" class="tb-label">New Password (leave blank to keep current)</label>
            <input id="password" name="password" type="password" class="tb-input">
        </div>

        <button type="submit" class="tb-btn tb-btn-primary">Save Changes</button>
    </form>
</div>
@endsection
