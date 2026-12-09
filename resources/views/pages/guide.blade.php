@extends('layouts.app')

@section('title', 'Intranet Architecture & Accessibility Guide — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Intranet Guide, Architecture &amp; Accessibility</h1>
        <p class="tb-page-subtitle">Reference guide covering intranet architecture models, TeamBoard MVC design, WCAG 2.1 AA controls, and keyboard shortcuts.</p>
    </div>
    <button id="tb-contrast-toggle" type="button" class="tb-btn tb-btn-secondary">Toggle High Contrast</button>
</div>

<div class="tb-grid tb-grid-3" style="margin-bottom: 1rem;">
    <section class="tb-card">
        <span class="tb-badge tb-badge-indigo" style="margin-bottom:0.5rem;">Week 1 · Network Scope</span>
        <h2 style="margin:0 0 0.4rem; font-size:1.05rem;">Intranet vs. Internet vs. Extranet</h2>
        <p class="tb-muted" style="font-size:13px; margin:0;">
            <strong>Intranet:</strong> Private organizational portal (TeamBoard) restricted to authenticated staff.<br>
            <strong>Extranet:</strong> Controlled external partner access (e.g., Supabase cloud storage endpoint).<br>
            <strong>Internet:</strong> Public global network accessible without institutional membership.
        </p>
    </section>

    <section class="tb-card">
        <span class="tb-badge tb-badge-teal" style="margin-bottom:0.5rem;">Week 2 · Full-Stack MVC</span>
        <h2 style="margin:0 0 0.4rem; font-size:1.05rem;">Laravel MVC &amp; Policy Flow</h2>
        <p class="tb-muted" style="font-size:13px; margin:0;">
            HTTP requests pass through <code>SecurityHeaders</code> and <code>EnsureAccountIsActive</code> middleware,
            route to dedicated Controllers, authorize against 7 Eloquent Policies, query via Eloquent Models,
            and render escaped Blade templates.
        </p>
    </section>

    <section class="tb-card">
        <span class="tb-badge tb-badge-amber" style="margin-bottom:0.5rem;">Week 3 · WCAG 2.1 AA</span>
        <h2 style="margin:0 0 0.4rem; font-size:1.05rem;">Accessibility &amp; UX Standards</h2>
        <p class="tb-muted" style="font-size:13px; margin:0;">
            Includes keyboard skip-to-content navigation, semantic landmarks (<code>&lt;aside&gt;</code>, <code>&lt;main&gt;</code>),
            <code>:focus-visible</code> indicators, <code>prefers-reduced-motion</code> compliance, and persistent High Contrast mode.
        </p>
    </section>
</div>

<div class="tb-grid tb-grid-2">
    <section class="tb-card">
        <h2 style="margin:0 0 0.65rem; font-size:1.05rem;">Keyboard Shortcuts &amp; Navigation</h2>
        <table class="tb-table">
            <thead>
                <tr>
                    <th>Shortcut / Control</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><code>Ctrl + K</code> / <code>Cmd + K</code></td>
                    <td>Open global Quick Jump Command Palette</td>
                </tr>
                <tr>
                    <td><code>Escape</code></td>
                    <td>Close Command Palette or mobile navigation drawer</td>
                </tr>
                <tr>
                    <td><code>Tab</code> (from page top)</td>
                    <td>Reveal Skip to Main Content WCAG landmark jump</td>
                </tr>
                <tr>
                    <td><code>High Contrast</code> button</td>
                    <td>Switch interface contrast borders &amp; focus rings</td>
                </tr>
            </tbody>
        </table>
    </section>

    <section class="tb-card">
        <h2 style="margin:0 0 0.65rem; font-size:1.05rem;">Security &amp; Operations Verification</h2>
        <ul style="margin:0; padding-left:1.2rem; font-size:13.5px; color:var(--tb-text); display:flex; flex-direction:column; gap:0.45rem;">
            <li><strong>CSRF &amp; XSS Defense:</strong> All forms enforce <code>@@csrf</code> / <code>X-CSRF-TOKEN</code> and Blade <code>&#123;&#123; &#125;&#125;</code> auto-escaping.</li>
            <li><strong>Private Document Storage:</strong> Files live outside <code>public/</code> and stream strictly through <code>DocumentPolicy</code>.</li>
            <li><strong>Transactional E-Commerce:</strong> Store checkout computes totals server-side and locks stock inside a database transaction.</li>
            <li><strong>Automated Diagnostics:</strong> Run <code>php artisan teamboard:security-audit</code> or query <code>/health</code> for live status.</li>
        </ul>
    </section>
</div>
@endsection
