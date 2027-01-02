@extends('layouts.public')

@section('title', 'Confirm email - Trava Salon')
@section('noindex', '1')
@section('noAnalytics', '1')

@section('styles')
    @include('public.partials.signup-styles')
@endsection

@section('content')
    <section class="card" data-clarity-mask="True" style="max-width:520px;margin:40px auto">
        @if($confirmed)
            <h1 style="margin-top:0">Your email is confirmed</h1>
            <p>You can now use it to get back into your account.</p>
        @else
            <h1 style="margin-top:0">This link no longer works</h1>
            <p>Log in and send the confirmation mail again from your profile.</p>
        @endif
        <p><a class="btn" href="{{ route('salonLogin') }}">Log in</a></p>
    </section>
@endsection
