@extends('layouts.public')

@section('title', 'Start your free trial - Trava Salon')
@section('description', 'Create your Trava Salon account and set up billing, bookings and stock for your salon.')

@section('styles')
    @include('public.partials.signup-styles')
@endsection

@section('content')
    <section class="card signup-card" style="max-width:720px;margin:0 auto">
        <h1 style="margin-top:0">@if($trial_days > 0)Start your {{ $trial_days }}-day free trial @else Create your salon account @endif</h1>
        <p style="color:var(--brand-muted)">Tell us about your salon. You can <a href="{{ route('pricing') }}">compare plans</a> any time before you submit.</p>
        <p style="color:var(--brand-muted)">Already have an account? <a href="{{ route('salonLogin') }}">Log in</a></p>

        @include('public.partials.launch-offer')

        @include('public.partials.signup-form')
    </section>
@endsection
