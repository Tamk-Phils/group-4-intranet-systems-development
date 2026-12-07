@extends('layouts.app')

@section('title', $employee->name.' — Employee Profile')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">{{ $employee->name }}</h1>
        <p class="tb-muted" style="margin:0.25rem 0 0;">
            {{ $employee->job_title ?? 'Staff Member' }} &middot; {{ $employee->department?->name ?? 'Unassigned Department' }}
        </p>
    </div>
    <div style="display:flex; gap:0.5rem;">
        <a href="{{ route('employees.index') }}" class="tb-btn tb-btn-secondary">Back to Directory</a>
        @if (auth()->user()->isAdmin() || auth()->id() === $employee->id)
            <a href="{{ route('employees.edit', $employee) }}" class="tb-btn tb-btn-primary">Edit Profile</a>
        @endif
    </div>
</div>

<div class="tb-grid tb-grid-2">
    <div class="tb-card">
        <h2 style="margin-top:0; font-size:1.1rem;">Contact & Role Information</h2>
        <p><strong>Email:</strong> {{ $employee->email }}</p>
        <p><strong>Role:</strong> <span class="tb-badge tb-badge-blue">{{ ucfirst($employee->role) }}</span></p>
        <p><strong>Phone:</strong> {{ $employee->phone ?? 'Not provided' }}</p>
        <p><strong>Office Location:</strong> {{ $employee->office_location ?? 'Not provided' }}</p>
        <p><strong>Status:</strong> {{ $employee->is_active ? 'Active' : 'Inactive' }}</p>
        <p><strong>Bio:</strong> {{ $employee->bio ?? 'No biography provided.' }}</p>

        @if (auth()->user()->isAdmin() && auth()->id() !== $employee->id)
            <form method="POST" action="{{ route('employees.destroy', $employee) }}" onsubmit="return confirm('Remove this employee from the directory?');" style="margin-top:1rem;">
                @csrf
                @method('DELETE')
                <button type="submit" class="tb-btn tb-btn-danger tb-btn-sm">Remove Employee</button>
            </form>
        @endif
    </div>

    <div class="tb-card">
        <h2 style="margin-top:0; font-size:1.1rem;">Recent Announcements by {{ $employee->name }}</h2>
        @forelse ($employee->announcements as $announcement)
            <div style="padding: 0.65rem 0; border-top: 1px solid var(--tb-border);">
                <a href="{{ route('announcements.show', $announcement) }}" style="font-weight:600; color:var(--tb-primary); text-decoration:none;">
                    {{ $announcement->title }}
                </a>
                <div class="tb-muted" style="font-size:0.82rem;">{{ $announcement->created_at?->diffForHumans() }}</div>
            </div>
        @empty
            <p class="tb-muted">No announcements posted yet.</p>
        @endforelse
    </div>
</div>
@endsection
