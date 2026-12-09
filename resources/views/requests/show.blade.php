@extends('layouts.app')

@section('title', $staffRequest->subject.' — Request Details')

@section('content')
<div class="tb-page-header">
    <div>
        <div style="display:flex; gap:0.4rem; margin-bottom:0.4rem;">
            <span class="tb-badge tb-badge-indigo">{{ ucfirst(str_replace('_', ' ', $staffRequest->type)) }}</span>
            <span class="tb-badge {{ $staffRequest->status === 'approved' ? 'tb-badge-green' : ($staffRequest->status === 'rejected' ? 'tb-badge-red' : 'tb-badge-amber') }}">
                {{ ucfirst($staffRequest->status) }}
            </span>
        </div>
        <h1 class="tb-page-title">{{ $staffRequest->subject }}</h1>
        <p class="tb-page-subtitle">
            Submitted by <strong>{{ $staffRequest->requester?->name }}</strong>
            &middot; Department: {{ $staffRequest->department?->name ?? 'General' }}
            &middot; {{ $staffRequest->created_at?->format('M d, Y H:i') }}
        </p>
    </div>
    <a href="{{ route('requests.index') }}" class="tb-btn tb-btn-secondary">&larr; Back to Requests</a>
</div>

<div class="tb-split-main">
    <div class="tb-card card">
        <h2 style="margin-top:0; font-size:1.1rem;">Request Description</h2>
        <div style="white-space:pre-line; line-height:1.65;">{{ $staffRequest->description }}</div>

        @if ($staffRequest->reviewer)
            <div style="margin-top:1.25rem; padding-top:1rem; border-top:1px solid var(--tb-border);">
                <strong>Reviewer Decision</strong>
                <div class="tb-muted" style="font-size:0.86rem; margin-top:0.25rem;">
                    Reviewed by {{ $staffRequest->reviewer->name }} ({{ $staffRequest->reviewer->roleLabel() }})
                    &middot; {{ $staffRequest->reviewed_at?->diffForHumans() }}
                </div>
                @if ($staffRequest->review_notes)
                    <p style="margin:0.45rem 0 0;">{{ $staffRequest->review_notes }}</p>
                @endif
            </div>
        @endif
    </div>

    @can('review', $staffRequest)
        <div class="tb-card card">
            <h2 style="margin-top:0; font-size:1.1rem;">Reviewer Actions</h2>

            <form method="POST" action="{{ route('requests.approve', $staffRequest) }}" style="margin-bottom:0.85rem;">
                @csrf
                <div class="tb-form-group">
                    <label for="approve_notes" class="tb-label">Approval / Review Notes (Optional)</label>
                    <textarea id="approve_notes" name="review_notes" rows="2" class="tb-textarea"></textarea>
                </div>
                <button type="submit" class="tb-btn tb-btn-primary" style="width:100%;">Approve Request</button>
            </form>

            <form method="POST" action="{{ route('requests.reject', $staffRequest) }}" style="margin-bottom:1.15rem;">
                @csrf
                <input type="hidden" name="review_notes" value="Declined by reviewer.">
                <button type="submit" class="tb-btn tb-btn-danger" style="width:100%;">Decline Request</button>
            </form>

            @if ($forwardTargets->isNotEmpty())
                <form method="POST" action="{{ route('requests.forward', $staffRequest) }}" style="padding-top:1rem; border-top:1px solid var(--tb-border);">
                    @csrf
                    <div class="tb-form-group">
                        <label for="assigned_to" class="tb-label">Forward to Administrator</label>
                        <select id="assigned_to" name="assigned_to" class="tb-select" required>
                            @foreach ($forwardTargets as $target)
                                <option value="{{ $target->id }}">{{ $target->name }} ({{ $target->roleLabel() }})</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="tb-btn tb-btn-secondary" style="width:100%;">Forward Request</button>
                </form>
            @endif
        </div>
    @endcan
</div>
@endsection
