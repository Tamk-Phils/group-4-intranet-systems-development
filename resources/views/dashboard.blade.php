@extends('layouts.app')

@section('title', 'Dashboard — TeamBoard')

@section('content')
<section class="tb-hero-banner" aria-label="Workspace overview">
    <div>
        <div class="tb-hero-kicker">
            <span class="tb-dot"></span>
            <span>{{ now()->format('l, M j, Y') }} &middot; {{ auth()->user()->department?->name ?? 'General Staff' }}</span>
        </div>
        <h1 class="tb-hero-title">Welcome back, {{ auth()->user()->name }}</h1>
        <p class="tb-hero-sub">
            Review pinned briefings, locate colleagues across departments, and access authorized workplace documents.
        </p>
    </div>

    <div style="display:flex; gap:0.6rem; flex-wrap:wrap;">
        <a href="{{ route('announcements.create') }}" class="tb-btn tb-btn-light">+ Post Announcement</a>
        <a href="{{ route('documents.index') }}#upload-document" class="tb-btn tb-btn-ghost-light">Upload Document</a>
    </div>
</section>

<section class="tb-grid tb-grid-4" style="margin-bottom: 1.35rem;" aria-label="Intranet summary metrics">
    <a href="{{ route('employees.index') }}" class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">Active Staff</span>
            <p class="tb-stat-num">{{ $stats['employees_count'] }}</p>
            <span class="tb-muted" style="font-size:0.78rem;">Browse directory &rarr;</span>
        </div>
        <span class="tb-stat-icon tb-stat-icon-teal" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </span>
    </a>

    <a href="{{ route('departments.index') }}" class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">Departments</span>
            <p class="tb-stat-num">{{ $stats['departments_count'] }}</p>
            <span class="tb-muted" style="font-size:0.78rem;">View units &rarr;</span>
        </div>
        <span class="tb-stat-icon tb-stat-icon-indigo" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
        </span>
    </a>

    <a href="{{ route('announcements.index') }}" class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">Active Notices</span>
            <p class="tb-stat-num">{{ $stats['announcements_count'] }}</p>
            <span class="tb-muted" style="font-size:0.78rem;">Open notice board &rarr;</span>
        </div>
        <span class="tb-stat-icon tb-stat-icon-amber" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        </span>
    </a>

    <a href="{{ route('documents.index') }}" class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">Accessible Documents</span>
            <p class="tb-stat-num">{{ $stats['documents_count'] }}</p>
            <span class="tb-muted" style="font-size:0.78rem;">Open repository &rarr;</span>
        </div>
        <span class="tb-stat-icon tb-stat-icon-emerald" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        </span>
    </a>
</section>

