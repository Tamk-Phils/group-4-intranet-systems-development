@extends('layouts.app')

@section('title', 'Edit Document — '.$document->title)

@section('content')
@php
    $selectedUsers = old('allowed_user_ids', $document->allowedUsers->pluck('id')->all());
@endphp

<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Edit Document Settings</h1>
        <p class="tb-page-subtitle">Update metadata, category, department tag, or access visibility for <code>{{ $document->original_filename }}</code>.</p>
    </div>
    <a href="{{ route('documents.index') }}" class="tb-btn tb-btn-secondary">&larr; Back to Documents</a>
</div>

<div class="tb-card" style="max-width: 720px;">
    <form method="POST" action="{{ route('documents.update', $document) }}" data-validate="true" novalidate>
        @csrf
        @method('PUT')

        <div class="tb-form-group">
            <label for="title" class="tb-label">Document Title</label>
            <input id="title" name="title" type="text" value="{{ old('title', $document->title) }}" class="tb-input" required data-minlength="2">
        </div>

        <div class="tb-grid tb-grid-2">
            <div class="tb-form-group">
                <label for="category" class="tb-label">Category</label>
                <select id="category" name="category" class="tb-select" required>
                    @foreach (['policy', 'handbook', 'template', 'report', 'other'] as $cat)
                        <option value="{{ $cat }}" @selected(old('category', $document->category) === $cat)>{{ ucfirst($cat) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="tb-form-group">
                <label for="department_id" class="tb-label">Department</label>
                <select id="department_id" name="department_id" class="tb-select">
                    <option value="">General / All</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected(old('department_id', $document->department_id) == $department->id)>
                            {{ $department->name }} ({{ $department->code }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="tb-form-group">
            <label for="visibility" class="tb-label">Visibility Level</label>
            <select id="visibility" name="visibility" class="tb-select" required>
                <option value="organization" @selected(old('visibility', $document->visibility) === 'organization')>Organization-Wide</option>
                <option value="department" @selected(old('visibility', $document->visibility) === 'department')>Department-Only</option>
                <option value="selected_users" @selected(old('visibility', $document->visibility) === 'selected_users')>Selected Users Only</option>
                @if (auth()->user()->isAdmin())
                    <option value="admins_only" @selected(old('visibility', $document->visibility) === 'admins_only')>Administrators Only</option>
                @endif
            </select>
        </div>

        <div class="tb-form-group">
            <label for="allowed_user_ids" class="tb-label">Selected Users (if Selected Users Only)</label>
            <select id="allowed_user_ids" name="allowed_user_ids[]" class="tb-select" multiple size="4">
                @foreach ($staffUsers as $staff)
                    <option value="{{ $staff->id }}" @selected(in_array($staff->id, $selectedUsers))>{{ $staff->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="tb-form-group">
            <label for="description" class="tb-label">Description</label>
            <textarea id="description" name="description" rows="3" class="tb-textarea">{{ old('description', $document->description) }}</textarea>
        </div>

        <button type="submit" class="tb-btn tb-btn-primary">Save Document Settings</button>
    </form>
</div>
@endsection
