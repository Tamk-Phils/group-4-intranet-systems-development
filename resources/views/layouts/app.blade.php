<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TeamBoard Intranet')</title>

    @if (file_exists(public_path('manifest.json')))
        <link rel="manifest" href="{{ asset('manifest.json') }}">
        <meta name="theme-color" content="#102e46">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/teamboard.css') }}">

    @if (file_exists(public_path('css/accessibility.css')))
        <link rel="stylesheet" href="{{ asset('css/accessibility.css') }}">
    @endif

    @if (file_exists(public_path('css/print.css')))
        <link rel="stylesheet" href="{{ asset('css/print.css') }}" media="print">
    @endif
</head>
<body>
    <a href="#main-content" class="skip-link">Skip to main content</a>

    @auth
        @php
            $currentUser = auth()->user();
            $initials = collect(preg_split('/\s+/', trim((string) $currentUser->name)))
                ->filter()
                ->take(2)
                ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
                ->implode('');
            $unreadNotifications = $currentUser->unreadNotifications()->count();
            $orgName = \App\Models\SystemSetting::getValue('organization_name', 'Foundation Polytechnic');
        @endphp

        <div class="tb-app-shell">
            <div id="sidebar-backdrop" class="tb-sidebar-backdrop" aria-hidden="true"></div>

            <aside id="app-sidebar" class="tb-sidebar sidebar" aria-label="Primary sidebar">
                <a href="{{ route('dashboard') }}" class="tb-sidebar-brand">
                    <span class="tb-seal" aria-hidden="true"><span>TB</span></span>
                    <span class="tb-brand-text">
                        <span class="tb-brand-title">TeamBoard</span>
                        <span class="tb-brand-sub">{{ $orgName }}</span>
                    </span>
                </a>

                <nav class="tb-sidebar-nav" aria-label="Main navigation">
                    <div class="tb-nav-group-label">Workspace</div>

                    <a href="{{ route('dashboard') }}" class="tb-side-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                        <span>Dashboard</span>
                    </a>

                    <a href="{{ route('announcements.index') }}" class="tb-side-link {{ request()->routeIs('announcements.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <span>Notice Board</span>
                    </a>

                    <a href="{{ route('documents.index') }}" class="tb-side-link {{ request()->routeIs('documents.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                        <span>Shared Documents</span>
                    </a>

                    <a href="{{ route('requests.index') }}" class="tb-side-link {{ request()->routeIs('requests.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                        <span>Staff Requests</span>
                    </a>

                    <a href="{{ route('notifications.index') }}" class="tb-side-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 17H2a3 3 0 0 0 3-3V9a7 7 0 0 1 14 0v5a3 3 0 0 0 3 3zm-8.27 4a2 2 0 0 1-3.46 0"/></svg>
                        <span style="flex:1;">Notifications</span>
                        @if ($unreadNotifications > 0)
                            <span class="tb-badge tb-badge-amber">{{ $unreadNotifications }}</span>
                        @endif
                    </a>

                    <div class="tb-nav-group-label" style="margin-top: 0.75rem;">Organization</div>

                    <a href="{{ route('employees.index') }}" class="tb-side-link {{ request()->routeIs('employees.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>Employee Directory</span>
                    </a>

                    <a href="{{ route('departments.index') }}" class="tb-side-link {{ request()->routeIs('departments.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9v.01"/><path d="M9 12v.01"/><path d="M9 15v.01"/><path d="M9 18v.01"/></svg>
                        <span>Departments</span>
                    </a>

                    <a href="{{ route('activity.index') }}" class="tb-side-link {{ request()->routeIs('activity.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                        <span>{{ $currentUser->isAdmin() ? 'Audit Logs' : ($currentUser->isDepartmentHead() ? 'Dept Activity' : 'My Activity') }}</span>
                    </a>

                    @if ($currentUser->isAdmin())
                        @php
                            $pendingApprovalCount = \App\Models\User::query()->pendingApproval()->count()
                                + \App\Models\Announcement::query()->where('approval_status', 'pending')->count()
                                + \App\Models\Document::query()->where('approval_status', 'pending')->count();
                        @endphp
                        <div class="tb-nav-group-label" style="margin-top: 0.75rem;">Administration</div>
                        <a href="{{ route('admin.index') }}" class="tb-side-link {{ request()->routeIs('admin.*') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            <span style="flex:1;">{{ $currentUser->isSuperAdmin() ? 'Super Admin Console' : 'Admin Control Center' }}</span>
                            <span id="sidebar-pending-badge" class="tb-badge tb-badge-amber" style="{{ $pendingApprovalCount > 0 ? '' : 'display:none;' }}">{{ $pendingApprovalCount }}</span>
                        </a>
                        @can('create', \App\Models\User::class)
                            <a href="{{ route('employees.create') }}" class="tb-side-link {{ request()->routeIs('employees.create') ? 'active' : '' }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                                <span>Add Staff Member</span>
                            </a>
                        @endcan
                    @endif

                    @if (Route::has('guide'))
                        <div class="tb-nav-group-label" style="margin-top: 0.75rem;">Resources</div>
                        <a href="{{ route('guide') }}" class="tb-side-link {{ request()->routeIs('guide') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                            <span>Intranet Guide</span>
                        </a>
                    @endif
                </nav>

                <div class="tb-sidebar-footer">
                    <a href="{{ route('employees.show', $currentUser) }}" class="tb-side-user">
                        @if ($currentUser->avatar_path)
                            <img src="{{ route('employees.avatar', $currentUser) }}" alt="{{ $currentUser->name }}" class="tb-avatar" style="object-fit:cover;">
                        @else
                            <span class="tb-avatar" aria-hidden="true">{{ $initials ?: 'TB' }}</span>
                        @endif
                        <span class="tb-side-user-meta">
                            <span class="tb-side-user-name" style="display:block;">{{ $currentUser->name }}</span>
                            <span class="tb-side-user-role">{{ $currentUser->roleLabel() }}</span>
                        </span>
                    </a>

                    <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="tb-btn tb-btn-ghost-light tb-btn-sm" style="width:100%;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                            <span>Sign out</span>
                        </button>
                    </form>
                </div>
            </aside>

            <div class="tb-main-column">
                <header class="tb-topbar navbar" role="banner">
                    <div class="tb-topbar-left">
                        <button id="sidebar-toggle" type="button" class="tb-menu-btn" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="app-sidebar">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                        </button>

                        <form method="GET" action="{{ route('employees.index') }}" class="tb-quick-search" role="search">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            <input type="search" name="q" value="{{ request('q') }}" placeholder="Quick search staff directory..." aria-label="Quick search staff directory">
                        </form>
                    </div>

                    <div class="tb-topbar-right">
                        <a href="{{ route('notifications.index') }}" class="tb-btn tb-btn-secondary tb-btn-sm" aria-label="Notifications">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                            <span>{{ $unreadNotifications }}</span>
                        </a>

                        @if ($currentUser->isAdmin())
                            <a href="{{ route('admin.index') }}" class="tb-btn tb-btn-navy tb-btn-sm">
                                <span>{{ $currentUser->isSuperAdmin() ? 'Super Admin' : 'Admin Panel' }}</span>
                            </a>
                        @endif

                        @can('create', \App\Models\Announcement::class)
                            <a href="{{ route('announcements.create') }}" class="tb-btn tb-btn-primary tb-btn-sm">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                <span>New Notice</span>
                            </a>
                        @else
                            <a href="{{ route('requests.create') }}" class="tb-btn tb-btn-primary tb-btn-sm">
                                <span>+ Submit Request</span>
                            </a>
                        @endcan

                        <span class="tb-badge tb-badge-teal">{{ $currentUser->roleLabel() }}</span>
                    </div>
                </header>

                <main id="main-content" class="tb-content-wrap content" role="main">
                    @if (session('status'))
                        <div class="tb-alert tb-alert-success" role="status">
                            <span>{{ session('status') }}</span>
                            <button type="button" class="tb-alert-close" aria-label="Dismiss notification">&times;</button>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="tb-alert tb-alert-error" role="alert">
                            <div>
                                <strong>Please review the following errors:</strong>
                                <ul style="margin: 0.35rem 0 0 1.2rem; padding:0;">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            <button type="button" class="tb-alert-close" aria-label="Dismiss alert">&times;</button>
                        </div>
                    @endif

                    @yield('content')
                </main>

                <footer class="tb-footer" role="contentinfo">
                    <div class="tb-footer-inner">
                        <span>TeamBoard Internal Portal &middot; {{ $orgName }} &middot; CENP6310</span>
                        <span>
                            DB: <strong>{{ strtoupper(config('database.default')) }}</strong>
                            @if (config('services.supabase.url'))
                                &middot; Supabase Connected
                            @endif
                        </span>
                    </div>
                </footer>
            </div>
        </div>
    @else
        <div class="tb-auth-shell">
            <aside class="tb-auth-aside" aria-label="TeamBoard portal introduction">
                <div>
                    <a href="{{ route('home') }}" style="display:inline-flex; align-items:center; gap:0.75rem; text-decoration:none; color:#fff;">
                        <span class="tb-seal" aria-hidden="true"><span>TB</span></span>
                        <span>
                            <span style="display:block; font-family:'Manrope',sans-serif; font-weight:800; font-size:1.15rem;">TeamBoard</span>
                            <span style="display:block; font-size:0.78rem; color:#b9eee1;">Foundation Polytechnic, Ikot Ekpene</span>
                        </span>
                    </a>

                    <h2 style="font-size:clamp(1.6rem, 2.5vw, 2.2rem); font-weight:800; margin:2.25rem 0 0.75rem; line-height:1.15;">
                        Role-governed intranet for staff, notices &amp; documents.
                    </h2>
                    <p style="margin:0; color:#cbd5e1; max-width:44ch; font-size:0.95rem;">
                        Strict role-based access control, departmental communication channels, internal request workflows, and real-time administration.
                    </p>

                    <ul class="tb-auth-features">
                        <li>
                            <span class="tb-auth-feature-icon" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                            </span>
                            <span><strong>4-Tier RBAC Hierarchy</strong> — Super Admin, Admin, Department Head, and Employee scopes.</span>
                        </li>
                        <li>
                            <span class="tb-auth-feature-icon" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/></svg>
                            </span>
                            <span><strong>Scoped Notices &amp; Documents</strong> — Organization-wide, departmental, and targeted sharing.</span>
                        </li>
                        <li>
                            <span class="tb-auth-feature-icon" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </span>
                            <span><strong>Request &amp; Audit Workflows</strong> — End-to-end notifications, approvals, and activity logging.</span>
                        </li>
                    </ul>
                </div>

                <div style="font-size:0.8rem; color:#b9eee1; opacity:0.85;">
                    CENP6310 Intranet Systems Development &middot; Group 4
                </div>
            </aside>

            <main id="main-content" class="tb-auth-main" role="main">
                <div style="width:100%; max-width:450px; margin:0 auto;">
                    @if (session('status'))
                        <div class="tb-alert tb-alert-success" role="status">
                            <span>{{ session('status') }}</span>
                            <button type="button" class="tb-alert-close" aria-label="Dismiss notification">&times;</button>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="tb-alert tb-alert-error" role="alert">
                            <div>
                                <strong>Please review the following errors:</strong>
                                <ul style="margin: 0.35rem 0 0 1.2rem; padding:0;">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            <button type="button" class="tb-alert-close" aria-label="Dismiss alert">&times;</button>
                        </div>
                    @endif
                </div>

                @yield('content')
            </main>
        </div>
    @endauth

    <script src="{{ asset('js/teamboard.js') }}" defer></script>
    @if (file_exists(public_path('sw.js')))
        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', function () {
                    navigator.serviceWorker.register('/sw.js').catch(function () {});
                });
            }
        </script>
    @endif
</body>
</html>
