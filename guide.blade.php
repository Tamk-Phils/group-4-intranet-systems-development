@extends('layouts.app')

@section('title', 'Intranet Guide — TeamBoard')

@section('content')
<div class="tb-page-header tb-guide-header">
    <div>
        <p class="tb-guide-kicker">TeamBoard help centre</p>
        <h1 class="tb-page-title">Intranet Guide</h1>
        <p class="tb-muted" style="margin:0.25rem 0 0; max-width: 60ch;">
            Find people, keep up with internal notices, and share documents securely with your team.
        </p>
    </div>
</div>

<nav class="tb-card tb-guide-contents" aria-labelledby="guide-contents-heading">
    <h2 id="guide-contents-heading" class="tb-guide-section-title">On this page</h2>
    <ol class="tb-guide-contents-list">
        <li><a href="#getting-started">Getting started</a></li>
        <li><a href="#find-information">Find information</a></li>
        <li><a href="#share-documents">Share documents</a></li>
        <li><a href="#accessible-use">Accessible use</a></li>
        <li><a href="#need-help">Need help?</a></li>
    </ol>
</nav>

<div class="tb-guide-layout">
    <div class="tb-guide-main">
        <section id="getting-started" class="tb-card tb-guide-section" aria-labelledby="getting-started-heading">
            <p class="tb-guide-number" aria-hidden="true">01</p>
            <h2 id="getting-started-heading">Getting started</h2>
            <p>
                After signing in, the dashboard gives you a quick view of recent announcements,
                shared documents, departments, and active staff. Use the main navigation at the top
                of every page to move between the directory, notice board, documents, and this guide.
            </p>
            <ol class="tb-guide-steps">
                <li><strong>Start at Dashboard.</strong> Review the latest updates and shortcuts.</li>
                <li><strong>Use the main navigation.</strong> Each destination has a descriptive page heading.</li>
                <li><strong>Sign out when finished.</strong> Use the <em>Sign out</em> button in the header.</li>
            </ol>
        </section>

        <section id="find-information" class="tb-card tb-guide-section" aria-labelledby="find-information-heading">
            <p class="tb-guide-number" aria-hidden="true">02</p>
            <h2 id="find-information-heading">Find information</h2>
            <div class="tb-guide-feature-grid">
                <article>
                    <h3>Employee Directory</h3>
                    <p>Search by name, email, or job title, then filter results by department. Select a person’s name to view their profile.</p>
                    <a href="{{ route('employees.index') }}">Open Employee Directory</a>
                </article>
                <article>
                    <h3>Notice Board</h3>
                    <p>Read current announcements by category. Pinned notices appear first, and each notice shows its author and publication date.</p>
                    <a href="{{ route('announcements.index') }}">Open Notice Board</a>
                </article>
            </div>
        </section>

        <section id="share-documents" class="tb-card tb-guide-section" aria-labelledby="share-documents-heading">
            <p class="tb-guide-number" aria-hidden="true">03</p>
            <h2 id="share-documents-heading">Share documents</h2>
            <p>
                The Documents area is for internal files that colleagues need to access. Before uploading,
                check that the file is appropriate for the selected category and does not contain information
                that should be shared outside the organisation.
            </p>
            <ul class="tb-guide-checklist">
                <li>Choose a clear, descriptive title.</li>
                <li>Use the category that best describes the document.</li>
                <li>Confirm the file is the correct version before uploading.</li>
                <li>Download only files you recognise and expect to receive.</li>
            </ul>
            <a href="{{ route('documents.index') }}" class="tb-btn tb-btn-primary">Open Documents</a>
        </section>

        <section id="accessible-use" class="tb-card tb-guide-section" aria-labelledby="accessible-use-heading">
            <p class="tb-guide-number" aria-hidden="true">04</p>
            <h2 id="accessible-use-heading">Accessible use</h2>
            <p>
                TeamBoard supports keyboard navigation and screen readers. A visible focus indicator shows where
                you are on the page, and the “Skip to main content” link lets you bypass repeated navigation.
            </p>
            <dl class="tb-guide-definitions">
                <div>
                    <dt>Keyboard navigation</dt>
                    <dd>Press <kbd>Tab</kbd> to move forward, <kbd>Shift</kbd> + <kbd>Tab</kbd> to move back, and <kbd>Enter</kbd> to activate a link or button.</dd>
                </div>
                <div>
                    <dt>Reduced motion</dt>
                    <dd>If your device requests reduced motion, TeamBoard removes non-essential transitions and animations.</dd>
                </div>
                <div>
                    <dt>Responsive layout</dt>
                    <dd>Pages reflow for small screens and tables can be scrolled horizontally without hiding information.</dd>
                </div>
            </dl>
        </section>
    </div>

    <aside id="need-help" class="tb-card tb-guide-aside" aria-labelledby="need-help-heading">
        <p class="tb-guide-kicker">Quick reference</p>
        <h2 id="need-help-heading">Need help?</h2>
        <p class="tb-muted">If something looks incorrect or a link does not work, tell your TeamBoard administrator and include:</p>
        <ul>
            <li>the page you were using,</li>
            <li>the action you tried, and</li>
            <li>the message or result you saw.</li>
        </ul>
        <a href="{{ route('dashboard') }}" class="tb-btn tb-btn-secondary">Return to Dashboard</a>
    </aside>
</div>
@endsection
