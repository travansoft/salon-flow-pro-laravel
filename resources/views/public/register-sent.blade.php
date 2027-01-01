@extends('layouts.public')

@section('title', 'Check your email - Trava Salon')
@section('description', 'Confirm your email to activate your Trava Salon account.')
@section('noindex', '1')

@section('content')
    <section class="card" data-clarity-mask="True" style="max-width:600px;margin:40px auto;text-align:center">
        <h1 style="margin-top:0">Check your email</h1>

        @if (session('status'))
            <div class="notice">{{ session('status') }}</div>
        @endif

        <p>We sent a confirmation link to <strong>{{ $email }}</strong>. Open it to activate your account and start your free trial. The link is valid for 48 hours.</p>
        @if($salonId)
            <div style="margin:18px 0;padding:14px;border-radius:14px;background:#FBF7F9;border:1px dashed var(--brand-magenta)">
                <div style="font-size:.85rem;color:var(--brand-muted)">Your Salon ID</div>
                <div style="font-size:1.5rem;font-weight:700;color:var(--brand-magenta)">{{ $salonId }}</div>
                @include('public.partials.salon-id-notice')
            </div>
        @endif
        <p style="color:var(--brand-muted)">Cannot find it? Check your spam folder, or request a new link.</p>

        <form action="{{ route('registration.resend') }}" method="POST" style="margin-top:20px">
            @csrf
            <input type="hidden" name="email" value="{{ $email }}">
            <button type="submit" class="btn btn-outline">Resend confirmation email</button>
        </form>
    </section>
@endsection
