@extends('layouts.admin')

@section('title', 'Edit Email')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">{{ $user->email ? 'Edit email' : 'Add email' }}</h1>
            <p class="sfp-page-subtitle">We send a link to confirm it. You use this email to get back into your account.</p>
        </div>
    </div>

    <div class="sfp-card">
        <form action="{{ $tenantUrl->route('profileEmail.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="sfp-field">
                <label class="sfp-label">Email *</label>
                <input type="email" name="email" class="sfp-input" value="{{ old('email', $user->email) }}" autocomplete="email">
                @error('email')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-field">
                <label class="sfp-label">Current password *</label>
                <input type="password" name="current_password" class="sfp-input" autocomplete="current-password">
                @error('current_password')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-form-actions">
                <button type="submit" class="sfp-btn-primary">Save and send link</button>
                <a href="{{ $tenantUrl->route('profile.show') }}" class="sfp-btn-outline">Cancel</a>
            </div>
        </form>
    </div>
@endsection
