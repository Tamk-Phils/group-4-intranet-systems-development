@extends('layouts.app')

@section('title', 'System Health & Performance Monitoring — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">System Health &amp; Performance Monitor</h1>
        <p class="tb-page-subtitle">Real-time database query latency, cache diagnostics, filesystem probes, and Supabase connectivity telemetry.</p>
    </div>
    <div style="display:flex; gap:0.5rem;">
        <a href="{{ route('health.check') }}" target="_blank" class="tb-btn tb-btn-secondary">JSON Endpoint (/health)</a>
        <a href="{{ route('admin.index') }}" class="tb-btn tb-btn-navy">Admin Console</a>
    </div>
</div>

<section class="tb-grid tb-grid-4" style="margin-bottom: 1rem;">
    <div class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">Overall Status</span>
            <p class="tb-stat-num">{{ strtoupper($diagnostics['status']) }}</p>
            <span class="tb-muted" style="font-size:12px;">PHP {{ $diagnostics['app']['php_version'] }}</span>
        </div>
        <span class="tb-badge {{ $diagnostics['healthy'] ? 'tb-badge-teal' : 'tb-badge-red' }}">
            {{ $diagnostics['healthy'] ? 'Healthy' : 'Degraded' }}
        </span>
    </div>

    <div class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">Database Latency</span>
            <p class="tb-stat-num">{{ $diagnostics['checks']['database']['latency_ms'] ?? '—' }} ms</p>
            <span class="tb-muted" style="font-size:12px;">Driver: {{ strtoupper($diagnostics['checks']['database']['driver']) }}</span>
        </div>
        <span class="tb-badge {{ $diagnostics['checks']['database']['ok'] ? 'tb-badge-teal' : 'tb-badge-red' }}">
            {{ $diagnostics['checks']['database']['ok'] ? 'Online' : 'Down' }}
        </span>
    </div>

    <div class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">Cache &amp; Storage</span>
            <p class="tb-stat-num">{{ ($diagnostics['checks']['cache']['ok'] && $diagnostics['checks']['storage']['ok']) ? 'OK' : 'WARN' }}</p>
            <span class="tb-muted" style="font-size:12px;">Store: {{ $diagnostics['checks']['cache']['store'] }}</span>
        </div>
        <span class="tb-badge {{ $diagnostics['checks']['cache']['ok'] ? 'tb-badge-indigo' : 'tb-badge-amber' }}">Verified</span>
    </div>

    <div class="tb-card tb-stat-card">
        <div>
            <span class="tb-muted">24h Audit Events</span>
            <p class="tb-stat-num">{{ $metrics['audit_events_24h'] }}</p>
            <span class="tb-muted" style="font-size:12px;">{{ $metrics['store_orders'] }} store orders logged</span>
        </div>
        <span class="tb-badge tb-badge-slate">Laravel {{ $diagnostics['app']['laravel_version'] }}</span>
    </div>
</section>

<div class="tb-grid tb-grid-2">
    <section class="tb-card">
        <h2 style="margin:0 0 0.65rem; font-size:1.05rem;">Subsystem Probes</h2>
        <table class="tb-table">
            <thead>
                <tr>
                    <th>Subsystem</th>
                    <th>Driver / Target</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Primary Database</strong></td>
                    <td>{{ $diagnostics['checks']['database']['driver'] }} ({{ $diagnostics['checks']['database']['latency_ms'] ?? 'n/a' }} ms)</td>
                    <td><span class="tb-badge {{ $diagnostics['checks']['database']['ok'] ? 'tb-badge-teal' : 'tb-badge-red' }}">{{ $diagnostics['checks']['database']['ok'] ? 'Pass' : 'Fail' }}</span></td>
                </tr>
                <tr>
                    <td><strong>Application Cache</strong></td>
                    <td>{{ $diagnostics['checks']['cache']['store'] }}</td>
                    <td><span class="tb-badge {{ $diagnostics['checks']['cache']['ok'] ? 'tb-badge-teal' : 'tb-badge-red' }}">{{ $diagnostics['checks']['cache']['ok'] ? 'Pass' : 'Fail' }}</span></td>
                </tr>
                <tr>
                    <td><strong>Private Document Disk</strong></td>
                    <td>{{ $diagnostics['checks']['storage']['disk'] }}</td>
                    <td><span class="tb-badge {{ $diagnostics['checks']['storage']['ok'] ? 'tb-badge-teal' : 'tb-badge-red' }}">{{ $diagnostics['checks']['storage']['ok'] ? 'Pass' : 'Fail' }}</span></td>
                </tr>
                <tr>
                    <td><strong>Supabase Cloud</strong></td>
                    <td>{{ $diagnostics['checks']['supabase']['message'] ?? 'Configured' }}</td>
                    <td><span class="tb-badge {{ ($diagnostics['checks']['supabase']['configured'] ?? false) ? 'tb-badge-indigo' : 'tb-badge-amber' }}">{{ ($diagnostics['checks']['supabase']['configured'] ?? false) ? 'Configured' : 'Local Only' }}</span></td>
                </tr>
            </tbody>
        </table>
    </section>

    <section class="tb-card">
        <h2 style="margin:0 0 0.65rem; font-size:1.05rem;">Operational Counts</h2>
        <table class="tb-table">
            <tbody>
                <tr><td>Active Staff Accounts</td><td><strong>{{ $metrics['active_users'] }}</strong></td></tr>
                <tr><td>Published Active Notices</td><td><strong>{{ $metrics['published_notices'] }}</strong></td></tr>
                <tr><td>Approved Shared Documents</td><td><strong>{{ $metrics['approved_documents'] }}</strong></td></tr>
                <tr><td>Procurement Store Orders</td><td><strong>{{ $metrics['store_orders'] }}</strong></td></tr>
            </tbody>
        </table>
    </section>
</div>
@endsection
