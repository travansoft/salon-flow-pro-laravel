@extends('layouts.public')

@section('styles')
    .legal {
        max-width: 780px;
        margin: 0 auto;
        padding: 40px 0 8px;
    }

    .legal h1 {
        font-size: clamp(1.8rem, 4.5vw, 2.6rem);
        line-height: 1.15;
        letter-spacing: -.02em;
        margin: 0 0 8px;
        font-weight: 600;
    }

    .legal-updated {
        color: var(--brand-muted);
        font-size: .9rem;
        margin: 0 0 28px;
    }

    .legal h2 {
        font-size: 1.15rem;
        margin: 28px 0 8px;
        font-weight: 600;
    }

    .legal p,
    .legal li {
        line-height: 1.7;
        color: #3d3d3d;
    }

    .legal ul {
        padding-left: 22px;
        margin: 8px 0;
    }

    .legal a {
        color: var(--brand-magenta);
    }
@endsection

@section('content')
    <article class="legal">
        <h1>@yield('title')</h1>
        <p class="legal-updated">Last updated: @yield('updated', '6 December 2026')</p>

        @yield('legal')
    </article>
@endsection
