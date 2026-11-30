@extends('layouts.public')

@section('title', 'Trava Salon')

@section('styles')
    @include('public.partials.signup-styles')

    .hero {
        text-align: center;
        padding: 36px 0 28px;
    }

    .hero h1 {
        font-size: clamp(1.9rem, 4vw, 2.8rem);
        margin: 0 0 12px;
        font-weight: 600;
    }

    .hero p {
        margin: 0 auto;
        max-width: 36rem;
        color: var(--brand-muted);
        font-size: 1.1rem;
    }

    .rule {
        width: 56px;
        height: 4px;
        border-radius: 4px;
        background: var(--brand-amber);
        margin: 22px auto;
    }

    .section-title {
        text-align: center;
        font-size: 1.7rem;
        margin: 56px 0 8px;
    }

    .plans {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
        margin-top: 24px;
    }

    .plan {
        display: flex;
        flex-direction: column;
    }

    .plan h3 {
        margin: 0;
        font-size: 1.25rem;
    }

    .plan .price {
        font-size: 2rem;
        font-weight: 700;
        color: var(--brand-magenta);
        margin: 10px 0 2px;
    }

    .plan .price small {
        font-size: .9rem;
        font-weight: 400;
        color: var(--brand-muted);
    }

    .plan ul {
        list-style: none;
        padding: 0;
        margin: 16px 0 0;
    }

    .plan li {
        padding: 5px 0;
        border-top: 1px solid var(--brand-line);
        font-size: .95rem;
    }

    .plan-actions {
        margin-top: auto;
        padding-top: 24px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .plan-actions .btn {
        margin: 0;
        text-align: center;
    }

    .signup-wrap {
        max-width: 720px;
        margin: 24px auto 0;
    }

    .gst-note {
        text-align: center;
        color: var(--brand-muted);
        font-size: .85rem;
        margin-top: 14px;
    }
@endsection

@section('nav')
    <a href="#pricing">Pricing</a>
    <a href="{{ route('about') }}">About</a>
    <a href="#signup">@if($trial_days > 0)Start free trial @else Sign up @endif</a>
@endsection

@section('content')
    <section class="hero">
        <h1>Run the floor, not the paperwork.</h1>
        <div class="rule"></div>
        <p>Billing, bookings, stock and staff for your salon, in one place. Works from your phone.</p>
    </section>

    <section id="pricing">
        <h2 class="section-title">Simple pricing</h2>
        @if($trial_days > 0)
            <p style="text-align:center;color:var(--brand-muted);margin:0">Every plan starts with a {{ $trial_days }}-day free trial, or buy now to start right away.</p>
        @endif

        <div class="plans">
            @foreach ($plans as $plan)
                <div class="card plan">
                    <h3>{{ $plan['name'] }}</h3>
                    <div class="price">&#8377;{{ number_format($plan['price_monthly']) }}<small> / month</small></div>
                    @if ($plan['price_yearly'])
                        <div style="font-size:.9rem;color:var(--brand-muted)">or &#8377;{{ number_format($plan['price_yearly']) }} / year</div>
                    @endif
                    <ul>
                        @if ($plan['max_users'])
                            <li>Up to {{ $plan['max_users'] }} users</li>
                        @endif
                        @if ($plan['max_branches'])
                            <li>{{ $plan['max_branches'] }} {{ $plan['max_branches'] === 1 ? 'branch' : 'branches' }}</li>
                        @endif
                        @if ($plan['extra_branch_price'])
                            <li>Extra branch &#8377;{{ number_format($plan['extra_branch_price']) }} / month</li>
                        @endif
                        @foreach ($plan['feature_labels'] as $label)
                            <li>{{ $label }}</li>
                        @endforeach
                    </ul>
                    <div class="plan-actions">
                        @if($trial_days > 0)
                            <a class="btn" href="{{ route('landing', ['plan' => $plan['slug'], 'mode' => 'trial']) }}#signup">Start {{ $trial_days }}-day free trial</a>
                        @endif
                        <a class="btn {{ $trial_days > 0 ? 'btn-outline' : '' }}" href="{{ route('landing', ['plan' => $plan['slug'], 'mode' => 'pay']) }}#signup">Buy now</a>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="gst-note">Prices exclude 18% GST.</div>
    </section>

    <section id="signup">
        <h2 class="section-title">@if($trial_days > 0)Start your {{ $trial_days }}-day free trial @else Create your salon account @endif</h2>
        <p style="text-align:center;color:var(--brand-muted);margin:0">Pick a plan and tell us about your salon.</p>

        <div class="card signup-wrap">
            @include('public.partials.signup-form')
        </div>
    </section>
@endsection
