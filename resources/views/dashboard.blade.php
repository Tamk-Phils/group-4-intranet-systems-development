@extends('layouts.app')

@section('title', 'Dashboard — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Welcome back, {{ auth()->user()->name }}</h1>
        <p class="tb-muted" style="margin:0.25rem 0 0;">
            Internal company directory, notice board, and shared policy hub.
        </p>
    </div>
    <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
        <a href="{{ route('announcements.create') }}" class="tb-btn tb-btn-primary">+ Post Announcement</a>
        <a href="{{ route('documents.index') }}#upload-document" class="tb-btn tb-btn-secondary">Upload Document</a>
    </div>
</div>

<div class="tb-grid tb-grid-4" style="margin-bottom: 1.5rem;">
    <div class="tb-card">
        <span class="tb-muted">Active Staff</span>
        <p class="tb-stat-num">{{ $stats['employees_count'] }}</p>
    </div>
    <div class="tb-card">
        <span class="tb-muted">Departments</span>
        <p class="tb-stat-num">{{ $stats['departments_count'] }}</p>
    </div>
    <div class="tb-card">
        <span class="tb-muted">Active Notices</span>
        <p class="tb-stat-num">{{ $stats['announcements_count'] }}</p>
    </div>
    <div class="tb-card">
        <span class="tb-muted">Shared Documents</span>
        <p class="tb-stat-num">{{ $stats['documents_count'] }}</p>
    </div>
</div>

<div class="tb-card" style="margin-bottom: 1.5rem; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.75rem;">
    <div>
        <strong>Supabase & Persistence Status</strong>
        <p class="tb-muted" style="margin: 0.2rem 0 0;">
            Active DB Driver: <code>{{ strtoupper($supabaseMeta['db_driver']) }}</code>
            @if ($supabaseMeta['configured'])
                &middot; Project: <code>{{ $supabaseMeta['url'] }}</code>
            @endif
        </p>
    </div>
    <div>
        @if ($supabaseStatus['reachable'])
            <span class="tb-badge tb-badge-green">Supabase Reachable</span>
        @elseif ($supabaseMeta['configured'])
            <span class="tb-badge tb-badge-amber">Supabase Configured ({{ $supabaseStatus['message'] }})</span>
        @else
            <span class="tb-badge">Local Mode</span>
        @endif
    </div>
</div>

<div class="tb-grid tb-grid-2">
    <section class="tb-card" aria-labelledby="recent-notices-heading">
        <div class="tb-page-header" style="margin-bottom: 0.75rem;">
            <h2 id="recent-notices-heading" style="margin:0; font-size:1.15rem;">Latest Notice Board</h2>
            <a href="{{ route('announcements.index') }}" style="font-size:0.88rem; color:var(--tb-primary);">View all</a>
        </div>

        @forelse ($recentAnnouncements as $announcement)
            <article style="padding: 0.75rem 0; border-top: 1px solid var(--tb-border);">
                <div style="display:flex; align-items:center; gap:0.4rem; flex-wrap:wrap; margin-bottom:0.25rem;">
                    @if ($announcement->is_pinned)
                        <span class="tb-badge tb-badge-amber">Pinned</span>
                    @endif
                    <span class="tb-badge tb-badge-blue">{{ ucfirst($announcement->category) }}</span>
                    @if ($announcement->department)
                        <span class="tb-badge">{{ $announcement->department->code }}</span>
                    @endif
                </div>
                <h3 style="margin: 0.2rem 0; font-size: 1rem;">
                    <a href="{{ route('announcements.show', $announcement) }}" style="color: var(--tb-text); text-decoration:none;">
                        {{ $announcement->title }}
                    </a>
                </h3>
                <p class="tb-muted" style="margin:0; font-size:0.85rem;">
                    By {{ $announcement->author?->name ?? 'Staff' }} &middot; {{ $announcement->published_at?->diffForHumans() ?? $announcement->created_at?->diffForHumans() }}
                </p>
            </article>
        @empty
            <p class="tb-muted">No announcements posted yet.</p>
        @endforelse
    </section>

    <section class="tb-card" aria-labelledby="recent-docs-heading">
        <div class="tb-page-header" style="margin-bottom: 0.75rem;">
            <h2 id="recent-docs-heading" style="margin:0; font-size:1.15rem;">Recently Shared Documents</h2>
            <a href="{{ route('documents.index') }}" style="font-size:0.88rem; color:var(--tb-primary);">View all</a>
        </div>

        @forelse ($recentDocuments as $document)
            <div style="padding: 0.75rem 0; border-top: 1px solid var(--tb-border); display:flex; justify-content:space-between; align-items:center; gap:0.75rem;">
                <div>
                    <div style="font-weight:600;">{{ $document->title }}</div>
                    <div class="tb-muted" style="font-size:0.82rem;">
                        {{ $document->original_filename }} &middot; {{ $document->formattedSize() }} &middot; {{ ucfirst($document->category) }}
                    </div>
                </div>
                <a href="{{ route('documents.download', $document) }}" class="tb-btn tb-btn-secondary tb-btn-sm">Download</a>
            </div>
        @empty
            <p class="tb-muted">No shared documents uploaded yet.</p>
        @endforelse
    </section>
</div>
@endsection
