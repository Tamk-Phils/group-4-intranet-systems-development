@extends('layouts.app')

@section('title', 'Notifications — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Notifications</h1>
        <p class="tb-page-subtitle">You have {{ $unreadCount }} unread {{ \Illuminate\Support\Str::plural('notification', $unreadCount) }}.</p>
    </div>
    @if ($unreadCount > 0)
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="tb-btn tb-btn-primary">Mark All as Read</button>
        </form>
    @endif
</div>

<div class="tb-card tb-card-flush">
    @forelse ($notifications as $notification)
        <div style="padding:1rem 1.25rem; border-bottom:1px solid var(--tb-border); display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; background:{{ $notification->read_at === null ? '#f0fdfa' : '#fff' }};">
            <div>
                <div style="display:flex; align-items:center; gap:0.45rem;">
                    @if ($notification->read_at === null)
                        <span class="tb-badge tb-badge-teal">New</span>
                    @endif
                    <strong>{{ $notification->data['title'] ?? 'Notification' }}</strong>
                </div>
                <p style="margin:0.25rem 0 0.2rem; color:var(--tb-ink-2); font-size:0.9rem;">{{ $notification->data['message'] ?? '' }}</p>
                <span class="tb-muted" style="font-size:0.78rem;">{{ $notification->created_at?->diffForHumans() }}</span>
            </div>
            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                @csrf
                <button type="submit" class="tb-btn tb-btn-secondary tb-btn-sm">
                    {{ filled($notification->data['url'] ?? null) ? 'Open' : 'Mark Read' }}
                </button>
            </form>
        </div>
    @empty
        <p class="tb-muted" style="text-align:center; padding:2rem; margin:0;">No notifications yet.</p>
    @endforelse
</div>

@if ($notifications->hasPages())
    <div style="margin-top: 1rem;">
        {{ $notifications->links() }}
    </div>
@endif
@endsection
