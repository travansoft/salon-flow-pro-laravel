@extends('layouts.public')

@section('title', 'Account activated - Trava Salon')

@section('content')
    <section class="card" style="max-width:640px;margin:40px auto;text-align:center">
        <h1 style="margin-top:0">Your salon is ready</h1>
        <p>Thanks for confirming your email. Your account for <strong>{{ $tenant->name }}</strong> is now active{{ $due ? ' and waiting for your first payment' : '' }}.</p>

        <div style="margin:22px 0;padding:18px;border-radius:14px;background:#FBF7F9;border:1px dashed var(--brand-magenta)">
            <div style="font-size:.85rem;color:var(--brand-muted)">Your Salon ID</div>
            <div style="font-size:1.8rem;font-weight:700;color:var(--brand-magenta);letter-spacing:.02em">{{ $tenant->slug }}</div>
            <div style="font-size:.85rem;color:var(--brand-muted)">Enter this on the mobile app, along with your username and password.</div>
            @include('public.partials.salon-id-notice')
        </div>

        @if($due)
            @include('public.partials.payment-due')

            <p><a class="btn" href="{{ $due['summary']['renew_url'] }}">Log in to complete your payment</a></p>
        @else
            <p><a class="btn" href="{{ $urls['subdomain'] }}">Sign in to your salon</a></p>
            <p style="font-size:.9rem;color:var(--brand-muted)">Or use <a href="{{ $urls['path'] }}">{{ $urls['path'] }}</a></p>
        @endif
    </section>
@endsection
