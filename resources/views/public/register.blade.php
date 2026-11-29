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
        <h1 style="margin-top:0">@if($trial_days > 0)Start your {{ $trial_days }}-day free trial @else Create your salon account @endif</h1>
        <p style="color:var(--brand-muted)">Create your salon account.</p>

        @include('public.partials.signup-form')
    </section>
@endsection
