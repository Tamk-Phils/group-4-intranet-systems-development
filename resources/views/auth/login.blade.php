@extends('layouts.app')

@section('title', 'Sign In — TeamBoard')

@section('content')
<div class="tb-auth-card">
    <div style="margin-bottom: 1.5rem;">
        <span class="tb-badge tb-badge-teal" style="margin-bottom: 0.65rem;">Staff Portal</span>
        <h1 class="tb-page-title" style="font-size: 1.5rem;">Sign in to TeamBoard</h1>
        <p class="tb-page-subtitle">Enter your institutional credentials to access the intranet.</p>
    </div>

    <form method="POST" action="{{ route('login.store') }}" data-validate="true" novalidate>
        @csrf

        <div class="tb-form-group">
            <label for="email" class="tb-label">Work Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" class="tb-input" placeholder="name@teamboard.local" required autocomplete="email">
        </div>

        <div class="tb-form-group">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.35rem;">
                <label for="password" class="tb-label" style="margin:0;">Password</label>
                <button type="button" class="js-toggle-password" data-target="password" style="background:none; border:0; color:var(--tb-teal); font-size:0.8rem; font-weight:600; cursor:pointer; padding:0;">Show</button>
            </div>
            <input id="password" name="password" type="password" class="tb-input" placeholder="Enter your password" required autocomplete="current-password">
        </div>

        <div class="tb-form-group" style="display:flex; align-items:center; justify-content:space-between; gap:0.5rem;">
            <label style="display:inline-flex; align-items:center; gap:0.45rem; font-size:0.86rem; color:var(--tb-ink-2); cursor:pointer;">
                <input type="checkbox" name="remember" value="1">
                Keep me signed in
            </label>
            <a href="{{ route('home') }}" style="font-size:0.85rem; color:var(--tb-muted); text-decoration:none;">&larr; Back to home</a>
        </div>

        <button type="submit" class="tb-btn tb-btn-primary" style="width:100%; padding: 0.7rem 1rem;">
            Sign In to Intranet
        </button>
    </form>

    <p class="tb-muted" style="text-align:center; margin: 1.25rem 0 0;">
        New staff member? <a href="{{ route('register') }}" style="color: var(--tb-teal); font-weight:600; text-decoration:none;">Register account</a>
    </p>

    @if (app()->isLocal())
        <div style="margin-top: 1.35rem; padding: 0.9rem; border-radius: 10px; background: var(--tb-surface-alt); border: 1px solid var(--tb-border); font-size: 0.8rem;">
            <div style="font-weight:700; color:var(--tb-ink-2); margin-bottom:0.45rem;">Local Demo Accounts (Password: <code>Password123!</code>)</div>
            <div style="display:flex; gap:0.45rem; flex-wrap:wrap;">
                <button type="button" class="tb-btn tb-btn-secondary tb-btn-sm js-demo-fill" data-email="admin@teamboard.local" data-password="Password123!">Fill Admin</button>
                <button type="button" class="tb-btn tb-btn-secondary tb-btn-sm js-demo-fill" data-email="ops@teamboard.local" data-password="Password123!">Fill Manager</button>
                <button type="button" class="tb-btn tb-btn-secondary tb-btn-sm js-demo-fill" data-email="employee@teamboard.local" data-password="Password123!">Fill Employee</button>
            </div>
            <div class="tb-muted" style="font-size:0.76rem; margin-top:0.45rem;">
                <code>admin@teamboard.local</code> &middot; <code>employee@teamboard.local</code>
            </div>
        </div>
    @endif
</div>
@endsection
