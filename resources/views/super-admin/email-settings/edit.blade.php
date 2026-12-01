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
        <form action="{{ $superAdminUrl->route('superAdmin.emailSettings.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="sfp-field">
                <label class="sfp-label">Mailer *</label>
                <select name="mailer" class="sfp-select">
                    <option value="smtp" @selected(old('mailer', $settings['mailer'] ?? 'smtp') === 'smtp')>SMTP</option>
                    <option value="graph" @selected(old('mailer', $settings['mailer']) === 'graph')>Microsoft 365 (Graph API, shared mailbox)</option>
                    <option value="log" @selected(old('mailer', $settings['mailer']) === 'log')>Log only (writes emails to the log, for development)</option>
                </select>
                @error('mailer')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-split-2">
                <div class="sfp-field">
                    <label class="sfp-label">SMTP host</label>
                    <input type="text" name="host" class="sfp-input" value="{{ old('host', $settings['host']) }}" placeholder="smtp.example.com">
                    @error('host')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="sfp-field">
                    <label class="sfp-label">Port</label>
                    <input type="number" min="1" max="65535" name="port" class="sfp-input" value="{{ old('port', $settings['port']) }}">
                    @error('port')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="sfp-split-2">
                <div class="sfp-field">
                    <label class="sfp-label">Encryption</label>
                    <select name="encryption" class="sfp-select">
                        @foreach(['tls' => 'TLS (STARTTLS, usually port 587)', 'ssl' => 'SSL (usually port 465)', 'none' => 'None'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('encryption', $settings['encryption']) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('encryption')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="sfp-field">
                    <label class="sfp-label">Username</label>
                    <input type="text" name="username" class="sfp-input" value="{{ old('username', $settings['username']) }}" autocomplete="off">
                    @error('username')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="sfp-field">
                <label class="sfp-label">Password</label>
                <input type="password" name="password" class="sfp-input" value="" autocomplete="new-password" placeholder="{{ $settings['password_saved'] ? 'Password saved (leave blank to keep it)' : '' }}">
                @error('password')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <h2 class="sfp-card-title" style="margin-top:8px">Microsoft 365 (Graph)</h2>
            <p style="color:#66736F;font-size:13px">Only used when the mailer is Microsoft 365. Mail is sent as the From address below, which must be the shared mailbox.</p>

            <div class="sfp-split-2">
                <div class="sfp-field">
                    <label class="sfp-label">Directory (tenant) ID</label>
                    <input type="text" name="graph_tenant_id" class="sfp-input" value="{{ old('graph_tenant_id', $settings['graph_tenant_id']) }}" autocomplete="off">
                    @error('graph_tenant_id')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="sfp-field">
                    <label class="sfp-label">Application (client) ID</label>
                    <input type="text" name="graph_client_id" class="sfp-input" value="{{ old('graph_client_id', $settings['graph_client_id']) }}" autocomplete="off">
                    @error('graph_client_id')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="sfp-field">
                <label class="sfp-label">Client secret</label>
                <input type="password" name="graph_client_secret" class="sfp-input" value="" autocomplete="new-password" placeholder="{{ $settings['graph_secret_saved'] ? 'Secret saved (leave blank to keep it)' : '' }}">
                @error('graph_client_secret')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-split-2">
                <div class="sfp-field">
                    <label class="sfp-label">From address *</label>
                    <input type="email" name="from_address" class="sfp-input" value="{{ old('from_address', $settings['from_address']) }}">
                    @error('from_address')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="sfp-field">
                    <label class="sfp-label">From name</label>
                    <input type="text" name="from_name" class="sfp-input" value="{{ old('from_name', $settings['from_name']) }}">
                    @error('from_name')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="sfp-form-actions">
                <button type="submit" class="sfp-btn-primary">Save email settings</button>
            </div>
        </form>
    </div>

    <div class="sfp-card" style="margin-top:20px">
        <h2 class="sfp-card-title">Send test email</h2>
        <p style="color:#66736F;font-size:13px">Uses the saved settings above. Save first, then send.</p>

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
