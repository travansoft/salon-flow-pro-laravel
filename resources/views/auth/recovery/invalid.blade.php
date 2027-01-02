@extends('layouts.public')

@section('title', 'Link no longer works - Trava Salon')
@section('noindex', '1')
@section('noAnalytics', '1')

@section('styles')
    @include('public.partials.signup-styles')
@endsection

@section('content')
    <section class="card" data-clarity-mask="True" style="max-width:520px;margin:40px auto">
        <h1 style="margin-top:0">This link no longer works</h1>
        <p>It was already used, it has expired, or a newer one was sent.</p>
        <p><a class="btn" href="{{ route('recovery.show') }}">Send me a new link</a></p>
    </section>
@endsection
