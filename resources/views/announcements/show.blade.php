@extends('layouts.app')

@section('title', $announcement->title.' — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <div style="display:flex; gap:0.4rem; flex-wrap:wrap; margin-bottom:0.4rem;">
            @if ($announcement->is_pinned)
                <span class="tb-badge tb-badge-amber">Pinned</span>
            @endif
            <span class="tb-badge tb-badge-blue">{{ ucfirst($announcement->category) }}</span>
            <span class="tb-badge">{{ $announcement->department?->name ?? 'All Staff' }}</span>
        </div>
        <h1 class="tb-page-title">{{ $announcement->title }}</h1>
        <p class="tb-muted" style="margin:0.25rem 0 0;">
            By {{ $announcement->author?->name ?? 'Staff' }}
            @if ($announcement->author?->job_title)
                ({{ $announcement->author->job_title }})
            @endif
            &middot; {{ $announcement->published_at?->format('M d, Y H:i') ?? $announcement->created_at?->format('M d, Y H:i') }}
        </p>
    </div>

    <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
        <a href="{{ route('announcements.index') }}" class="tb-btn tb-btn-secondary">Back to Notice Board</a>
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

<article class="tb-card" style="margin-bottom: 1.5rem;">
    <div style="white-space: pre-line;">{{ $announcement->body }}</div>
</article>

<section aria-labelledby="comments-heading">
    <h2 id="comments-heading" style="font-size:1.15rem; margin-bottom:0.75rem;">Comments &amp; Acknowledgments</h2>

    <div class="tb-card" style="margin-bottom: 1rem;">
        <form id="ajax-comment-form" method="POST" action="{{ route('announcements.comments.store', $announcement) }}" novalidate>
            @csrf
            <div class="tb-form-group" style="margin-bottom:0.75rem;">
                <label for="comment-body" class="tb-label">Add a Comment</label>
                <textarea id="comment-body" name="body" rows="3" class="tb-textarea" required placeholder="Acknowledge or reply to this announcement..."></textarea>
            </div>
            <p id="ajax-comment-status" class="tb-muted" style="display:none; color: var(--tb-success); margin: 0 0 0.5rem;" role="status"></p>
            <button type="submit" class="tb-btn tb-btn-primary tb-btn-sm">Post Comment</button>
        </form>
    </div>

    <div id="comments-list">
        @forelse ($announcement->comments as $comment)
            <div class="tb-card" style="margin-bottom: 0.75rem;">
                <div class="tb-muted" style="margin-bottom: 0.25rem;">
                    <strong>{{ $comment->author?->name ?? 'Staff' }}</strong> &middot; {{ $comment->created_at?->diffForHumans() }}
                </div>
                <p style="margin:0;">{{ $comment->body }}</p>
            </div>
        @empty
            <p id="comments-empty" class="tb-muted">No comments yet. Be the first to acknowledge.</p>
        @endforelse
    </div>
</section>
@endsection
