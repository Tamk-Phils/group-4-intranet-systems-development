@extends('layouts.app')

@section('title', 'Post Announcement — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Post New Announcement</h1>
        <p class="tb-page-subtitle">Select visibility scope, publication status, and optional attachment.</p>
    </div>
    <a href="{{ route('announcements.index') }}" class="tb-btn tb-btn-secondary">&larr; Back to Notice Board</a>
</div>

<div class="tb-card" style="max-width: 820px;">
    <form method="POST" action="{{ route('announcements.store') }}" enctype="multipart/form-data" data-validate="true" novalidate>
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
                <label for="visibility" class="tb-label">Visibility Level</label>
                <select id="visibility" name="visibility" class="tb-select" required>
                    @if ($canPublishOrg)
                        <option value="organization" @selected(old('visibility', 'organization') === 'organization')>Organization-Wide (All Authorized Staff)</option>
                    @endif
                    <option value="department" @selected(old('visibility', $canPublishOrg ? 'organization' : 'department') === 'department')>Department-Specific</option>
                    <option value="private" @selected(old('visibility') === 'private')>Private / Targeted Users</option>
                </select>
            </div>
        </div>

        <div class="tb-grid tb-grid-2">
            <div class="tb-form-group">
                <label for="department_id" class="tb-label">Target Department (if Department-Specific)</label>
                <select id="department_id" name="department_id" class="tb-select">
                    <option value="">-- Select Department --</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected(old('department_id', auth()->user()->department_id) == $department->id)>
                            {{ $department->name }} ({{ $department->code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="tb-form-group">
                <label for="status" class="tb-label">Publication Status</label>
                <select id="status" name="status" class="tb-select">
                    <option value="published" @selected(old('status', 'published') === 'published')>Submit / Publish</option>
                    <option value="draft" @selected(old('status') === 'draft')>Save as Draft</option>
                </select>
            </div>
        </div>

        <div class="tb-form-group">
            <label for="recipient_ids" class="tb-label">Targeted Recipients (if Private / Targeted)</label>
            <select id="recipient_ids" name="recipient_ids[]" class="tb-select" multiple size="4">
                @foreach ($staffUsers as $staff)
                    <option value="{{ $staff->id }}" @selected(in_array($staff->id, old('recipient_ids', [])))>
                        {{ $staff->name }}
                    </option>
                @endforeach
            </select>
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

            <div class="tb-form-group">
                <label for="attachment" class="tb-label">Attachment (Optional, max 5 MB)</label>
                <input id="attachment" name="attachment" type="file" class="tb-input">
            </div>
        </div>

        @if (auth()->user()->isAdmin())
            <div class="tb-form-group">
                <label style="display:inline-flex; align-items:center; gap:0.45rem; font-size:0.9rem;">
                    <input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned'))>
                    Pin announcement to top
                </label>
            </div>
        @endif

        <button type="submit" class="tb-btn tb-btn-primary">Save &amp; Publish Announcement</button>
    </form>
</div>
@endsection
