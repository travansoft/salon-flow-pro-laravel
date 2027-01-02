@extends('layouts.super-admin')

@section('title', 'Edit account recovery')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Edit account recovery</h1>
        </div>
    </div>

    <div class="sfp-card">
        <form action="{{ $superAdminUrl->route('superAdmin.accountRecovery.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="sfp-field">
                <label class="sfp-label">Reset link lifetime (minutes) *</label>
                <input type="number" name="recovery_link_minutes" class="sfp-input" value="{{ old('recovery_link_minutes', $settings['recovery_link_minutes']) }}">
                @error('recovery_link_minutes')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-field">
                <label class="sfp-label">Recovery requests per email, per hour *</label>
                <input type="number" name="recovery_email_limit" class="sfp-input" value="{{ old('recovery_email_limit', $settings['recovery_email_limit']) }}">
                @error('recovery_email_limit')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-field">
                <label class="sfp-label">Recovery requests per IP address, per hour *</label>
                <input type="number" name="recovery_ip_limit" class="sfp-input" value="{{ old('recovery_ip_limit', $settings['recovery_ip_limit']) }}">
                @error('recovery_ip_limit')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-field">
                <label class="sfp-label">Failed web logins per minute *</label>
                <input type="number" name="login_attempt_limit" class="sfp-input" value="{{ old('login_attempt_limit', $settings['login_attempt_limit']) }}">
                @error('login_attempt_limit')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-field">
                <label class="sfp-label">Recovery mail: subject *</label>
                <input type="text" name="recovery_mail_subject" class="sfp-input" value="{{ old('recovery_mail_subject', $settings['recovery_mail_subject']) }}">
                @error('recovery_mail_subject')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
            <div class="sfp-field">
                <label class="sfp-label">Recovery mail: text *</label>
                <textarea name="recovery_mail_intro" rows="3" class="sfp-input">{{ old('recovery_mail_intro', $settings['recovery_mail_intro']) }}</textarea>
                @error('recovery_mail_intro')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-field">
                <label class="sfp-label">Password changed mail: subject *</label>
                <input type="text" name="password_changed_mail_subject" class="sfp-input" value="{{ old('password_changed_mail_subject', $settings['password_changed_mail_subject']) }}">
                @error('password_changed_mail_subject')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
            <div class="sfp-field">
                <label class="sfp-label">Password changed mail: text *</label>
                <textarea name="password_changed_mail_intro" rows="3" class="sfp-input">{{ old('password_changed_mail_intro', $settings['password_changed_mail_intro']) }}</textarea>
                @error('password_changed_mail_intro')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-field">
                <label class="sfp-label">Confirm email mail: subject *</label>
                <input type="text" name="confirm_email_mail_subject" class="sfp-input" value="{{ old('confirm_email_mail_subject', $settings['confirm_email_mail_subject']) }}">
                @error('confirm_email_mail_subject')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
            <div class="sfp-field">
                <label class="sfp-label">Confirm email mail: text *</label>
                <textarea name="confirm_email_mail_intro" rows="3" class="sfp-input">{{ old('confirm_email_mail_intro', $settings['confirm_email_mail_intro']) }}</textarea>
                @error('confirm_email_mail_intro')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-field">
                <label class="sfp-label">Owner email changed mail: subject *</label>
                <input type="text" name="owner_email_changed_mail_subject" class="sfp-input" value="{{ old('owner_email_changed_mail_subject', $settings['owner_email_changed_mail_subject']) }}">
                @error('owner_email_changed_mail_subject')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
            <div class="sfp-field">
                <label class="sfp-label">Owner email changed mail: text *</label>
                <textarea name="owner_email_changed_mail_intro" rows="3" class="sfp-input">{{ old('owner_email_changed_mail_intro', $settings['owner_email_changed_mail_intro']) }}</textarea>
                @error('owner_email_changed_mail_intro')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-form-actions">
                <button type="submit" class="sfp-btn-primary">Save</button>
                <a href="{{ $superAdminUrl->route('superAdmin.accountRecovery.show') }}" class="sfp-btn-outline">Cancel</a>
            </div>
        </form>
    </div>
@endsection
