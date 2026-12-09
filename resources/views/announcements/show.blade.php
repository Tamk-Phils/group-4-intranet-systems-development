@extends('layouts.app')

@section('title', $announcement->title.' — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <div style="display:flex; gap:0.4rem; flex-wrap:wrap; margin-bottom:0.45rem;">
            @if ($announcement->approval_status === 'pending')
                <span class="tb-badge tb-badge-amber">Pending Admin Approval</span>
            @elseif ($announcement->approval_status === 'rejected')
                <span class="tb-badge tb-badge-red">Declined</span>
            @endif
            @if ($announcement->is_pinned)
                <span class="tb-badge tb-badge-amber">Pinned</span>
            @endif
            <span class="tb-badge {{ $announcement->category === 'urgent' ? 'tb-badge-red' : 'tb-badge-teal' }}">{{ ucfirst($announcement->category) }}</span>
            <span class="tb-badge tb-badge-indigo">{{ $announcement->department?->name ?? 'All Staff' }}</span>
        </div>
        <h1 class="tb-page-title">{{ $announcement->title }}</h1>
        <p class="tb-page-subtitle">
            By <strong>{{ $announcement->author?->name ?? 'Staff' }}</strong>
            @if ($announcement->author?->job_title)
                ({{ $announcement->author->job_title }})
            @endif
            &middot; {{ $announcement->published_at?->format('M d, Y H:i') ?? $announcement->created_at?->format('M d, Y H:i') }}
        </p>
    </div>

    <div class="no-print" style="display:flex; gap:0.5rem; flex-wrap:wrap;">
        <button type="button" onclick="window.print()" class="tb-btn tb-btn-secondary">Print Notice</button>
        <a href="{{ route('announcements.index') }}" class="tb-btn tb-btn-secondary">&larr; Notice Board</a>
        @if (auth()->user()->isManagerOrAdmin())
            @if ($announcement->approval_status !== 'approved')
                <form method="POST" action="{{ route('admin.announcements.approve', $announcement) }}">
                    @csrf
                    <button type="submit" class="tb-btn tb-btn-primary">Approve &amp; Publish</button>
                </form>
            @endif
            <form method="POST" action="{{ route('announcements.pin', $announcement) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="tb-btn tb-btn-secondary">
                    {{ $announcement->is_pinned ? 'Unpin' : 'Pin to Top' }}
                </button>
            </form>
        @endif
        @if (auth()->user()->isManagerOrAdmin() || auth()->id() === $announcement->user_id)
            <a href="{{ route('announcements.edit', $announcement) }}" class="tb-btn tb-btn-primary">Edit</a>
            <form method="POST" action="{{ route('announcements.destroy', $announcement) }}" onsubmit="return confirm('Delete this announcement?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="tb-btn tb-btn-danger">Delete</button>
            </form>
        @endif
    </div>
</div>

<article class="tb-card card notice-card tb-notice-card tb-notice-{{ $announcement->category }}" style="margin-bottom: 1.5rem; padding: 1.5rem;">
    <div style="white-space: pre-line; font-size: 0.98rem; line-height: 1.7; color: var(--tb-ink);">{{ $announcement->body }}</div>
</article>

<section aria-labelledby="comments-heading">
    <h2 id="comments-heading" style="font-size:1.15rem; margin-bottom:0.85rem;">Comments &amp; Acknowledgments</h2>

    <div class="tb-card no-print" style="margin-bottom: 1rem;">
        <form id="ajax-comment-form" method="POST" action="{{ route('announcements.comments.store', $announcement) }}" novalidate>
            @csrf
            <div class="tb-form-group" style="margin-bottom:0.75rem;">
                <label for="comment-body" class="tb-label">Add a Comment or Acknowledgment</label>
                <textarea id="comment-body" name="body" rows="3" class="tb-textarea" required placeholder="Acknowledge or reply to this announcement..."></textarea>
            </div>
            <p id="ajax-comment-status" class="tb-muted" style="display:none; color: var(--tb-success); margin: 0 0 0.5rem; font-weight:600;" role="status"></p>
            <button type="submit" class="tb-btn tb-btn-primary tb-btn-sm">Post Comment</button>
        </form>
    </div>

    <div id="comments-list">
        @forelse ($announcement->comments as $comment)
            <div class="tb-card card" style="margin-bottom: 0.75rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom: 0.3rem;">
                    <div class="tb-muted">
                        <strong style="color:var(--tb-ink);">{{ $comment->author?->name ?? 'Staff' }}</strong> &middot; {{ $comment->created_at?->diffForHumans() }}
                    </div>
                    @if (auth()->user()->isManagerOrAdmin() || auth()->id() === $comment->user_id)
                        <form method="POST" action="{{ route('announcements.comments.destroy', [$announcement, $comment]) }}" class="no-print" onsubmit="return confirm('Remove this comment?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="tb-btn tb-btn-secondary tb-btn-sm">Delete</button>
                        </form>
                    @endif
                </div>
                <p style="margin:0;">{{ $comment->body }}</p>
            </div>
        @empty
            <p id="comments-empty" class="tb-muted">No comments yet. Be the first to acknowledge.</p>
        @endforelse
    </div>
</section>
@endsection