<div class="tb-split-main">
    <section class="tb-card card" aria-labelledby="recent-notices-heading">
        <div class="tb-page-header" style="margin-bottom: 1rem;">
            <div>
                <h2 id="recent-notices-heading" style="margin:0; font-size:1.15rem;">Latest Notice Board</h2>
                <p class="tb-muted" style="margin:0.15rem 0 0; font-size:0.84rem;">Pinned briefings appear first</p>
            </div>
            <a href="{{ route('announcements.index') }}" class="tb-btn tb-btn-secondary tb-btn-sm">View all notices</a>
        </div>

        <div class="tb-grid" style="gap:0.85rem;">
            @forelse ($recentAnnouncements as $announcement)
                <article class="tb-card tb-notice-card tb-notice-{{ $announcement->category }}" style="padding:1rem 1.1rem;">
                    <div style="display:flex; align-items:center; gap:0.4rem; flex-wrap:wrap; margin-bottom:0.4rem;">
                        @if ($announcement->is_pinned)
                            <span class="tb-badge tb-badge-amber">Pinned</span>
                        @endif
                        <span class="tb-badge {{ $announcement->category === 'urgent' ? 'tb-badge-red' : 'tb-badge-teal' }}">
                            {{ ucfirst($announcement->category) }}
                        </span>
                        <span class="tb-badge">{{ $announcement->department?->code ?? 'ALL STAFF' }}</span>
                    </div>
                    <h3 style="margin: 0.15rem 0 0.35rem; font-size: 1.02rem;">
                        <a href="{{ route('announcements.show', $announcement) }}" style="text-decoration:none; color:var(--tb-ink);">
                            {{ $announcement->title }}
                        </a>
                    </h3>
                    <p class="tb-muted" style="margin:0 0 0.55rem; font-size:0.86rem;">
                        {{ \Illuminate\Support\Str::limit($announcement->body, 130) }}
                    </p>
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; font-size:0.8rem;" class="tb-muted">
                        <span>By <strong>{{ $announcement->author?->name ?? 'Staff' }}</strong> &middot; {{ $announcement->published_at?->diffForHumans() ?? $announcement->created_at?->diffForHumans() }}</span>
                        <a href="{{ route('announcements.show', $announcement) }}" style="color:var(--tb-teal); font-weight:600; text-decoration:none;">Read notice &rarr;</a>
                    </div>
                </article>
            @empty
                <p class="tb-muted" style="margin:0;">No announcements posted yet.</p>
            @endforelse
        </div>
    </section>

    <div class="tb-grid" style="gap:1.25rem;">
        <section class="tb-card card" aria-labelledby="recent-docs-heading">
            <div class="tb-page-header" style="margin-bottom: 0.85rem;">
                <div>
                    <h2 id="recent-docs-heading" style="margin:0; font-size:1.1rem;">Recent Documents</h2>
                    <p class="tb-muted" style="margin:0.1rem 0 0; font-size:0.82rem;">Filtered by your department scope</p>
                </div>
                <a href="{{ route('documents.index') }}" class="tb-btn tb-btn-secondary tb-btn-sm">All files</a>
            </div>

            @forelse ($recentDocuments as $document)
                @php
                    $ext = strtoupper((string) pathinfo($document->original_filename, PATHINFO_EXTENSION) ?: 'DOC');
                @endphp
                <div style="padding: 0.75rem 0; border-top: 1px solid var(--tb-border); display:flex; justify-content:space-between; align-items:center; gap:0.75rem;">
                    <div style="display:flex; align-items:center; gap:0.7rem; min-width:0;">
                        <span class="tb-doc-icon" aria-hidden="true">{{ \Illuminate\Support\Str::limit($ext, 4, '') }}</span>
                        <div style="min-width:0;">
                            <div style="font-weight:600; font-size:0.9rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $document->title }}</div>
                            <div class="tb-muted" style="font-size:0.78rem;">
                                {{ $document->formattedSize() }} &middot; {{ $document->department?->code ?? 'All Staff' }}
                            </div>
                        </div>
                    </div>
                    <a href="{{ route('documents.download', $document) }}" class="tb-btn tb-btn-secondary tb-btn-sm">Download</a>
                </div>
            @empty
                <p class="tb-muted" style="margin:0;">No accessible documents uploaded yet.</p>
            @endforelse
        </section>

        <section class="tb-card card" aria-labelledby="infra-status-heading">
            <div style="display:flex; align-items:center; justify-content:space-between; gap:0.5rem; margin-bottom:0.65rem;">
                <h2 id="infra-status-heading" style="margin:0; font-size:1.05rem;">Infrastructure &amp; Supabase</h2>
                @if ($supabaseStatus['reachable'])
                    <span class="tb-badge tb-badge-green"><span class="tb-dot"></span> Reachable</span>
                @elseif ($supabaseMeta['configured'])
                    <span class="tb-badge tb-badge-amber"><span class="tb-dot"></span> Configured</span>
                @else
                    <span class="tb-badge">Local Mode</span>
                @endif
            </div>
            <div style="display:grid; gap:0.45rem; font-size:0.85rem;">
                <div style="display:flex; justify-content:space-between;">
                    <span class="tb-muted">Database Driver</span>
                    <code>{{ strtoupper($supabaseMeta['db_driver']) }}</code>
                </div>
                <div style="display:flex; justify-content:space-between;">
                    <span class="tb-muted">Storage Bucket</span>
                    <code>{{ $supabaseMeta['bucket'] }}</code>
                </div>
                @if ($supabaseMeta['configured'])
                    <div style="font-size:0.78rem; margin-top:0.2rem;" class="tb-muted">
                        Endpoint: <code>{{ $supabaseMeta['url'] }}</code>
                    </div>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection
