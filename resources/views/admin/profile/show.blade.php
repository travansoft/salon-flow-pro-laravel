@extends('layouts.admin')

@section('title', 'My Profile')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">My profile</h1>
            <p class="sfp-page-subtitle">Your account details.</p>
        </div>
    </div>

    <div class="sfp-card">
        <div class="sfp-field">
            <label class="sfp-label">Name</label>
            <div>{{ $user->name }}</div>
        </div>

        <div class="sfp-field">
            <label class="sfp-label">Role</label>
            <div>{{ $role ?? '—' }}</div>
        </div>

        <div class="sfp-field">
            <label class="sfp-label">Username</label>
            <div>{{ $user->username }}</div>
        </div>

        <div class="sfp-field">
            <label class="sfp-label">Email</label>
            <div>{{ $user->email ?? '—' }}</div>
            @if($user->email)
                <span class="sfp-pill {{ $user->email_verified_at ? 'sfp-pill-green' : 'sfp-pill-amber' }}">{{ $user->email_verified_at ? 'Confirmed' : 'Not confirmed' }}</span>
            @endif
        </div>

        <div class="sfp-form-actions">
            @if($user->email && ! $user->email_verified_at)
                <form action="{{ $tenantUrl->route('profileEmail.resend') }}" method="POST">
                    @csrf
                    <button type="submit" class="sfp-btn-outline">Send confirmation again</button>
                </form>
            @endif
            <a href="{{ $tenantUrl->route('profileEmail.edit') }}" class="sfp-btn-outline">{{ $user->email ? 'Edit email' : 'Add email' }}</a>
            <a href="{{ $tenantUrl->route('password.edit') }}" class="sfp-btn-primary">Change password</a>
        </div>
    </div>
@endsection
