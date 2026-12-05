@extends('layouts.super-admin')

@section('title', 'Email settings')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Email settings</h1>
            <p class="sfp-page-subtitle">How the platform sends verification, payment and reminder emails.</p>
        </div>
    </div>

    @if(session('email_test_error'))
        <div class="sfp-alert-error">Test email failed: {{ session('email_test_error') }}</div>
    @endif

    <div class="sfp-card">
        <div style="display:flex;justify-content:space-between;align-items:center">
            <div class="sfp-card-title">Active mailer and sender</div>
            <a href="{{ $superAdminUrl->route('superAdmin.emailSettings.sender.edit') }}" class="sfp-btn-outline">Edit</a>
        </div>
        <p><strong>Sending with:</strong> <span class="sfp-pill sfp-pill-green">{{ $settings['active_label'] }}</span></p>
        <p><strong>From address:</strong> {{ $settings['from_address'] ?? '—' }}</p>
        <p><strong>From name:</strong> {{ $settings['from_name'] ?? '—' }}</p>
    </div>

    <div class="sfp-card" style="margin-top:20px">
        <div style="display:flex;justify-content:space-between;align-items:center">
            <div class="sfp-card-title">
                SMTP
                @if($settings['smtp_active'])
                    <span class="sfp-pill sfp-pill-green">Active</span>
                @elseif(! $settings['smtp_configured'])
                    <span class="sfp-pill sfp-pill-neutral">Not set up</span>
                @else
                    <span class="sfp-pill sfp-pill-neutral">Not in use</span>
                @endif
            </div>
            <a href="{{ $superAdminUrl->route('superAdmin.emailSettings.smtp.edit') }}" class="sfp-btn-outline">Edit</a>
        </div>
        <p><strong>Host:</strong> {{ $settings['host'] ?? '—' }}</p>
        <p><strong>Port:</strong> {{ $settings['port'] ?? '—' }}</p>
        <p><strong>Encryption:</strong> {{ strtoupper($settings['encryption']) }}</p>
        <p><strong>Username:</strong> {{ $settings['username'] ?? '—' }}</p>
        <p><strong>Password:</strong> {{ $settings['password_saved'] ? 'Saved' : 'Not set' }}</p>
    </div>

    <div class="sfp-card" style="margin-top:20px">
        <div style="display:flex;justify-content:space-between;align-items:center">
            <div class="sfp-card-title">
                Microsoft 365 (Graph)
                @if($settings['graph_active'])
                    <span class="sfp-pill sfp-pill-green">Active</span>
                @elseif(! $settings['graph_configured'])
                    <span class="sfp-pill sfp-pill-neutral">Not set up</span>
                @else
                    <span class="sfp-pill sfp-pill-neutral">Not in use</span>
                @endif
            </div>
            <a href="{{ $superAdminUrl->route('superAdmin.emailSettings.graph.edit') }}" class="sfp-btn-outline">Edit</a>
        </div>
        <p><strong>Directory (tenant) ID:</strong> {{ $settings['graph_tenant_id'] ?? '—' }}</p>
        <p><strong>Application (client) ID:</strong> {{ $settings['graph_client_id'] ?? '—' }}</p>
        <p><strong>Client secret:</strong> {{ $settings['graph_secret_saved'] ? 'Saved' : 'Not set' }}</p>
        <p style="color:#66736F;font-size:13px">Mail is sent as the From address above, which must be the shared mailbox.</p>
    </div>

    <div class="sfp-card" style="margin-top:20px">
        <div style="display:flex;justify-content:space-between;align-items:center">
            <div class="sfp-card-title">Admin notifications</div>
            <a href="{{ $superAdminUrl->route('superAdmin.emailSettings.notifications.edit') }}" class="sfp-btn-outline">Edit</a>
        </div>
        <p style="color:#66736F;font-size:13px">Emailed when a new salon verifies its email and when a salon submits a payment.</p>
        @forelse($settings['notification_emails'] as $email)
            <p style="margin:4px 0">{{ $email }}</p>
        @empty
            <p style="color:#94A19D">No recipients. Nobody is notified.</p>
        @endforelse
    </div>

    <div class="sfp-card" style="margin-top:20px">
        <h2 class="sfp-card-title">Send test email</h2>
        <p style="color:#66736F;font-size:13px">Sends using the active mailer: <strong>{{ $settings['active_label'] }}</strong>.</p>

        <form action="{{ $superAdminUrl->route('superAdmin.emailSettings.test') }}" method="POST">
            @csrf

            <div class="sfp-field">
                <label class="sfp-label">Recipient email *</label>
                <input type="email" name="test_recipient" class="sfp-input" value="{{ old('test_recipient') }}">
                @error('test_recipient')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-form-actions">
                <button type="submit" class="sfp-btn-primary">Send test email</button>
            </div>
        </form>
    </div>
@endsection
