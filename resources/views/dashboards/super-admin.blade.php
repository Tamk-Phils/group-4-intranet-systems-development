@extends('layouts.app')

@section('title', 'Super Admin Dashboard — TeamBoard')

@section('content')
<section class="tb-hero-banner" aria-label="Super Administrator workspace">
    <div>
        <div class="tb-hero-kicker">
            <span class="tb-dot"></span>
            <span>Super Administrator &middot; {{ now()->format('l, M j, Y') }}</span>
        </div>
        <h1 class="tb-hero-title">Welcome back, {{ $user->name }}</h1>
        <p class="tb-hero-sub">
            Full platform governance: administrator accounts, system settings, approval queues, analytics, and audit logs.
        </p>
    </div>
    <div style="display:flex; gap:0.55rem; flex-wrap:wrap;">
        <a href="{{ route('admin.index') }}" class="tb-btn tb-btn-light">Open Super Admin Console</a>
        <a href="{{ route('employees.create') }}" class="tb-btn tb-btn-ghost-light">+ Add Admin / Staff</a>
    </div>
</section>

<section class="tb-grid tb-grid-4" style="margin-bottom: 1.35rem;">
    <a href="{{ route('employees.index') }}" class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">Total Active Staff</span>
            <p class="tb-stat-num">{{ $stats['employees_count'] }}</p>
            <span class="tb-muted" style="font-size:0.78rem;">{{ $stats['admins_count'] }} administrators</span>
        </div>
        <span class="tb-stat-icon tb-stat-icon-teal" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        </span>
    </a>

    <a href="{{ route('departments.index') }}" class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">Departments</span>
            <p class="tb-stat-num">{{ $stats['departments_count'] }}</p>
            <span class="tb-muted" style="font-size:0.78rem;">Manage units &amp; heads &rarr;</span>
        </div>
        <span class="tb-stat-icon tb-stat-icon-indigo" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/></svg>
        </span>
    </a>

    <a href="{{ route('requests.index') }}" class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">Pending Requests</span>
            <p class="tb-stat-num">{{ $stats['pending_requests_count'] }}</p>
            <span class="tb-muted" style="font-size:0.78rem;">{{ $stats['pending_approvals_count'] }} content/user approvals</span>
        </div>
        <span class="tb-stat-icon tb-stat-icon-amber" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </span>
    </a>

    <a href="{{ route('documents.index') }}" class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">Notices &amp; Documents</span>
            <p class="tb-stat-num">{{ $stats['announcements_count'] }} / {{ $stats['documents_count'] }}</p>
            <span class="tb-muted" style="font-size:0.78rem;">System-wide repository</span>
        </div>
        <span class="tb-stat-icon tb-stat-icon-emerald" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/></svg>
        </span>
    </a>
</section>

<div class="tb-split-main">
    <section class="tb-card card" aria-labelledby="sa-activity-heading">
        <div class="tb-page-header" style="margin-bottom: 0.9rem;">
            <div>
                <h2 id="sa-activity-heading" style="margin:0; font-size:1.15rem;">Recent System Activities</h2>
                <p class="tb-muted" style="margin:0.15rem 0 0; font-size:0.82rem;">Full organization-wide audit trail</p>
            </div>
            <a href="{{ route('activity.index') }}" class="tb-btn tb-btn-secondary tb-btn-sm">All audit logs</a>
        </div>

        @forelse ($recentActivities as $log)
            <div style="padding:0.65rem 0; border-top:1px solid var(--tb-border); display:flex; justify-content:space-between; gap:0.75rem; font-size:0.88rem;">
                <div>
                    <span class="tb-badge tb-badge-indigo">{{ $log->action }}</span>
                    <span style="margin-left:0.35rem;">{{ $log->description }}</span>
                    <div class="tb-muted" style="font-size:0.78rem;">Actor: {{ $log->actor?->name ?? 'System' }}</div>
                </div>
                <span class="tb-muted" style="font-size:0.78rem; white-space:nowrap;">{{ $log->created_at?->diffForHumans() }}</span>
            </div>
        @empty
            <p class="tb-muted" style="margin:0;">No activity recorded yet.</p>
        @endforelse
    </section>

    <div class="tb-grid" style="gap:1.25rem;">
        <section class="tb-card card">
            <h2 style="margin:0 0 0.75rem; font-size:1.08rem;">Recent Login History</h2>
            @forelse ($recentLogins as $loginUser)
                <div style="padding:0.55rem 0; border-top:1px solid var(--tb-border); display:flex; justify-content:space-between; font-size:0.85rem;">
                    <div>
                        <strong>{{ $loginUser->name }}</strong>
                        <span class="tb-badge tb-badge-teal">{{ $loginUser->roleLabel() }}</span>
                    </div>
                    <span class="tb-muted">{{ $loginUser->last_login_at?->diffForHumans() }}</span>
                </div>
            @empty
                <p class="tb-muted" style="margin:0;">No logins recorded yet.</p>
            @endforelse
        </section>

        <section class="tb-card card">
            <h2 style="margin:0 0 0.75rem; font-size:1.08rem;">System Shortcuts</h2>
            <div style="display:grid; gap:0.55rem;">
                <a href="{{ route('admin.index') }}#system-settings" class="tb-btn tb-btn-secondary" style="justify-content:flex-start;">Configure Approval &amp; Org Settings</a>
                <a href="{{ route('announcements.create') }}" class="tb-btn tb-btn-secondary" style="justify-content:flex-start;">Publish System-Wide Announcement</a>
                <a href="{{ route('documents.index') }}#upload-document" class="tb-btn tb-btn-secondary" style="justify-content:flex-start;">Upload Organizational Document</a>
                <a href="{{ route('admin.index') }}#system-ops-heading" class="tb-btn tb-btn-secondary" style="justify-content:flex-start;">Manage Backups &amp; Cache ({{ strtoupper($supabaseMeta['db_driver']) }})</a>
            </div>
        </section>
    </div>
</div>
@endsection
