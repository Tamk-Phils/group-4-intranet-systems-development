@extends('layouts.app')

@section('title', 'Edit Department — '.$department->name)

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Edit Department: {{ $department->name }}</h1>
        <p class="tb-page-subtitle">Update department code, assigned Department Head, and description.</p>
    </div>
    <a href="{{ route('departments.index') }}" class="tb-btn tb-btn-secondary">&larr; Back to Departments</a>
</div>

<div class="tb-card" style="max-width: 640px;">
    <form method="POST" action="{{ route('departments.update', $department) }}" data-validate="true" novalidate>
        @csrf
        @method('PUT')

        <div class="tb-form-group">
            <label for="name" class="tb-label">Department Name</label>
            <input id="name" name="name" type="text" value="{{ old('name', $department->name) }}" class="tb-input" required>
        </div>

        <div class="tb-form-group">
            <label for="code" class="tb-label">Short Code</label>
            <input id="code" name="code" type="text" value="{{ old('code', $department->code) }}" class="tb-input" required maxlength="20">
        </div>

        @can('assignHead', \App\Models\Department::class)
            <div class="tb-form-group">
                <label for="head_user_id" class="tb-label">Assign Department Head (Super Admin)</label>
                <select id="head_user_id" name="head_user_id" class="tb-select">
                    <option value="">-- Unassigned --</option>
                    @foreach ($headCandidates as $candidate)
                        <option value="{{ $candidate->id }}" @selected(old('head_user_id', $department->head_user_id) == $candidate->id)>
                            {{ $candidate->name }} ({{ $candidate->roleLabel() }})
                        </option>
                    @endforeach
                </select>
            </div>
        @else
            <div class="tb-form-group">
                <label for="head_name" class="tb-label">Department Head Name</label>
                <input id="head_name" name="head_name" type="text" value="{{ old('head_name', $department->head_name) }}" class="tb-input">
            </div>
        @endcan

        <div class="tb-form-group">
            <label for="description" class="tb-label">Description</label>
            <textarea id="description" name="description" rows="3" class="tb-textarea">{{ old('description', $department->description) }}</textarea>
        </div>

        <button type="submit" class="tb-btn tb-btn-primary">Save Department</button>
    </form>
</div>
@endsection
