@extends('layouts.app')

@section('title', 'Department Head Dashboard — TeamBoard')

@section('content')
<section class="tb-hero-banner" aria-label="Department Head workspace">
    <div>
        <div class="tb-hero-kicker">
            <span class="tb-dot"></span>
            <span>Department Head &middot; {{ $departments->pluck('name')->implode(', ') ?: 'Unassigned Department' }}</span>
        </div>
        <h1 class="tb-hero-title">Welcome back, {{ $user->name }}</h1>
        <p class="tb-hero-sub">
            Oversee your department team, publish departmental briefings, share departmental files, and review team requests.
        </p>
    </div>
    <div style="display:flex; gap:0.55rem; flex-wrap:wrap;">
        <a href="{{ route('announcements.create') }}" class="tb-btn tb-btn-light">+ Dept Announcement</a>
        <a href="{{ route('documents.index') }}#upload-document" class="tb-btn tb-btn-ghost-light">Share Dept Document</a>
    </div>
</section>

<section class="tb-grid tb-grid-4" style="margin-bottom: 1.35rem;">
    <a href="{{ route('employees.index', ['department_id' => $user->department_id]) }}" class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">Department Staff</span>
            <p class="tb-stat-num">{{ $stats['dept_employees_count'] }}</p>
            <span class="tb-muted" style="font-size:0.78rem;">View team members &rarr;</span>
        </div>
        <span class="tb-stat-icon tb-stat-icon-teal" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        </span>
    </a>

    <a href="{{ route('announcements.index', ['department_id' => $user->department_id]) }}" class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">Dept Announcements</span>
            <p class="tb-stat-num">{{ $stats['dept_announcements_count'] }}</p>
            <span class="tb-muted" style="font-size:0.78rem;">Manage notices &rarr;</span>
        </div>
        <span class="tb-stat-icon tb-stat-icon-indigo" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/></svg>
        </span>
    </a>

    <a href="{{ route('requests.index') }}" class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">Pending Dept Requests</span>
            <p class="tb-stat-num">{{ $stats['dept_pending_requests_count'] }}</p>
            <span class="tb-muted" style="font-size:0.78rem;">Review submissions &rarr;</span>
        </div>
        <span class="tb-stat-icon tb-stat-icon-amber" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/></svg>
        </span>
    </a>

    <a href="{{ route('documents.index', ['department_id' => $user->department_id]) }}" class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">Dept Documents</span>
            <p class="tb-stat-num">{{ $stats['dept_documents_count'] }}</p>
            <span class="tb-muted" style="font-size:0.78rem;">Department files &rarr;</span>
        </div>
        <span class="tb-stat-icon tb-stat-icon-emerald" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/></svg>
        </span>
    </a>
</section>

<div class="tb-split-main">
    <section class="tb-card card">
        <div class="tb-page-header" style="margin-bottom:0.85rem;">
            <h2 style="margin:0; font-size:1.12rem;">Department &amp; Organization Notices</h2>
            <a href="{{ route('announcements.index') }}" class="tb-btn tb-btn-secondary tb-btn-sm">All notices</a>
        </div>
        @forelse ($deptAnnouncements as $notice)
            <div style="padding:0.7rem 0; border-top:1px solid var(--tb-border);">
                <div style="display:flex; gap:0.35rem; margin-bottom:0.25rem;">
                    <span class="tb-badge tb-badge-indigo">{{ $notice->visibilityLabel() }}</span>
                    <span class="tb-badge">{{ ucfirst($notice->status) }}</span>
                </div>
                <a href="{{ route('announcements.show', $notice) }}" style="font-weight:700; text-decoration:none;">{{ $notice->title }}</a>
                <div class="tb-muted" style="font-size:0.8rem;">{{ $notice->author?->name }} &middot; {{ $notice->created_at?->diffForHumans() }}</div>
            </div>
        @empty
            <p class="tb-muted" style="margin:0;">No departmental notices yet.</p>
        @endforelse
    </section>

    <div class="tb-grid" style="gap:1.25rem;">
        <section class="tb-card card">
            <div class="tb-page-header" style="margin-bottom:0.85rem;">
                <h2 style="margin:0; font-size:1.08rem;">Department Requests</h2>
                <a href="{{ route('requests.index') }}" class="tb-btn tb-btn-secondary tb-btn-sm">Open queue</a>
            </div>
            @forelse ($deptRequests as $req)
                <div style="padding:0.6rem 0; border-top:1px solid var(--tb-border); display:flex; justify-content:space-between; align-items:center; gap:0.5rem;">
                    <div>
                        <a href="{{ route('requests.show', $req) }}" style="font-weight:600; text-decoration:none;">{{ $req->subject }}</a>
                        <div class="tb-muted" style="font-size:0.78rem;">{{ $req->requester?->name }} &middot; {{ ucfirst($req->status) }}</div>
                    </div>
                    <a href="{{ route('requests.show', $req) }}" class="tb-btn tb-btn-primary tb-btn-sm">Review</a>
                </div>
            @empty
                <p class="tb-muted" style="margin:0;">No departmental requests yet.</p>
            @endforelse
        </section>

        <section class="tb-card card">
            <h2 style="margin:0 0 0.75rem; font-size:1.08rem;">Recent Departmental Activity</h2>
            @forelse ($deptActivities as $log)
                <div style="padding:0.5rem 0; border-top:1px solid var(--tb-border); font-size:0.82rem;">
                    <strong>{{ $log->actor?->name ?? 'Staff' }}</strong>: {{ $log->description }}
                    <div class="tb-muted" style="font-size:0.75rem;">{{ $log->created_at?->diffForHumans() }}</div>
                </div>
            @empty
                <p class="tb-muted" style="margin:0;">No recent departmental activity.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
