<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TeamBoard Intranet')</title>

    @if (file_exists(public_path('manifest.json')))
        <link rel="manifest" href="{{ asset('manifest.json') }}">
        <meta name="theme-color" content="#0f172a">
    @endif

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

    <header class="tb-header" role="banner">
        <div class="tb-container tb-nav-inner">
            <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="tb-brand">
                <span class="tb-brand-badge" aria-hidden="true">TB</span>
                <span>TeamBoard</span>
            </a>

            @auth
                <nav class="tb-nav-links" aria-label="Main navigation">
                    <a href="{{ route('dashboard') }}" class="tb-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>
                    <a href="{{ route('employees.index') }}" class="tb-nav-link {{ request()->routeIs('employees.*') ? 'active' : '' }}">Directory</a>
                    <a href="{{ route('departments.index') }}" class="tb-nav-link {{ request()->routeIs('departments.*') ? 'active' : '' }}">Departments</a>
                    <a href="{{ route('announcements.index') }}" class="tb-nav-link {{ request()->routeIs('announcements.*') ? 'active' : '' }}">Notice Board</a>
                    <a href="{{ route('documents.index') }}" class="tb-nav-link {{ request()->routeIs('documents.*') ? 'active' : '' }}">Documents</a>
                    @if (Route::has('guide'))
                        <a href="{{ route('guide') }}" class="tb-nav-link {{ request()->routeIs('guide') ? 'active' : '' }}">Intranet Guide</a>
                    @endif
                </nav>

                <div class="tb-user-bar">
                    <span>
                        {{ auth()->user()->name }}
                        <span class="tb-badge tb-badge-blue">{{ ucfirst(auth()->user()->role) }}</span>
                    </span>
                    <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="tb-btn tb-btn-secondary tb-btn-sm">Sign out</button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <main id="main-content" class="tb-main" role="main">
        <div class="tb-container">
            @if (session('status'))
                <div class="tb-alert tb-alert-success" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="tb-alert tb-alert-error" role="alert">
                    <strong>Please review the following errors:</strong>
                    <ul style="margin: 0.4rem 0 0 1.2rem;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="tb-footer" role="contentinfo">
        <div class="tb-container" style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:0.5rem;">
            <span>TeamBoard Internal Announcement System &middot; CENP6310 Intranet Systems Development</span>
            <span>Database Driver: {{ strtoupper(config('database.default')) }} @if (config('services.supabase.url')) &middot; Supabase Connected @endif</span>
        </div>
    </footer>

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
