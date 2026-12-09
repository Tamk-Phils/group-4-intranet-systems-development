@extends('layouts.app')

@section('title', 'Staff Registration — TeamBoard')

@section('content')
<div class="tb-auth-card" style="max-width: 500px;">
    <div style="margin-bottom: 1.35rem;">
        <span class="tb-badge tb-badge-teal" style="margin-bottom: 0.65rem;">Onboarding</span>
        <h1 class="tb-page-title" style="font-size: 1.5rem;">Register Staff Account</h1>
        <p class="tb-page-subtitle">Create your TeamBoard employee profile to join the portal.</p>
    </div>

    <form method="POST" action="{{ route('register.store') }}" data-validate="true" novalidate>
        @csrf

        <div class="tb-form-group">
            <label for="name" class="tb-label">Full Name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" class="tb-input" placeholder="e.g. Samuel Ekpo" required data-minlength="2">
        </div>

        <div class="tb-form-group">
            <label for="email" class="tb-label">Work Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" class="tb-input" placeholder="name@teamboard.local" required>
        </div>

        <div class="tb-grid tb-grid-2" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:0.85rem;">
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
        </div>

        <div class="tb-grid tb-grid-2" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:0.85rem;">
            <div class="tb-form-group">
                <label for="password" class="tb-label">Password (min 8 chars)</label>
                <input id="password" name="password" type="password" class="tb-input" required data-minlength="8">
            </div>

            <div class="tb-form-group">
                <label for="password_confirmation" class="tb-label">Confirm Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="tb-input" required data-minlength="8">
            </div>
        </div>

        <button type="submit" class="tb-btn tb-btn-primary" style="width:100%; padding: 0.7rem 1rem;">
            Create Staff Account
        </button>
    </form>

    <p class="tb-muted" style="text-align:center; margin: 1.2rem 0 0;">
        Already registered? <a href="{{ route('login') }}" style="color: var(--tb-teal); font-weight:600; text-decoration:none;">Sign in</a>
    </p>
</div>
@endsection
