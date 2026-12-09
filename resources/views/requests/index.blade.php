@extends('layouts.app')

@section('title', 'Staff Requests — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Staff Requests &amp; Submissions</h1>
        <p class="tb-page-subtitle">Submit, review, approve, decline, or forward internal requests.</p>
    </div>
    <a href="{{ route('requests.create') }}" class="tb-btn tb-btn-primary">+ Submit Request</a>
</div>

<div class="tb-card" style="margin-bottom: 1.25rem;">
    <form method="GET" action="{{ route('requests.index') }}" style="display:flex; gap:0.75rem; flex-wrap:wrap; align-items:end;">
        <div style="flex:1; min-width:170px;">
            <label for="status" class="tb-label">Status</label>
            <select id="status" name="status" class="tb-select">
                <option value="">All Statuses</option>
                @foreach (['pending', 'forwarded', 'approved', 'rejected'] as $st)
                    <option value="{{ $st }}" @selected($selectedStatus === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>
        <div style="flex:1; min-width:170px;">
            <label for="type" class="tb-label">Category</label>
            <select id="type" name="type" class="tb-select">
                <option value="">All Types</option>
                @foreach (['leave' => 'Leave Request', 'equipment' => 'Equipment / Supplies', 'document_access' => 'Document Access', 'it_support' => 'IT Support', 'general' => 'General Request'] as $val => $label)
                    <option value="{{ $val }}" @selected($selectedType === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div style="display:flex; gap:0.45rem;">
            <button type="submit" class="tb-btn tb-btn-navy">Filter</button>
            <a href="{{ route('requests.index') }}" class="tb-btn tb-btn-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="tb-card tb-card-flush tb-table-wrap">
    <table class="tb-table">
        <thead>
            <tr>
                <th>Subject</th>
                <th>Requester</th>
                <th>Department</th>
                <th>Type</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($requests as $req)
                <tr>
                    <td>
                        <a href="{{ route('requests.show', $req) }}" style="font-weight:700; text-decoration:none; color:var(--tb-ink);">{{ $req->subject }}</a>
                        <div class="tb-muted" style="font-size:0.78rem;">Submitted {{ $req->created_at?->diffForHumans() }}</div>
                    </td>
                    <td>{{ $req->requester?->name ?? 'Staff' }}</td>
                    <td>{{ $req->department?->code ?? 'General' }}</td>
                    <td><span class="tb-badge">{{ ucfirst(str_replace('_', ' ', $req->type)) }}</span></td>
                    <td>
                        @php
                            $badgeClass = match ($req->status) {
                                'approved' => 'tb-badge-green',
                                'rejected' => 'tb-badge-red',
                                'forwarded' => 'tb-badge-indigo',
                                default => 'tb-badge-amber',
                            };
                        @endphp
                        <span class="tb-badge {{ $badgeClass }}">{{ ucfirst($req->status) }}</span>
                    </td>
                    <td>
                        <a href="{{ route('requests.show', $req) }}" class="tb-btn tb-btn-secondary tb-btn-sm">View</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="tb-muted" style="text-align:center; padding:2rem;">No requests found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($requests->hasPages())
    <div style="margin-top: 1rem;">
        {{ $requests->links() }}
    </div>
@endif
@endsection
