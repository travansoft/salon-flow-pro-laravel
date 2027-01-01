@extends('layouts.public')

@section('title', 'Link not valid - Trava Salon')
@section('description', 'This confirmation link can no longer be used.')
@section('noindex', '1')
@section('noAnalytics', '1')

@section('content')
    <section class="card" style="max-width:600px;margin:40px auto;text-align:center">
        <h1 style="margin-top:0">This link is not valid</h1>
        <p>The confirmation link has expired or is incorrect. Enter your email to get a new one.</p>

        @if ($errors->any())
            <div class="notice notice-error">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('registration.resend') }}" method="POST" style="margin-top:20px">
            @csrf
            <input type="email" name="email" required placeholder="you@example.com" style="padding:13px 14px;border:1px solid #E4D8D1;border-radius:12px;font:inherit;width:100%;max-width:320px;margin-bottom:14px">
            <div><button type="submit" class="btn">Send a new link</button></div>
        </form>
    </section>
@endsection
