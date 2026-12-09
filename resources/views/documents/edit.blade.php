@extends('layouts.app')

@section('title', 'Edit Document — '.$document->title)

@section('content')
@php
    $currentScope = $document->is_public_to_staff
        ? 'all_staff'
        : ($document->department_id !== null ? 'department_only' : 'private');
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
            <label for="access_scope" class="tb-label">Who Can View &amp; Download</label>
            <select id="access_scope" name="access_scope" class="tb-select" required>
                <option value="all_staff" @selected(old('access_scope', $currentScope) === 'all_staff')>All Staff (Public within Intranet)</option>
                <option value="department_only" @selected(old('access_scope', $currentScope) === 'department_only')>Department Only (Restricted to selected department)</option>
                <option value="private" @selected(old('access_scope', $currentScope) === 'private')>Private (Uploader &amp; Admins only)</option>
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
