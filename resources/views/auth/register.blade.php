@extends('layouts.app')

@section('title', 'Staff Registration — TeamBoard')

@section('content')
<div style="max-width: 500px; margin: 1.5rem auto;">
    <div class="tb-card">
        <h1 class="tb-page-title" style="margin-bottom: 0.35rem;">Register Staff Account</h1>
        <p class="tb-muted" style="margin-top:0; margin-bottom: 1.25rem;">
            Create your TeamBoard employee profile.
        </p>

        <form method="POST" action="{{ route('register.store') }}" data-validate="true" novalidate>
            @csrf

            <div class="tb-form-group">
                <label for="name" class="tb-label">Full Name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" class="tb-input" required data-minlength="2">
            </div>

            <div class="tb-form-group">
                <label for="email" class="tb-label">Work Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="tb-input" required>
            </div>

            <div class="tb-form-group">
                <label for="department_id" class="tb-label">Department</label>
                <select id="department_id" name="department_id" class="tb-select">
                    <option value="">-- Select Department --</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>
                            {{ $department->name }} ({{ $department->code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="tb-form-group">
                <label for="job_title" class="tb-label">Job Title</label>
                <input id="job_title" name="job_title" type="text" value="{{ old('job_title') }}" class="tb-input" placeholder="e.g. Systems Analyst">
            </div>

            <div class="tb-form-group">
                <label for="password" class="tb-label">Password (min 8 chars)</label>
                <input id="password" name="password" type="password" class="tb-input" required data-minlength="8">
            </div>

            <div class="tb-form-group">
                <label for="password_confirmation" class="tb-label">Confirm Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="tb-input" required data-minlength="8">
            </div>

            <button type="submit" class="tb-btn tb-btn-primary" style="width:100%;">Create Account</button>
        </form>

        <p class="tb-muted" style="text-align:center; margin-top: 1rem; margin-bottom:0;">
            Already registered? <a href="{{ route('login') }}" style="color: var(--tb-primary);">Sign in</a>
        </p>
    </div>
</div>
@endsection
