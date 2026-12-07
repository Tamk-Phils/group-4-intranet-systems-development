@extends('layouts.app')

@section('title', 'Sign In — TeamBoard')

@section('content')
<div style="max-width: 440px; margin: 2rem auto;">
    <div class="tb-card">
        <h1 class="tb-page-title" style="margin-bottom: 0.35rem;">TeamBoard Sign In</h1>
        <p class="tb-muted" style="margin-top:0; margin-bottom: 1.25rem;">
            Access the internal employee directory, notice board, and shared documents.
        </p>

        <form method="POST" action="{{ route('login.store') }}" data-validate="true" novalidate>
            @csrf

            <div class="tb-form-group">
                <label for="email" class="tb-label">Work Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="tb-input" required autocomplete="email">
            </div>

            <div class="tb-form-group">
                <label for="password" class="tb-label">Password</label>
                <input id="password" name="password" type="password" class="tb-input" required autocomplete="current-password">
            </div>

            <div class="tb-form-group" style="display:flex; align-items:center; justify-content:space-between;">
                <label style="display:inline-flex; align-items:center; gap:0.4rem; font-size:0.88rem;">
                    <input type="checkbox" name="remember" value="1">
                    Keep me signed in
                </label>
                <a href="{{ route('register') }}" style="font-size:0.88rem; color: var(--tb-primary);">Register staff account</a>
            </div>

            <button type="submit" class="tb-btn tb-btn-primary" style="width:100%;">Sign In to Intranet</button>
        </form>

        @if (app()->isLocal())
            <div style="margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid var(--tb-border); font-size: 0.82rem;" class="tb-muted">
                <strong>Seeded Local Demo Accounts (Password: <code>Password123!</code>):</strong><br>
                Admin: <code>admin@teamboard.local</code><br>
                Employee: <code>employee@teamboard.local</code>
            </div>
        @endif
    </div>
</div>
@endsection
