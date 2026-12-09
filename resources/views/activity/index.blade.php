@extends('layouts.app')

@section('title', 'Activity & Audit Logs — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">{{ auth()->user()->isAdmin() ? 'System Audit Logs' : (auth()->user()->isDepartmentHead() ? 'Department Activity Logs' : 'My Activity History') }}</h1>
        <p class="tb-page-subtitle">Scoped activity records enforced by role-based access rules.</p>
    </div>
</div>

<div class="tb-card" style="margin-bottom: 1.25rem;">
    <form method="GET" action="{{ route('activity.index') }}" style="display:flex; gap:0.75rem; flex-wrap:wrap; align-items:end;">
        <div style="flex:1; min-width:220px;">
            <label for="action" class="tb-label">Filter by Action (e.g. auth, document, request, user)</label>
            <input id="action" name="action" type="search" value="{{ $actionFilter }}" class="tb-input" placeholder="e.g. document.downloaded">
        </div>
        <div style="display:flex; gap:0.45rem;">
            <button type="submit" class="tb-btn tb-btn-navy">Filter</button>
            <a href="{{ route('activity.index') }}" class="tb-btn tb-btn-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="tb-card tb-card-flush tb-table-wrap">
    <table class="tb-table">
        <thead>
            <tr>
                <th>Time</th>
                <th>User</th>
                <th>Action</th>
                <th>Description</th>
                <th>Department</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="tb-muted" style="white-space:nowrap;">{{ $log->created_at?->format('M d, Y H:i:s') }}</td>
                    <td>
                        <strong>{{ $log->actor?->name ?? 'System' }}</strong>
                        @if ($log->actor)
                            <div class="tb-muted" style="font-size:0.76rem;">{{ $log->actor->roleLabel() }}</div>
                        @endif
                    </td>
                    <td><span class="tb-badge tb-badge-indigo">{{ $log->action }}</span></td>
                    <td>{{ $log->description }}</td>
                    <td>{{ $log->department?->code ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="tb-muted" style="text-align:center; padding:2rem;">No activity records found in your scope.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($logs->hasPages())
    <div style="margin-top: 1rem;">
        {{ $logs->links() }}
    </div>
@endif
@endsection
