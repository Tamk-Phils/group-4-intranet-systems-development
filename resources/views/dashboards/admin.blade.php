@extends('layouts.app')

@section('title', 'Administrator Dashboard — TeamBoard')

@section('content')
<section class="tb-hero-banner" aria-label="Administrator workspace">
    <div>
        <div class="tb-hero-kicker">
            <span class="tb-dot"></span>
            <span>Administrator Operations &middot; {{ now()->format('l, M j, Y') }}</span>
        </div>
        <h1 class="tb-hero-title">Welcome back, {{ $user->name }}</h1>
        <p class="tb-hero-sub">
            Manage daily staff operations, review submitted requests, publish notices, and organize workplace documents.
        </p>
    </div>
    <div style="display:flex; gap:0.55rem; flex-wrap:wrap;">
        <a href="{{ route('admin.index') }}" class="tb-btn tb-btn-light">Admin Control Center</a>
        <a href="{{ route('employees.create') }}" class="tb-btn tb-btn-ghost-light">+ Register Employee</a>
    </div>
</section>

<section class="tb-grid tb-grid-4" style="margin-bottom: 1.35rem;">
    <a href="{{ route('employees.index') }}" class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">Active Employees</span>
            <p class="tb-stat-num">{{ $stats['employees_count'] }}</p>
            <span class="tb-muted" style="font-size:0.78rem;">Manage staff &rarr;</span>
        </div>
        <span class="tb-stat-icon tb-stat-icon-teal" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        </span>
    </a>

    <a href="{{ route('departments.index') }}" class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">Departments</span>
            <p class="tb-stat-num">{{ $stats['departments_count'] }}</p>
            <span class="tb-muted" style="font-size:0.78rem;">Department overview &rarr;</span>
        </div>
        <span class="tb-stat-icon tb-stat-icon-indigo" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/></svg>
        </span>
    </a>

    <a href="{{ route('requests.index') }}" class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">Pending Requests</span>
            <p class="tb-stat-num">{{ $stats['pending_requests_count'] }}</p>
            <span class="tb-muted" style="font-size:0.78rem;">Review queue &rarr;</span>
        </div>
        <span class="tb-stat-icon tb-stat-icon-amber" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
        </span>
    </a>

    <a href="{{ route('documents.index') }}" class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">Shared Documents</span>
            <p class="tb-stat-num">{{ $stats['documents_count'] }}</p>
            <span class="tb-muted" style="font-size:0.78rem;">{{ $stats['announcements_count'] }} published notices</span>
        </div>
        <span class="tb-stat-icon tb-stat-icon-emerald" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/></svg>
        </span>
    </a>
</section>

<div class="tb-split-main">
    <section class="tb-card card">
        <div class="tb-page-header" style="margin-bottom:0.85rem;">
            <h2 style="margin:0; font-size:1.12rem;">Pending Employee Requests</h2>
            <a href="{{ route('requests.index') }}" class="tb-btn tb-btn-secondary tb-btn-sm">View all</a>
        </div>
        @forelse ($pendingRequests as $req)
            <div style="padding:0.7rem 0; border-top:1px solid var(--tb-border); display:flex; justify-content:space-between; align-items:center; gap:0.75rem;">
                <div>
                    <a href="{{ route('requests.show', $req) }}" style="font-weight:700; text-decoration:none;">{{ $req->subject }}</a>
                    <div class="tb-muted" style="font-size:0.8rem;">{{ $req->requester?->name }} &middot; {{ $req->department?->code ?? 'General' }} &middot; {{ ucfirst($req->status) }}</div>
                </div>
                <a href="{{ route('requests.show', $req) }}" class="tb-btn tb-btn-primary tb-btn-sm">Review</a>
            </div>
        @empty
            <p class="tb-muted" style="margin:0;">No pending requests right now.</p>
        @endforelse
    </section>

    <section class="tb-card card">
        <div class="tb-page-header" style="margin-bottom:0.85rem;">
            <h2 style="margin:0; font-size:1.12rem;">Department Overview</h2>
            <a href="{{ route('departments.index') }}" class="tb-btn tb-btn-secondary tb-btn-sm">Manage</a>
        </div>
        @foreach ($departments as $dept)
            <div style="padding:0.55rem 0; border-top:1px solid var(--tb-border); display:flex; justify-content:space-between; align-items:center;">
                <div>
                    <strong>{{ $dept->name }}</strong>
                    <div class="tb-muted" style="font-size:0.78rem;">Head: {{ $dept->resolvedHeadName() }}</div>
                </div>
                <span class="tb-badge tb-badge-teal">{{ $dept->employees_count }} staff</span>
            </div>
        @endforeach
    </section>
</div>
@endsection
