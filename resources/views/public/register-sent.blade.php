@extends('layouts.public')

@section('title', 'Check your email - Trava Salon')

@section('content')
    <section class="card" style="max-width:600px;margin:40px auto;text-align:center">
        <h1 style="margin-top:0">Check your email</h1>

        @if (session('status'))
            <div class="notice">{{ session('status') }}</div>
        @endif

        <p>We sent a confirmation link to <strong>{{ $email }}</strong>. Open it to activate your account and start your free trial. The link is valid for 48 hours.</p>
        <p style="color:var(--brand-muted)">Cannot find it? Check your spam folder, or request a new link.</p>

        <form action="{{ route('registration.resend') }}" method="POST" style="margin-top:20px">
            @csrf
            <input type="hidden" name="email" value="{{ $email }}">
            <button type="submit" class="btn btn-outline">Resend confirmation email</button>
        </form>
    </section>
@endsection
