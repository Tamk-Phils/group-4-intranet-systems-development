@extends('layouts.app')

@section('title', 'Dashboard — TeamBoard')

@section('content')
<section class="tb-hero-banner" aria-label="Employee workspace">
    <div>
        <div class="tb-hero-kicker">
            <span class="tb-dot"></span>
            <span>{{ now()->format('l, M j, Y') }} &middot; {{ $user->department?->name ?? 'General Staff' }}</span>
        </div>
        <h1 class="tb-hero-title">Welcome back, {{ $user->name }}</h1>
        <p class="tb-hero-sub">
            Stay up to date with organization-wide and departmental announcements, access shared documents, and track your requests.
        </p>
    </div>

    <div style="display:flex; gap:0.6rem; flex-wrap:wrap;">
        <a href="{{ route('requests.create') }}" class="tb-btn tb-btn-light">+ Submit Request</a>
        <a href="{{ route('employees.index') }}" class="tb-btn tb-btn-ghost-light">Staff Directory</a>
    </div>
</section>

<div class="tb-split-main">
    <div class="tb-grid" style="gap:1.25rem;">
        <section class="tb-card card" aria-labelledby="org-notices-heading">
            <div class="tb-page-header" style="margin-bottom: 0.9rem;">
                <div>
                    <h2 id="org-notices-heading" style="margin:0; font-size:1.15rem;">Organization-Wide Announcements</h2>
                    <p class="tb-muted" style="margin:0.15rem 0 0; font-size:0.82rem;">Official updates for all staff</p>
                </div>
                <a href="{{ route('announcements.index') }}" class="tb-btn tb-btn-secondary tb-btn-sm">View all</a>
            </div>

            <div class="tb-grid" style="gap:0.8rem;">
                @forelse ($orgAnnouncements as $announcement)
                    <article class="tb-card tb-notice-card tb-notice-{{ $announcement->category }}" style="padding:0.95rem 1.05rem;">
                        <div style="display:flex; gap:0.35rem; flex-wrap:wrap; margin-bottom:0.35rem;">
                            @if ($announcement->is_pinned)
                                <span class="tb-badge tb-badge-amber">Pinned</span>
                            @endif
                            <span class="tb-badge tb-badge-teal">{{ ucfirst($announcement->category) }}</span>
                        </div>
                        <h3 style="margin:0.15rem 0 0.3rem; font-size:1rem;">
                            <a href="{{ route('announcements.show', $announcement) }}" style="text-decoration:none;">{{ $announcement->title }}</a>
                        </h3>
                        <p class="tb-muted" style="margin:0; font-size:0.84rem;">
                            By {{ $announcement->author?->name ?? 'Staff' }} &middot; {{ $announcement->published_at?->diffForHumans() ?? $announcement->created_at?->diffForHumans() }}
                        </p>
                    </article>
                @empty
                    <p class="tb-muted" style="margin:0;">No organization-wide announcements right now.</p>
                @endforelse
            </div>
        </section>

        <section class="tb-card card" aria-labelledby="dept-notices-heading">
            <div class="tb-page-header" style="margin-bottom: 0.9rem;">
                <div>
                    <h2 id="dept-notices-heading" style="margin:0; font-size:1.15rem;">My Department &amp; Targeted Notices</h2>
                    <p class="tb-muted" style="margin:0.15rem 0 0; font-size:0.82rem;">Updates specific to {{ $user->department?->name ?? 'you' }}</p>
                </div>
            </div>

            @forelse ($deptAnnouncements as $announcement)
                <div style="padding:0.75rem 0; border-top:1px solid var(--tb-border);">
                    <span class="tb-badge tb-badge-indigo">{{ $announcement->visibilityLabel() }}</span>
                    <h3 style="margin:0.3rem 0 0.2rem; font-size:0.98rem;">
                        <a href="{{ route('announcements.show', $announcement) }}" style="text-decoration:none;">{{ $announcement->title }}</a>
                    </h3>
                    <div class="tb-muted" style="font-size:0.8rem;">{{ $announcement->author?->name }} &middot; {{ $announcement->created_at?->diffForHumans() }}</div>
                </div>
            @empty
                <p class="tb-muted" style="margin:0;">No departmental or targeted notices right now.</p>
            @endforelse
        </section>
    </div>

    <div class="tb-grid" style="gap:1.25rem;">
        <section class="tb-card card">
            <div class="tb-page-header" style="margin-bottom:0.8rem;">
                <h2 style="margin:0; font-size:1.08rem;">Personal Notifications</h2>
                <a href="{{ route('notifications.index') }}" class="tb-btn tb-btn-secondary tb-btn-sm">All ({{ $unreadNotificationsCount }})</a>
            </div>
            @forelse ($recentNotifications as $notification)
                <div style="padding:0.6rem 0; border-top:1px solid var(--tb-border); font-size:0.84rem;">
                    <strong>{{ $notification->data['title'] ?? 'Notification' }}</strong>
                    <div class="tb-muted" style="font-size:0.78rem;">{{ $notification->data['message'] ?? '' }}</div>
                </div>
            @empty
                <p class="tb-muted" style="margin:0;">You're all caught up.</p>
            @endforelse
        </section>

        <section class="tb-card card">
            <div class="tb-page-header" style="margin-bottom:0.8rem;">
                <h2 style="margin:0; font-size:1.08rem;">Available Documents</h2>
                <a href="{{ route('documents.index') }}" class="tb-btn tb-btn-secondary tb-btn-sm">Repository</a>
            </div>
            @forelse ($availableDocuments as $document)
                <div style="padding:0.6rem 0; border-top:1px solid var(--tb-border); display:flex; justify-content:space-between; align-items:center; gap:0.5rem;">
                    <div style="min-width:0;">
                        <div style="font-weight:600; font-size:0.88rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $document->title }}</div>
                        <div class="tb-muted" style="font-size:0.76rem;">{{ $document->accessLabel() }} &middot; {{ $document->formattedSize() }}</div>
                    </div>
                    <a href="{{ route('documents.download', $document) }}" class="tb-btn tb-btn-secondary tb-btn-sm">Download</a>
                </div>
            @empty
                <p class="tb-muted" style="margin:0;">No documents available yet.</p>
            @endforelse
        </section>

        <section class="tb-card card">
            <div class="tb-page-header" style="margin-bottom:0.8rem;">
                <h2 style="margin:0; font-size:1.08rem;">My Submitted Requests</h2>
                <a href="{{ route('requests.create') }}" class="tb-btn tb-btn-primary tb-btn-sm">+ New</a>
            </div>
            @forelse ($myRequests as $req)
                <div style="padding:0.55rem 0; border-top:1px solid var(--tb-border); display:flex; justify-content:space-between; align-items:center;">
                    <a href="{{ route('requests.show', $req) }}" style="font-weight:600; font-size:0.86rem; text-decoration:none;">{{ $req->subject }}</a>
                    <span class="tb-badge {{ $req->status === 'approved' ? 'tb-badge-green' : ($req->status === 'rejected' ? 'tb-badge-red' : 'tb-badge-amber') }}">
                        {{ ucfirst($req->status) }}
                    </span>
                </div>
            @empty
                <p class="tb-muted" style="margin:0;">You haven't submitted any requests yet.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
