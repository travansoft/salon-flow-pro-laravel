<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title', 'Trava Salon')</title>
        <meta name="description" content="@yield('description', 'Trava Salon by Travansoft: billing, appointments, stock and staff for your salon.')">
        <link rel="canonical" href="{{ $site->url(request()->path()) }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="Trava Salon">
        <meta property="og:title" content="@yield('title', 'Trava Salon')">
        <meta property="og:description" content="@yield('description', 'Trava Salon by Travansoft: billing, appointments, stock and staff for your salon.')">
        <meta property="og:url" content="{{ $site->url(request()->path()) }}">
        <meta property="og:image" content="{{ $site->url('images/trava-salon-logo.png') }}">
        @hasSection('noindex')
            <meta name="robots" content="noindex">
        @endif
        @if($site->verificationCode())
            <meta name="google-site-verification" content="{{ $site->verificationCode() }}">
        @endif
        <link rel="icon" type="image/png" href="{{ asset('images/trava-salon-badge.png') }}">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

        <style>
            :root {
                --brand-magenta: #9F005D;
                --brand-amber: #F9B122;
                --brand-ink: #2B2B2B;
                --brand-bg: #FBF7F9;
                --brand-muted: #666666;
                --brand-line: #E9DCE3;
            }

            * {
                box-sizing: border-box;
            }

            body {
                margin: 0;
                min-height: 100vh;
                background: radial-gradient(circle at 20% 0%, #F6E7EF 0%, var(--brand-bg) 45%);
                color: var(--brand-ink);
                font-family: 'Outfit', system-ui, sans-serif;
                -webkit-font-smoothing: antialiased;
                line-height: 1.5;
            }

            a {
                color: var(--brand-magenta);
            }

            .container {
                width: min(1080px, 92vw);
                margin: 0 auto;
            }

            .site-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 20px 0;
            }

            .site-header img {
                height: 44px;
                width: auto;
            }

            .nav a {
                text-decoration: none;
                font-weight: 500;
            }

            .nav {
                display: flex;
                align-items: center;
                flex-wrap: wrap;
                justify-content: flex-end;
                gap: 6px 22px;
            }

            .nav a {
                margin-left: 0;
            }

            .nav .nav-cta {
                background: var(--brand-magenta);
                color: #fff;
                padding: 9px 18px;
                border-radius: 10px;
            }

            .btn {
                display: inline-block;
                border: none;
                border-radius: 12px;
                background: var(--brand-magenta);
                color: #fff;
                padding: 14px 26px;
                font: inherit;
                font-weight: 600;
                cursor: pointer;
                text-decoration: none;
                box-shadow: 0 10px 26px -12px rgba(159, 0, 93, .6);
            }

            .btn-outline {
                background: transparent;
                color: var(--brand-magenta);
                border: 1px solid var(--brand-magenta);
                box-shadow: none;
            }

            .card {
                background: #fff;
                border: 1px solid var(--brand-line);
                border-radius: 18px;
                padding: 28px;
            }

            .notice {
                border-radius: 12px;
                padding: 12px 16px;
                margin-bottom: 18px;
                background: #E8F5EC;
                color: #1E6B3A;
            }

            .notice-error {
                background: #FDECEC;
                color: #9B1C1C;
            }

            .site-footer {
                text-align: center;
                padding: 40px 0 28px;
                font-size: .85rem;
                color: var(--brand-magenta);
                letter-spacing: .06em;
                text-transform: uppercase;
            }

            .consent-banner {
                position: fixed;
                left: 16px;
                right: 16px;
                bottom: 16px;
                z-index: 20;
                display: flex;
                flex-wrap: wrap;
                gap: 12px;
                align-items: center;
                justify-content: space-between;
                max-width: 900px;
                margin: 0 auto;
                padding: 16px 20px;
                background: #fff;
                border: 1px solid var(--brand-line);
                border-radius: 16px;
                box-shadow: 0 18px 40px -20px rgba(43, 43, 43, .45);
            }

            .consent-banner[hidden] {
                display: none;
            }

            .consent-banner p {
                margin: 0;
                flex: 1 1 320px;
            }

            .whatsapp-button {
                position: fixed;
                right: 18px;
                bottom: 18px;
                z-index: 10;
                background: #1F8B4C;
                color: #fff;
                text-decoration: none;
                font-weight: 600;
                padding: 12px 18px;
                border-radius: 999px;
                box-shadow: 0 10px 24px -10px rgba(31, 139, 76, .7);
            }

            @yield('styles')
        </style>
    </head>
    <body>
        <div class="container">
            <header class="site-header">
                <a href="{{ route('landing') }}"><img src="{{ asset('images/trava-salon-logo.png') }}" alt="Trava Salon"></a>
                <nav class="nav">
                    <a href="{{ route('landing') }}#features">Features</a>
                    <a href="{{ route('pricing') }}">Pricing</a>
                    <a href="{{ route('about') }}">About</a>
                    <a href="{{ route('salonLogin') }}">Log in</a>
                    <a class="nav-cta" href="{{ route('registration.create') }}" @if($navTrialDays > 0) data-event="trial_click" data-position="header" @endif>{{ $navTrialDays > 0 ? 'Start free trial' : 'Get started' }}</a>
                </nav>
            </header>

            @yield('content')
        </div>

        @include('public.partials.site-footer')

        @if($site->whatsappUrl())
            <a class="whatsapp-button" href="{{ $site->whatsappUrl() }}" target="_blank" rel="noopener">WhatsApp us</a>
        @endif

        @yield('scripts')
        @include('public.partials.keep-source')

        @hasSection('noAnalytics')
        @elseif($site->analytics())
            @include('public.partials.analytics', ['analytics' => $site->analytics()])
        @endif
    </body>
</html>
