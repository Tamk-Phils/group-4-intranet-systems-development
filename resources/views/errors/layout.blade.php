<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') — @yield('title') | TeamBoard</title>
    <link rel="stylesheet" href="{{ asset('css/teamboard.css') }}">
</head>
<body style="min-height:100vh; display:flex; align-items:center; justify-content:center; padding:1.5rem; background:#f8fafc;">
    <main class="tb-card" style="max-width:520px; width:100%; text-align:center; padding:2.25rem 1.75rem;">
        <span class="tb-badge tb-badge-indigo" style="margin-bottom:0.75rem;">HTTP @yield('code')</span>
        <h1 style="margin:0 0 0.5rem; font-size:1.55rem; color:#0f172a;">@yield('title')</h1>
        <p class="tb-muted" style="margin:0 0 1.35rem; font-size:0.95rem;">@yield('message')</p>
        <div style="display:flex; gap:0.6rem; justify-content:center; flex-wrap:wrap;">
            @auth
                <a href="{{ route('dashboard') }}" class="tb-btn tb-btn-primary">Return to Dashboard</a>
            @else
                <a href="{{ route('home') }}" class="tb-btn tb-btn-primary">Return Home</a>
            @endauth
            <a href="javascript:history.back()" class="tb-btn tb-btn-secondary">Go Back</a>
        </div>
    </main>
</body>
</html>
