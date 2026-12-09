@extends('layouts.app')

@section('title', (auth()->user()->isSuperAdmin() ? 'Super Admin Console' : 'Admin Control Center').' — TeamBoard')

@section('content')
@php
    $actor = auth()->user();
    $roleOptions = $actor->isSuperAdmin()
        ? [\App\Models\User::ROLE_EMPLOYEE, \App\Models\User::ROLE_DEPARTMENT_HEAD, \App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_SUPER_ADMIN]
        : [\App\Models\User::ROLE_EMPLOYEE, \App\Models\User::ROLE_DEPARTMENT_HEAD];
@endphp

<div id="admin-control-center" data-live-url="{{ route('admin.live') }}">
    <section class="tb-hero-banner" aria-label="Administrator control center">
        <div>
            <div class="tb-hero-kicker">
                <span class="tb-dot" style="color:var(--tb-success);"></span>
                <span>{{ $actor->roleLabel() }} &middot; Live Real-Time Sync <span id="admin-last-sync">{{ $snapshot['timestamp'] }}</span></span>
            </div>
            <h1 class="tb-hero-title">{{ $actor->isSuperAdmin() ? 'Super Admin Console' : 'Admin Control Center' }}</h1>
            <p class="tb-hero-sub">
                Approve staff registrations, moderate notices and documents, manage roles within your authority, and inspect audit trails.
            </p>
        </div>

        <div style="display:flex; gap:0.55rem; flex-wrap:wrap;">
            <button id="admin-refresh-btn" type="button" class="tb-btn tb-btn-secondary">Refresh Live Data</button>
            <a href="{{ route('employees.create') }}" class="tb-btn tb-btn-primary">+ Add Staff Member</a>
        </div>
    </section>

    <div id="admin-live-toast" class="tb-alert tb-alert-success" style="display:none;" role="status">
        <span id="admin-live-toast-text"></span>
        <button type="button" class="tb-alert-close" aria-label="Dismiss notification">&times;</button>
    </div>

    {{-- Live KPI Strip --}}
    <section class="tb-grid tb-grid-4" style="margin-bottom: 1.15rem;" aria-label="Live administrator metrics">
        <div class="tb-card tb-stat-card">
            <div>
                <span class="tb-muted">Pending Approvals</span>
                <p id="kpi-total-pending" class="tb-stat-num">{{ $snapshot['counts']['total_pending'] }}</p>
                <span class="tb-muted" style="font-size:11.5px;">Users, notices &amp; files</span>
            </div>
            <span class="tb-stat-icon tb-stat-icon-amber" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </span>
        </div>

        <div class="tb-card tb-stat-card">
            <div>
                <span class="tb-muted">Active Staff</span>
                <p id="kpi-active-users" class="tb-stat-num">{{ $snapshot['counts']['active_users'] }}</p>
                <span class="tb-muted" style="font-size:11.5px;">of {{ $snapshot['counts']['total_users'] }} total accounts</span>
            </div>
            <span class="tb-stat-icon tb-stat-icon-teal" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
            </span>
        </div>

        <div class="tb-card tb-stat-card">
            <div>
                <span class="tb-muted">Published Notices</span>
                <p id="kpi-approved-notices" class="tb-stat-num">{{ $snapshot['counts']['approved_announcements'] }}</p>
                <span class="tb-muted" style="font-size:11.5px;">{{ $snapshot['counts']['pending_requests'] }} open staff requests</span>
            </div>
            <span class="tb-stat-icon tb-stat-icon-indigo" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/></svg>
            </span>
        </div>

        <div class="tb-card tb-stat-card">
            <div>
                <span class="tb-muted">Document Downloads</span>
                <p id="kpi-total-downloads" class="tb-stat-num">{{ $snapshot['counts']['total_downloads'] }}</p>
                <span class="tb-muted" style="font-size:11.5px;"><span id="kpi-approved-docs">{{ $snapshot['counts']['approved_documents'] }}</span> approved files</span>
            </div>
            <span class="tb-stat-icon tb-stat-icon-emerald" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            </span>
        </div>
    </section>

    {{-- Tab Bar --}}
    <div class="tb-tabs" data-tb-tabs role="tablist" aria-label="Admin sections">
        <button type="button" class="tb-tab-btn active" data-tab-target="approvals" role="tab">Approvals Queue</button>
        <button type="button" class="tb-tab-btn" data-tab-target="users" role="tab">Users &amp; Roles ({{ $users->count() }})</button>
        @can('manage-system-settings')
            <button type="button" class="tb-tab-btn" data-tab-target="settings" role="tab">System Settings</button>
        @endcan
        <button type="button" class="tb-tab-btn" data-tab-target="ops" role="tab">Audit &amp; Backups</button>
    </div>

    {{-- TAB 1: Approvals Queue --}}
    <div class="tb-tab-panel active" data-tab-panel="approvals">
        <div class="tb-grid tb-grid-2">
            <section class="tb-card card" aria-labelledby="pending-users-heading">
                <div class="tb-page-header" style="margin-bottom: 0.85rem;">
                    <div>
                        <h2 id="pending-users-heading" style="margin:0; font-size:1.05rem;">Pending Staff Approvals</h2>
                        <p class="tb-muted" style="margin:0.15rem 0 0;">New registrations cannot sign in until approved.</p>
                    </div>
                    <span id="badge-pending-users" class="tb-badge tb-badge-amber">{{ $snapshot['counts']['pending_users'] }}</span>
                </div>

                <div id="pending-users-list">
                    @forelse ($snapshot['pending_users'] as $pendingUser)
                        <div class="tb-card" style="padding:0.8rem; margin-bottom:0.6rem; display:flex; justify-content:space-between; align-items:center; gap:0.75rem; flex-wrap:wrap;">
                            <div>
                                <strong>{{ $pendingUser['name'] }}</strong>
                                <div class="tb-muted">{{ $pendingUser['email'] }} &middot; {{ $pendingUser['department'] }} &middot; {{ $pendingUser['created_at'] }}</div>
                            </div>
                            <div style="display:flex; gap:0.4rem;">
                                <form method="POST" action="{{ route('admin.users.approve', $pendingUser['id']) }}" class="js-admin-action">
                                    @csrf
                                    <button type="submit" class="tb-btn tb-btn-primary tb-btn-sm">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('admin.users.reject', $pendingUser['id']) }}" class="js-admin-action">
                                    @csrf
                                    <button type="submit" class="tb-btn tb-btn-danger tb-btn-sm">Decline</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="tb-muted" style="margin:0;">No pending staff registrations.</p>
                    @endforelse
                </div>
            </section>

            <section class="tb-card card" aria-labelledby="pending-content-heading">
                <div class="tb-page-header" style="margin-bottom: 0.85rem;">
                    <div>
                        <h2 id="pending-content-heading" style="margin:0; font-size:1.05rem;">Pending Notices &amp; Documents</h2>
                        <p class="tb-muted" style="margin:0.15rem 0 0;">Submissions awaiting publication approval.</p>
                    </div>
                    <span id="badge-pending-content" class="tb-badge tb-badge-amber">{{ $snapshot['counts']['pending_announcements'] + $snapshot['counts']['pending_documents'] }}</span>
                </div>

                <div id="pending-announcements-list">
                    @foreach ($snapshot['pending_announcements'] as $pendingNotice)
                        <div class="tb-card" style="padding:0.8rem; margin-bottom:0.6rem; display:flex; justify-content:space-between; align-items:center; gap:0.75rem; flex-wrap:wrap;">
                            <div>
                                <span class="tb-badge tb-badge-indigo">Notice</span>
                                <a href="{{ $pendingNotice['show_url'] }}" style="font-weight:600; text-decoration:none; margin-left:0.25rem;">{{ $pendingNotice['title'] }}</a>
                                <div class="tb-muted">By {{ $pendingNotice['author'] }} &middot; {{ $pendingNotice['department'] }} &middot; {{ $pendingNotice['created_at'] }}</div>
                            </div>
                            <div style="display:flex; gap:0.4rem;">
                                <form method="POST" action="{{ route('admin.announcements.approve', $pendingNotice['id']) }}" class="js-admin-action">
                                    @csrf
                                    <button type="submit" class="tb-btn tb-btn-primary tb-btn-sm">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('admin.announcements.reject', $pendingNotice['id']) }}" class="js-admin-action">
                                    @csrf
                                    <button type="submit" class="tb-btn tb-btn-danger tb-btn-sm">Decline</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div id="pending-documents-list">
                    @foreach ($snapshot['pending_documents'] as $pendingDoc)
                        <div class="tb-card" style="padding:0.8rem; margin-bottom:0.6rem; display:flex; justify-content:space-between; align-items:center; gap:0.75rem; flex-wrap:wrap;">
                            <div>
                                <span class="tb-badge tb-badge-teal">Document</span>
                                <a href="{{ $pendingDoc['preview_url'] }}" target="_blank" rel="noopener" style="font-weight:600; text-decoration:none; margin-left:0.25rem;">{{ $pendingDoc['title'] }}</a>
                                <div class="tb-muted">{{ $pendingDoc['filename'] }} ({{ $pendingDoc['size'] }}) &middot; {{ $pendingDoc['uploader'] }} &middot; {{ $pendingDoc['access_label'] }}</div>
                            </div>
                            <div style="display:flex; gap:0.4rem;">
                                <form method="POST" action="{{ route('admin.documents.approve', $pendingDoc['id']) }}" class="js-admin-action">
                                    @csrf
                                    <button type="submit" class="tb-btn tb-btn-primary tb-btn-sm">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('admin.documents.reject', $pendingDoc['id']) }}" class="js-admin-action">
                                    @csrf
                                    <button type="submit" class="tb-btn tb-btn-danger tb-btn-sm">Decline</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($snapshot['counts']['pending_announcements'] === 0 && $snapshot['counts']['pending_documents'] === 0)
                    <p id="pending-content-empty" class="tb-muted" style="margin:0;">No pending notices or documents.</p>
                @else
                    <p id="pending-content-empty" class="tb-muted" style="margin:0; display:none;">No pending notices or documents.</p>
                @endif
            </section>
        </div>
    </div>

    {{-- TAB 2: Users & Roles --}}
    <div class="tb-tab-panel" data-tab-panel="users">
        <section class="tb-card tb-card-flush tb-table-wrap" aria-labelledby="user-governance-heading">
            <div style="padding: 1rem 1.25rem; border-bottom: 1px solid var(--tb-border); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
                <div>
                    <h2 id="user-governance-heading" style="margin:0; font-size:1.05rem;">Staff Account &amp; Role Governance</h2>
                    <p class="tb-muted" style="margin:0.15rem 0 0;">
                        {{ $actor->isSuperAdmin() ? 'Full role & account control across all staff and administrators.' : 'Manage employee and department head accounts (Super Admin & Admin accounts are protected).' }}
                    </p>
                </div>
                <div style="display:flex; gap:0.5rem; align-items:center; flex-wrap:wrap;">
                    <input id="admin-user-search" type="search" class="tb-input" placeholder="Filter users by name, ID, dept..." aria-label="Filter users in table" style="width:230px; padding:0.38rem 0.65rem; font-size:12.5px;">
                    <a href="{{ route('employees.create') }}" class="tb-btn tb-btn-primary tb-btn-sm">+ Create User</a>
                </div>
            </div>

            <table class="tb-table">
                <thead>
                    <tr>
                        <th>Staff Member</th>
                        <th>Department</th>
                        <th>Status</th>
                        <th>Role Assignment</th>
                        <th>Password Reset</th>
                        <th>Controls</th>
                    </tr>
                </thead>
                <tbody id="admin-users-tbody">
                    @foreach ($users as $managedUser)
                        @php
                            $canAssignThisRole = $actor->can('assignRole', $managedUser);
                            $canManageThisStatus = $actor->can('manageStatus', $managedUser);
                        @endphp
                        <tr data-user-search="{{ strtolower($managedUser->name.' '.$managedUser->email.' '.($managedUser->employee_code ?? '').' '.($managedUser->department?->code ?? '').' '.$managedUser->roleLabel()) }}">
                            <td>
                                <a href="{{ route('employees.show', $managedUser) }}" style="font-weight:600; text-decoration:none; color:var(--tb-ink);">{{ $managedUser->name }}</a>
                                <div class="tb-muted" style="font-size:11.5px;">
                                    @if ($managedUser->employee_code)
                                        <code>{{ $managedUser->employee_code }}</code> &middot;
                                    @endif
                                    {{ $managedUser->email }}
                                </div>
                            </td>
                            <td>{{ $managedUser->department?->code ?? '—' }}</td>
                            <td>
                                @if ($managedUser->approval_status === 'pending')
                                    <span class="tb-badge tb-badge-amber">Pending Approval</span>
                                @elseif ($managedUser->approval_status === 'rejected')
                                    <span class="tb-badge tb-badge-red">Declined</span>
                                @elseif ($managedUser->is_active)
                                    <span class="tb-badge tb-badge-green"><span class="tb-dot"></span> Active</span>
                                @else
                                    <span class="tb-badge tb-badge-red">Suspended</span>
                                @endif
                            </td>
                            <td>
                                @if ($canAssignThisRole)
                                    <form method="POST" action="{{ route('admin.users.role', $managedUser) }}" class="js-admin-action" style="display:flex; gap:0.35rem; align-items:center;">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role" class="tb-select" style="padding:0.28rem 0.45rem; font-size:12px; width:auto;">
                                            @foreach ($roleOptions as $roleOption)
                                                <option value="{{ $roleOption }}" @selected($managedUser->role === $roleOption)>
                                                    {{ ucwords(str_replace('_', ' ', $roleOption)) }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="tb-btn tb-btn-secondary tb-btn-sm">Save</button>
                                    </form>
                                @else
                                    <span class="tb-badge tb-badge-indigo">{{ $managedUser->roleLabel() }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($canManageThisStatus)
                                    <form method="POST" action="{{ route('admin.users.reset-password', $managedUser) }}" class="js-admin-action" style="display:flex; gap:0.35rem; align-items:center;">
                                        @csrf
                                        <input type="password" name="new_password" class="tb-input" placeholder="New password" minlength="8" required style="padding:0.28rem 0.45rem; font-size:12px; width:120px;">
                                        <button type="submit" class="tb-btn tb-btn-secondary tb-btn-sm">Reset</button>
                                    </form>
                                @else
                                    <span class="tb-muted">Protected</span>
                                @endif
                            </td>
                            <td>
                                <div style="display:flex; gap:0.35rem; flex-wrap:wrap;">
                                    @if ($managedUser->approval_status === 'pending' && $canManageThisStatus)
                                        <form method="POST" action="{{ route('admin.users.approve', $managedUser) }}" class="js-admin-action">
                                            @csrf
                                            <button type="submit" class="tb-btn tb-btn-primary tb-btn-sm">Approve</button>
                                        </form>
                                    @elseif ($canManageThisStatus)
                                        <form method="POST" action="{{ route('admin.users.toggle-active', $managedUser) }}" class="js-admin-action">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="tb-btn {{ $managedUser->is_active ? 'tb-btn-danger' : 'tb-btn-primary' }} tb-btn-sm">
                                                {{ $managedUser->is_active ? 'Suspend' : 'Activate' }}
                                            </button>
                                        </form>
                                    @endif
                                    @can('update', $managedUser)
                                        <a href="{{ route('employees.edit', $managedUser) }}" class="tb-btn tb-btn-secondary tb-btn-sm">Edit</a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    </div>

    {{-- TAB 3: System Settings (Super Admin Only) --}}
    @can('manage-system-settings')
        <div class="tb-tab-panel" data-tab-panel="settings">
            <section id="system-settings" class="tb-card card" aria-labelledby="system-settings-heading">
                <h2 id="system-settings-heading" style="margin:0 0 0.25rem; font-size:1.05rem;">Super Admin System Configuration &amp; Workflows</h2>
                <p class="tb-muted" style="margin:0 0 1rem;">Control organizational metadata, approval gates, and role permissions across TeamBoard.</p>

                <form method="POST" action="{{ route('admin.settings.update') }}" class="js-admin-action">
                    @csrf
                    <div class="tb-form-group" style="max-width:460px;">
                        <label for="organization_name" class="tb-label">Organization Name</label>
                        <input id="organization_name" name="organization_name" type="text" value="{{ \App\Models\SystemSetting::getValue('organization_name', 'Foundation Polytechnic, Ikot Ekpene') }}" class="tb-input" required>
                    </div>

                    <div class="tb-grid tb-grid-2" style="margin-bottom: 1rem;">
                        @foreach ([
                            'require_announcement_approval' => 'Require Admin approval for Dept Head announcements',
                            'require_document_approval' => 'Require Admin approval for Employee document uploads',
                            'allow_admin_department_management' => 'Allow standard Admins to create & edit departments',
                            'allow_employee_document_uploads' => 'Allow Employees to upload documents when permitted',
                            'allow_dept_head_org_announcements' => 'Allow Department Heads to publish organization-wide notices',
                        ] as $key => $label)
                            <label style="display:flex; align-items:center; gap:0.5rem; font-size:13px; padding:0.6rem 0.75rem; border:1px solid var(--tb-border); border-radius:8px; cursor:pointer;">
                                <input type="checkbox" name="{{ $key }}" value="1" @checked(\App\Models\SystemSetting::isEnabled($key))>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>

                    <button type="submit" class="tb-btn tb-btn-primary">Save System Settings</button>
                </form>
            </section>
        </div>
    @endcan

    {{-- TAB 4: Backups & Live Audit Stream --}}
    <div class="tb-tab-panel" data-tab-panel="ops">
        <div class="tb-grid tb-grid-2">
            @can('manage-system-settings')
                <section class="tb-card card" aria-labelledby="system-ops-heading">
                    <div class="tb-page-header" style="margin-bottom: 0.9rem;">
                        <div>
                            <h2 id="system-ops-heading" style="margin:0; font-size:1.05rem;">System Backups &amp; Maintenance</h2>
                            <p class="tb-muted" style="margin:0.15rem 0 0;">DB Driver: <code>{{ strtoupper($supabaseMeta['db_driver']) }}</code> &middot; {{ $supabaseStatus['message'] }}</p>
                        </div>
                    </div>

                    <div style="display:flex; gap:0.55rem; flex-wrap:wrap; margin-bottom: 1rem;">
                        <form method="POST" action="{{ route('admin.system.backup') }}" class="js-admin-action">
                            @csrf
                            <button type="submit" class="tb-btn tb-btn-primary tb-btn-sm">Create Database Backup Now</button>
                        </form>

                        <form method="POST" action="{{ route('admin.system.clear-cache') }}" class="js-admin-action">
                            @csrf
                            <button type="submit" class="tb-btn tb-btn-secondary tb-btn-sm">Clear App &amp; View Cache</button>
                        </form>
                    </div>

                    <h3 style="font-size:13px; margin:0 0 0.5rem;">Available Backups</h3>
                    <div id="backups-list">
                        @forelse ($snapshot['backups'] as $backup)
                            <div style="padding:0.5rem 0; border-top:1px solid var(--tb-border); display:flex; justify-content:space-between; align-items:center; gap:0.5rem; font-size:12.5px;">
                                <div>
                                    <code>{{ $backup['name'] }}</code>
                                    <span class="tb-muted"> &middot; {{ $backup['size'] }} &middot; {{ $backup['modified'] }}</span>
                                </div>
                                <a href="{{ $backup['download_url'] }}" class="tb-btn tb-btn-secondary tb-btn-sm">Download</a>
                            </div>
                        @empty
                            <p class="tb-muted" style="margin:0;">No backups generated yet. Click "Create Database Backup Now".</p>
                        @endforelse
                    </div>
                </section>
            @endcan

            <section class="tb-card card" aria-labelledby="audit-logs-heading">
                <div class="tb-page-header" style="margin-bottom: 0.85rem;">
                    <div>
                        <h2 id="audit-logs-heading" style="margin:0; font-size:1.05rem;">Live Activity &amp; Audit Stream</h2>
                        <p class="tb-muted" style="margin:0.15rem 0 0;">Latest structured events from <code>activity_logs</code></p>
                    </div>
                    <a href="{{ route('activity.index') }}" class="tb-btn tb-btn-secondary tb-btn-sm">Full Log</a>
                </div>

                <div id="audit-logs-list" style="max-height: 290px; overflow-y: auto; background: #0b1324; color: #e2e8f0; border-radius: 8px; padding: 0.85rem; font-family: ui-monospace, monospace; font-size: 11.5px; line-height: 1.55;">
                    @forelse ($snapshot['audit_logs'] as $line)
                        <div style="padding: 0.2rem 0; border-bottom: 1px solid rgba(255,255,255,0.06); word-break: break-word;">{{ $line }}</div>
                    @empty
                        <div style="color:#94a3b8;">No audit events recorded yet.</div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
