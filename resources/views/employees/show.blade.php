@extends('layouts.app')

@section('title', $employee->name.' — Employee Profile')

@section('content')
@php
    $empInitials = collect(preg_split('/\s+/', trim((string) $employee->name)))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<div class="tb-page-header">
    <a href="{{ route('employees.index') }}" class="tb-btn tb-btn-secondary">&larr; Back to Directory</a>
    @can('update', $employee)
        <a href="{{ route('employees.edit', $employee) }}" class="tb-btn tb-btn-primary">Edit Profile</a>
    @endcan
</div>

<div class="tb-card tb-card-flush" style="margin-bottom: 1.35rem;">
    <div style="height: 86px; background: linear-gradient(115deg, #25163e 0%, #173c58 55%, #087b80 100%);"></div>
    <div style="padding: 0 1.5rem 1.4rem; display:flex; align-items:flex-end; justify-content:space-between; flex-wrap:wrap; gap:1rem; margin-top:-34px;">
        <div style="display:flex; align-items:flex-end; gap:1rem; flex-wrap:wrap;">
            @if ($employee->avatar_path)
                <img src="{{ route('employees.avatar', $employee) }}" alt="{{ $employee->name }}" class="tb-avatar tb-avatar-lg" style="object-fit:cover;">
            @else
                <span class="tb-avatar tb-avatar-lg" aria-hidden="true">{{ $empInitials ?: 'TB' }}</span>
            @endif
            <div style="padding-top: 2rem;">
                <h1 class="tb-page-title" style="font-size:1.45rem;">{{ $employee->name }}</h1>
                <p class="tb-muted" style="margin:0.2rem 0 0;">
                    @if ($employee->employee_code)
                        <code>{{ $employee->employee_code }}</code> &middot;
                    @endif
                    {{ $employee->job_title ?? 'Staff Member' }} &middot; {{ $employee->department?->name ?? 'Unassigned Department' }}
                </p>
            </div>
        </div>
        <div style="display:flex; gap:0.45rem; flex-wrap:wrap;">
            <span class="tb-badge tb-badge-indigo">{{ $employee->roleLabel() }}</span>
            @if ($employee->is_active)
                <span class="tb-badge tb-badge-green"><span class="tb-dot"></span> Active</span>
            @else
                <span class="tb-badge tb-badge-red"><span class="tb-dot"></span> Inactive</span>
            @endif
        </div>
    </div>
</div>

<div class="tb-grid tb-grid-2">
    <div class="tb-card card">
        <h2 style="margin-top:0; font-size:1.1rem; margin-bottom:1rem;">Contact &amp; Employment Details</h2>
        <div style="display:grid; gap:0.75rem; font-size:0.92rem;">
            <div>
                <div class="tb-muted" style="font-size:0.78rem; text-transform:uppercase; letter-spacing:0.04em;">Work Email</div>
                <div>{{ $employee->email }}</div>
            </div>
            <div>
                <div class="tb-muted" style="font-size:0.78rem; text-transform:uppercase; letter-spacing:0.04em;">Phone</div>
                <div>{{ $employee->phone ?? 'Not provided' }}</div>
            </div>
            <div>
                <div class="tb-muted" style="font-size:0.78rem; text-transform:uppercase; letter-spacing:0.04em;">Office Location</div>
                <div>{{ $employee->office_location ?? 'Not provided' }}</div>
            </div>
            <div>
                <div class="tb-muted" style="font-size:0.78rem; text-transform:uppercase; letter-spacing:0.04em;">Reporting Manager</div>
                <div>{{ $employee->manager?->name ?? '—' }}</div>
            </div>
            <div>
                <div class="tb-muted" style="font-size:0.78rem; text-transform:uppercase; letter-spacing:0.04em;">Date Employed</div>
                <div>{{ $employee->hired_at?->format('M d, Y') ?? 'Not recorded' }}</div>
            </div>
            <div>
                <div class="tb-muted" style="font-size:0.78rem; text-transform:uppercase; letter-spacing:0.04em;">Biography</div>
                <div>{{ $employee->bio ?? 'No biography provided.' }}</div>
            </div>
        </div>

        @can('delete', $employee)
            <form method="POST" action="{{ route('employees.destroy', $employee) }}" onsubmit="return confirm('Remove this employee from the directory?');" style="margin-top:1.25rem; padding-top:1rem; border-top:1px solid var(--tb-border);">
                @csrf
                @method('DELETE')
                <button type="submit" class="tb-btn tb-btn-danger tb-btn-sm">Remove Employee</button>
            </form>
        @endcan
    </div>

    <div class="tb-card card">
        <h2 style="margin-top:0; font-size:1.1rem; margin-bottom:0.85rem;">Recent Announcements by {{ $employee->name }}</h2>
        @forelse ($employee->announcements as $announcement)
            <div style="padding: 0.75rem 0; border-top: 1px solid var(--tb-border);">
                <a href="{{ route('announcements.show', $announcement) }}" style="font-weight:600; color:var(--tb-teal); text-decoration:none;">
                    {{ $announcement->title }}
                </a>
                <div class="tb-muted" style="font-size:0.8rem; margin-top:0.2rem;">
                    {{ $announcement->visibilityLabel() }} &middot; {{ $announcement->created_at?->diffForHumans() }}
                </div>
            </div>
        @empty
            <p class="tb-muted" style="margin:0;">No announcements visible to you from this user.</p>
        @endforelse
    </div>
</div>
@endsection
