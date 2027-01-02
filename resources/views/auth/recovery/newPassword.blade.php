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
        <p>Your old password stops working only when you save the new one.</p>

        <form action="{{ route('passwordReset.update') }}" method="POST" class="signup-form">
            @csrf
            @method('PUT')
            <div class="field">
                <label for="password">New password (at least 8 characters)</label>
                <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" required>
                @error('password')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>
            <div class="field">
                <label for="password_confirmation">Confirm new password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
            </div>
            <button type="submit" class="btn">Save new password</button>
        </form>
    </section>
@endsection
