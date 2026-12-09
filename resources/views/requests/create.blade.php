@extends('layouts.app')

@section('title', 'Submit Request — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Submit Staff Request</h1>
        <p class="tb-page-subtitle">Send a formal request to your Department Head or Administrators.</p>
    </div>
    <a href="{{ route('requests.index') }}" class="tb-btn tb-btn-secondary">&larr; Back to Requests</a>
</div>

<div class="tb-card" style="max-width: 720px;">
    <form method="POST" action="{{ route('requests.store') }}" data-validate="true" novalidate>
        @csrf

        <div class="tb-grid tb-grid-2">
            <div class="tb-form-group">
                <label for="type" class="tb-label">Request Type</label>
                <select id="type" name="type" class="tb-select" required>
                    <option value="general" @selected(old('type') === 'general')>General Request</option>
                    <option value="leave" @selected(old('type') === 'leave')>Leave Request</option>
                    <option value="equipment" @selected(old('type') === 'equipment')>Equipment / Supplies</option>
                    <option value="document_access" @selected(old('type') === 'document_access')>Document Access</option>
                    <option value="it_support" @selected(old('type') === 'it_support')>IT Support</option>
                </select>
            </div>

            <div class="tb-form-group">
                <label for="department_id" class="tb-label">Target Department</label>
                <select id="department_id" name="department_id" class="tb-select">
                    <option value="">Use My Department ({{ auth()->user()->department?->name ?? 'None' }})</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected(old('department_id', auth()->user()->department_id) == $department->id)>
                            {{ $department->name }} ({{ $department->code }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="tb-form-group">
            <label for="subject" class="tb-label">Subject</label>
            <input id="subject" name="subject" type="text" value="{{ old('subject') }}" class="tb-input" required data-minlength="3">
        </div>

        <div class="tb-form-group">
            <label for="description" class="tb-label">Details</label>
            <textarea id="description" name="description" rows="5" class="tb-textarea" required data-minlength="10">{{ old('description') }}</textarea>
        </div>

        <button type="submit" class="tb-btn tb-btn-primary">Submit Request</button>
    </form>
</div>
@endsection
