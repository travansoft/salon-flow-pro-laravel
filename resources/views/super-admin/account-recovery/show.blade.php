@extends('layouts.super-admin')

@section('title', 'Account recovery')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Account recovery</h1>
            <p class="sfp-page-subtitle">Link lifetime, limits and mail texts. The sender is set under Email settings.</p>
        </div>
        <div>
            <a href="{{ $superAdminUrl->route('superAdmin.accountRecovery.edit') }}" class="sfp-btn-pill-dark">Edit</a>
        </div>
    </div>

    <div class="sfp-card">
        <div class="sfp-card-title">Limits</div>
        <p><strong>Reset link lifetime (minutes):</strong> {{ $settings['recovery_link_minutes'] }}</p>
        <p><strong>Recovery requests per email, per hour:</strong> {{ $settings['recovery_email_limit'] }}</p>
        <p><strong>Recovery requests per IP address, per hour:</strong> {{ $settings['recovery_ip_limit'] }}</p>
        <p><strong>Failed web logins per minute:</strong> {{ $settings['login_attempt_limit'] }}</p>
    </div>

    <div class="sfp-card" style="margin-top:20px">
        <div class="sfp-card-title">Recovery mail</div>
        <p><strong>Subject:</strong> {{ $settings['recovery_mail_subject'] }}</p>
        <p style="white-space:pre-line">{{ $settings['recovery_mail_intro'] }}</p>
    </div>

    <div class="sfp-card" style="margin-top:20px">
        <div class="sfp-card-title">Password changed mail</div>
        <p><strong>Subject:</strong> {{ $settings['password_changed_mail_subject'] }}</p>
        <p style="white-space:pre-line">{{ $settings['password_changed_mail_intro'] }}</p>
    </div>

    <div class="sfp-card" style="margin-top:20px">
        <div class="sfp-card-title">Confirm email mail</div>
        <p><strong>Subject:</strong> {{ $settings['confirm_email_mail_subject'] }}</p>
        <p style="white-space:pre-line">{{ $settings['confirm_email_mail_intro'] }}</p>
    </div>

    <div class="sfp-card" style="margin-top:20px">
        <div class="sfp-card-title">Owner email changed mail</div>
        <p><strong>Subject:</strong> {{ $settings['owner_email_changed_mail_subject'] }}</p>
        <p style="white-space:pre-line">{{ $settings['owner_email_changed_mail_intro'] }}</p>
    </div>
@endsection
