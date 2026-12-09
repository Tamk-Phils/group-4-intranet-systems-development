@extends('layouts.app')

@section('title', 'Edit Announcement — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Edit Announcement</h1>
        <p class="tb-page-subtitle">Update content, visibility tier, status, or attachment.</p>
    </div>
    <a href="{{ route('announcements.show', $announcement) }}" class="tb-btn tb-btn-secondary">Cancel</a>
</div>

<div class="tb-card" style="max-width: 820px;">
    <form method="POST" action="{{ route('announcements.update', $announcement) }}" enctype="multipart/form-data" data-validate="true" novalidate>
        @csrf
        @method('PUT')

        <div class="tb-form-group">
            <label for="title" class="tb-label">Announcement Title</label>
            <input id="title" name="title" type="text" value="{{ old('title', $announcement->title) }}" class="tb-input" required data-minlength="3">
        </div>

        <div class="tb-grid tb-grid-2">
            <div class="tb-form-group">
                <label for="category" class="tb-label">Category</label>
                <select id="category" name="category" class="tb-select" required>
                    @foreach (['general', 'urgent', 'policy', 'event', 'it'] as $cat)
                        <option value="{{ $cat }}" @selected(old('category', $announcement->category) === $cat)>{{ ucfirst($cat) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="tb-form-group">
                <label for="visibility" class="tb-label">Visibility Level</label>
                <select id="visibility" name="visibility" class="tb-select" required>
                    @if ($canPublishOrg || $announcement->visibility === 'organization')
                        <option value="organization" @selected(old('visibility', $announcement->visibility) === 'organization')>Organization-Wide</option>
                    @endif
                    <option value="department" @selected(old('visibility', $announcement->visibility) === 'department')>Department-Specific</option>
                    <option value="private" @selected(old('visibility', $announcement->visibility) === 'private')>Private / Targeted Users</option>
                </select>
            </div>
        </div>

        <div class="tb-grid tb-grid-2">
            <div class="tb-form-group">
                <label for="department_id" class="tb-label">Target Department</label>
                <select id="department_id" name="department_id" class="tb-select">
                    <option value="">-- Select Department --</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected(old('department_id', $announcement->department_id) == $department->id)>
                            {{ $department->name }} ({{ $department->code }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="tb-form-group">
                <label for="status" class="tb-label">Publication Status</label>
                <select id="status" name="status" class="tb-select">
                    <option value="published" @selected(old('status', $announcement->status) === 'published')>Published</option>
                    <option value="draft" @selected(old('status', $announcement->status) === 'draft')>Draft</option>
                    <option value="archived" @selected(old('status', $announcement->status) === 'archived')>Archived</option>
                </select>
            </div>
        </div>

        @php
            $selectedRecipients = old('recipient_ids', $announcement->recipients->pluck('id')->all());
        @endphp
        <div class="tb-form-group">
            <label for="recipient_ids" class="tb-label">Targeted Recipients (if Private)</label>
            <select id="recipient_ids" name="recipient_ids[]" class="tb-select" multiple size="4">
                @foreach ($staffUsers as $staff)
                    <option value="{{ $staff->id }}" @selected(in_array($staff->id, $selectedRecipients))>{{ $staff->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="tb-form-group">
            <label for="body" class="tb-label">Message Body</label>
            <textarea id="body" name="body" rows="6" class="tb-textarea" required data-minlength="5">{{ old('body', $announcement->body) }}</textarea>
        </div>

        <div class="tb-form-group">
            <label for="attachment" class="tb-label">Replace Attachment (Optional)</label>
            <input id="attachment" name="attachment" type="file" class="tb-input">
        </div>

        @can('pin', $announcement)
            <div class="tb-form-group">
                <label style="display:inline-flex; align-items:center; gap:0.45rem; font-size:0.9rem;">
                    <input type="hidden" name="is_pinned" value="0">
                    <input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned', $announcement->is_pinned))>
                    Pin announcement to top
                </label>
            </div>
        @endcan

        <button type="submit" class="tb-btn tb-btn-primary">Update Announcement</button>
    </form>
</div>
@endsection
