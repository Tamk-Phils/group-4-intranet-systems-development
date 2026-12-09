@extends('layouts.app')

@section('title', 'Post Announcement — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Post New Announcement</h1>
        <p class="tb-page-subtitle">Publish a company-wide or department-specific briefing to the notice board.</p>
    </div>
    <a href="{{ route('announcements.index') }}" class="tb-btn tb-btn-secondary">&larr; Back to Notice Board</a>
</div>

<div class="tb-card" style="max-width: 780px;">
    <form method="POST" action="{{ route('announcements.store') }}" data-validate="true" novalidate>
        @csrf

        <div class="tb-form-group">
            <label for="title" class="tb-label">Announcement Title</label>
            <input id="title" name="title" type="text" value="{{ old('title') }}" class="tb-input" placeholder="e.g. Scheduled Intranet Maintenance Window" required data-minlength="3">
        </div>

        <div class="tb-grid tb-grid-2">
            <div class="tb-form-group">
                <label for="category" class="tb-label">Category</label>
                <select id="category" name="category" class="tb-select" required>
                    @foreach (['general', 'urgent', 'policy', 'event', 'it'] as $cat)
                        <option value="{{ $cat }}" @selected(old('category', 'general') === $cat)>{{ ucfirst($cat) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="tb-form-group">
                <label for="department_id" class="tb-label">Target Audience</label>
                <select id="department_id" name="department_id" class="tb-select">
                    <option value="">All Employees (Company-Wide)</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>
                            {{ $department->name }} ({{ $department->code }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="tb-form-group">
            <label for="body" class="tb-label">Message Body</label>
            <textarea id="body" name="body" rows="6" class="tb-textarea" required data-minlength="5">{{ old('body') }}</textarea>
        </div>

        <div class="tb-grid tb-grid-2">
            <div class="tb-form-group">
                <label for="expires_at" class="tb-label">Expiration Date (Optional)</label>
                <input id="expires_at" name="expires_at" type="datetime-local" value="{{ old('expires_at') }}" class="tb-input">
            </div>

            @if (auth()->user()->isManagerOrAdmin())
                <div class="tb-form-group" style="display:flex; align-items:center; padding-top:1.6rem;">
                    <label style="display:inline-flex; align-items:center; gap:0.45rem; font-size:0.9rem;">
                        <input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned'))>
                        Pin announcement to top
                    </label>
                </div>
            @endif
        </div>

        <button type="submit" class="tb-btn tb-btn-primary">Publish Announcement</button>
    </form>
</div>
@endsection
