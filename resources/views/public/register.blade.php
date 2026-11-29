@extends('layouts.public')

@section('title', 'Start your free trial - Trava Salon')

@section('styles')
    @include('public.partials.signup-styles')
@endsection

@section('nav')
    <a href="{{ route('landing') }}">Home</a>
@endsection

@section('content')
    <section class="card signup-card" style="max-width:720px;margin:0 auto">
        <h1 style="margin-top:0">Start your {{ $trialDays }}-day free trial</h1>
        <p style="color:var(--brand-muted)">Create your salon account. No payment needed to start.</p>

        @include('public.partials.signup-form')
    </section>
@endsection
