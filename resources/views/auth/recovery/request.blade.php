@extends('layouts.public')

@section('title', 'Get back into your account - Trava Salon')
@section('noindex', '1')
@section('noAnalytics', '1')

@section('styles')
    @include('public.partials.signup-styles')
@endsection

@section('content')
    <section class="card" data-clarity-mask="True" style="max-width:520px;margin:40px auto">
        <h1 style="margin-top:0">Get back into your account</h1>
        <p>Enter your registered email. We will send your salon ID, your user name and a button to set a new password.</p>

        @if (session('status'))
            <div class="notice">{{ session('status') }}</div>
        @endif

        <form action="{{ route('recovery.store') }}" method="POST" class="signup-form">
            @csrf
            <div class="field">
                <label for="email">Registered email</label>
                <input id="email" type="email" name="email" autocomplete="email" required>
                @error('email')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>
            <button type="submit" class="btn">Send the details</button>
        </form>

        <h2 style="font-size:1.05rem;margin-top:28px">No registered email?</h2>
        <p>Staff: ask your salon owner or admin. They can see your user name and set a new password.</p>
        <p>Owners, or anyone who can no longer open that email: contact Trava Salon support at <a href="mailto:{{ $site->supportEmail() }}">{{ $site->supportEmail() }}</a> or <a href="{{ $site->supportPhoneLink() }}">{{ $site->supportPhone() }}</a>.</p>
        <p><a href="{{ route('salonLogin') }}">Back to log in</a></p>
    </section>
@endsection
