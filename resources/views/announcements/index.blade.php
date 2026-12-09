@extends('layouts.app')

@section('title', 'Notice Board — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Internal Notice Board</h1>
        <p class="tb-page-subtitle">Organization-wide briefings, departmental notices, and targeted updates.</p>
    </div>
    @can('create', \App\Models\Announcement::class)
        <a href="{{ route('announcements.create') }}" class="tb-btn tb-btn-primary">+ Post Announcement</a>
    @endcan
</div>

<div class="tb-filter-pills" role="navigation" aria-label="Filter announcements by category">
    <a href="{{ route('announcements.index', array_filter(['q' => $search, 'department_id' => $selectedDepartment, 'status' => $selectedStatus])) }}" class="tb-pill {{ $selectedCategory === '' ? 'active' : '' }}">All Notices</a>
    @foreach (['general', 'urgent', 'policy', 'event', 'it'] as $cat)
        <a href="{{ route('announcements.index', array_filter(['category' => $cat, 'q' => $search, 'department_id' => $selectedDepartment, 'status' => $selectedStatus])) }}" class="tb-pill {{ $selectedCategory === $cat ? 'active' : '' }}">
            {{ ucfirst($cat) }}
        </a>
    @endforeach
</div>

<div class="tb-card" style="margin-bottom: 1.25rem;">
    <form method="GET" action="{{ route('announcements.index') }}" style="display:flex; gap:0.85rem; flex-wrap:wrap; align-items:end;">
        <div style="flex:2; min-width:200px;">
            <label for="q" class="tb-label">Search Notices</label>
            <input id="q" name="q" type="search" value="{{ $search }}" class="tb-input" placeholder="Search title or content...">
        </div>
        <div style="flex:1; min-width:150px;">
            <label for="category" class="tb-label">Category</label>
            <select id="category" name="category" class="tb-select">
                <option value="">All Categories</option>
                @foreach (['general', 'urgent', 'policy', 'event', 'it'] as $cat)
                    <option value="{{ $cat }}" @selected($selectedCategory === $cat)>{{ ucfirst($cat) }}</option>
                @endforeach
            </select>
        </div>
        <div style="flex:1; min-width:150px;">
            <label for="department_id" class="tb-label">Department</label>
            <select id="department_id" name="department_id" class="tb-select">
                <option value="">All Departments</option>
                @foreach ($departments as $department)
                    <option value="{{ $department->id }}" @selected((string) $selectedDepartment === (string) $department->id)>
                        {{ $department->name }} ({{ $department->code }})
                    </option>
                @endforeach
            </select>
        </div>
        @if (auth()->user()->isManagerOrAdmin())
            <div style="flex:1; min-width:130px;">
                <label for="status" class="tb-label">Status</label>
                <select id="status" name="status" class="tb-select">
                    <option value="">Active</option>
                    <option value="published" @selected($selectedStatus === 'published')>Published</option>
                    <option value="pending" @selected($selectedStatus === 'pending')>Pending</option>
                    <option value="draft" @selected($selectedStatus === 'draft')>Draft</option>
                    <option value="archived" @selected($selectedStatus === 'archived')>Archived</option>
                </select>
            </div>
        @endif
        <div style="display:flex; gap:0.5rem;">
            <button type="submit" class="tb-btn tb-btn-navy">Filter</button>
            <a href="{{ route('announcements.index') }}" class="tb-btn tb-btn-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="tb-grid" style="gap: 1rem;">
    @forelse ($announcements as $announcement)
        <article class="tb-card card notice-card tb-notice-card tb-notice-{{ $announcement->category }}">
            <div style="display:flex; justify-content:space-between; align-items:start; gap:1rem; flex-wrap:wrap;">
                <div style="flex:1; min-width:240px;">
                    <div style="display:flex; gap:0.4rem; flex-wrap:wrap; margin-bottom:0.45rem;">
                        @if ($announcement->status !== 'published')
                            <span class="tb-badge tb-badge-amber">{{ ucfirst($announcement->status) }}</span>
                        @endif
                        @if ($announcement->is_pinned)
                            <span class="tb-badge tb-badge-amber">Pinned</span>
                        @endif
                        <span class="tb-badge {{ $announcement->category === 'urgent' ? 'tb-badge-red' : 'tb-badge-teal' }}">
                            {{ ucfirst($announcement->category) }}
                        </span>
                        <span class="tb-badge tb-badge-indigo">{{ $announcement->visibilityLabel() }}</span>
                    </div>
                    <h2 style="margin:0.15rem 0 0.4rem; font-size:1.18rem;">
                        <a href="{{ route('announcements.show', $announcement) }}" style="color:var(--tb-ink); text-decoration:none;">
                            {{ $announcement->title }}
                        </a>
                    </h2>
                    <p style="margin:0 0 0.7rem; color:var(--tb-ink-2); font-size:0.93rem;">{{ \Illuminate\Support\Str::limit($announcement->body, 220) }}</p>
                    <div class="tb-muted" style="font-size:0.82rem;">
                        Posted by <strong>{{ $announcement->author?->name ?? 'Staff' }}</strong>
                        ({{ $announcement->author?->roleLabel() ?? 'Staff' }})
                        &middot; {{ $announcement->published_at?->diffForHumans() ?? $announcement->created_at?->diffForHumans() }}
                        &middot; {{ $announcement->comments_count }} {{ \Illuminate\Support\Str::plural('comment', $announcement->comments_count) }}
                    </div>
                </div>
                <a href="{{ route('announcements.show', $announcement) }}" class="tb-btn tb-btn-secondary tb-btn-sm">Read More &rarr;</a>
            </div>
        </article>
    @empty
        <div class="tb-card">
            <p class="tb-muted" style="margin:0; text-align:center; padding:1rem;">No announcements found in your visibility scope.</p>
        </div>
    @endforelse
</div>

@if ($announcements->hasPages())
    <div style="margin-top: 1.25rem;">
        {{ $announcements->links() }}
    </div>
@endif
@endsection
