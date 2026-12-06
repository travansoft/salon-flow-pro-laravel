@extends('layouts.super-admin')

@section('title', 'Edit SMTP settings')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">SMTP settings</h1>
            <p class="sfp-page-subtitle">Saving here does not change which mailer is active.</p>
        </div>
    </div>

    <div class="sfp-card">
        <form action="{{ $superAdminUrl->route('superAdmin.emailSettings.smtp.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="sfp-split-2">
                <div class="sfp-field">
                    <label class="sfp-label">SMTP host *</label>
                    <input type="text" name="host" class="sfp-input" value="{{ old('host', $settings['host']) }}" placeholder="smtp.example.com">
                    @error('host')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="sfp-field">
                    <label class="sfp-label">Port *</label>
                    <input type="number" min="1" max="65535" name="port" class="sfp-input" value="{{ old('port', $settings['port']) }}">
                    @error('port')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="sfp-split-2">
                <div class="sfp-field">
                    <label class="sfp-label">Encryption *</label>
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

            <div class="sfp-form-actions">
                <button type="submit" class="sfp-btn-primary">Save SMTP settings</button>
                <a href="{{ $superAdminUrl->route('superAdmin.emailSettings.index') }}" class="sfp-btn-outline">Cancel</a>
            </div>
        </form>
    </div>
@endsection
