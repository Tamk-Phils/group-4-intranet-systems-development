<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#102e46">
    <meta name="description" content="TeamBoard employee management and intranet portal for Foundation Polytechnic, Ikot Ekpene.">
    <title>TeamBoard | Employee Management</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
</head>
<body class="landing-page">
    <a class="landing-skip" href="#main-content">Skip to content</a>
    <div class="landing-shell">
        <header class="landing-header">
            <a class="landing-brand" href="{{ route('home') }}" aria-label="TeamBoard home">
                <span class="brand-seal" aria-hidden="true"><span>TB</span></span>
                <span class="brand-name">TeamBoard</span>
            </a>
            <nav class="landing-nav" aria-label="Main navigation">
                <a class="nav-current" href="{{ route('home') }}" aria-current="page">Home</a>
                <a href="{{ route('register') }}">Employee Registration</a>
                <a href="{{ route('login') }}">Employee Dashboard</a>
                <a href="{{ route('login') }}">Admin Dashboard</a>
            </nav>
        </header>

        <main id="main-content" class="landing-main">
            <section class="intro-copy" aria-labelledby="page-title">
                <p class="eyebrow"><span></span> Foundation Polytechnic, Ikot Ekpene</p>
                <h1 id="page-title">Employee<br class="desktop-break"> Management<br class="desktop-break"> System</h1>
                <p class="intro-description">
                    A connected workplace starts with people. TeamBoard brings the employee directory, internal announcements, and shared documents together in one place, so your team can stay informed and get things done.
                </p>
                <div class="intro-actions">
                    <a class="primary-action" href="{{ route('login') }}">
                        <span>Enter the intranet</span>
                        <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4 10h11m-4-4 4 4-4 4" /></svg>
                    </a>
                    <a class="secondary-action" href="{{ route('register') }}">Register staff account</a>
                </div>
                <div class="intro-footnote"><span class="status-dot"></span> A shared space for the whole team</div>
            </section>

            <aside class="study-panel" aria-label="About the intranet">
                <div class="study-heading">
                    <span class="study-kicker">Our workplace</span>
                    <h2>A connected team<br>moves forward together.</h2>
                </div>
                <figure class="study-image">
                    <img src="https://images.unsplash.com/photo-1521737711867-e3b97375f902?auto=format&fit=crop&w=1200&q=85" alt="Colleagues working together around a table" fetchpriority="high">
                    <figcaption><span>TEAMBOARD</span><span>People. Updates. Together.</span></figcaption>
                </figure>
                <div class="study-footer">
                    <span class="study-mark" aria-hidden="true">T</span>
                    <p>One place to keep work moving.</p>
                    <a href="{{ route('login') }}" aria-label="Sign in to TeamBoard">
                        <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4 10h11m-4-4 4 4-4 4" /></svg>
                    </a>
                </div>
            </aside>
        </main>
        <footer class="landing-footer">
            <span>TeamBoard Intranet</span>
            <span>Foundation Polytechnic · Ikot Ekpene</span>
        </footer>
    </div>
</body>
</html>