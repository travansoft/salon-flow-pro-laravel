@extends('layouts.public')

@section('title', 'Set a new password - Trava Salon')
@section('noindex', '1')
@section('noAnalytics', '1')

@section('styles')
    @include('public.partials.signup-styles')
@endsection

@section('content')
    <section class="card" data-clarity-mask="True" style="max-width:520px;margin:40px auto">
        <h1 style="margin-top:0">Set a new password</h1>
        <form id="reset-link" action="{{ route('passwordReset.verify') }}" method="POST">
            @csrf
            <input type="hidden" name="token" id="reset-token">
            <p>Checking your link&hellip;</p>
        </form>
        <noscript><p class="notice notice-error">Please turn on JavaScript to use this link.</p></noscript>
    </section>
@endsection

@section('scripts')
    <script>
        (function () {
            var token = window.location.hash.slice(1);
            window.history.replaceState(null, '', window.location.pathname);
            document.getElementById('reset-token').value = token || '-';
            document.getElementById('reset-link').submit();
        })();
    </script>
@endsection
