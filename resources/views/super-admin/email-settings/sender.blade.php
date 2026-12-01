@extends('layouts.super-admin')

@section('title', 'Edit active mailer and sender')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Active mailer and sender</h1>
            <p class="sfp-page-subtitle">Choose which provider sends the platform's emails. Set the provider up first on the Email settings page.</p>
        </div>
    </div>

    <div class="sfp-card">
        <form action="{{ $superAdminUrl->route('superAdmin.emailSettings.sender.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="sfp-field">
                <label class="sfp-label">Active mailer *</label>
                <select name="mailer" class="sfp-select">
                    @foreach(['smtp' => 'SMTP', 'graph' => 'Microsoft 365 (Graph API, shared mailbox)', 'log' => 'Log only (writes emails to the log, for development)'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('mailer', $settings['mailer'] ?? 'smtp') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('mailer')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-split-2">
                <div class="sfp-field">
                    <label class="sfp-label">From address *</label>
                    <input type="email" name="from_address" class="sfp-input" value="{{ old('from_address', $settings['from_address']) }}">
                    <span style="color:#66736F;font-size:13px">For Microsoft 365 this must be the shared mailbox.</span>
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
                <button type="submit" class="sfp-btn-primary">Save</button>
                <a href="{{ $superAdminUrl->route('superAdmin.emailSettings.index') }}" class="sfp-btn-outline">Cancel</a>
            </div>
        </form>
    </div>
@endsection
