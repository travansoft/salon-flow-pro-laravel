@extends('layouts.super-admin')

@section('title', 'Edit admin notification emails')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Admin notification emails</h1>
            <p class="sfp-page-subtitle">These addresses are emailed when a new salon verifies its email and when a salon submits a payment. Leave empty to turn notifications off.</p>
        </div>
    </div>

    <div class="sfp-card">
        <form action="{{ $superAdminUrl->route('superAdmin.emailSettings.notifications.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="sfp-field">
                <label class="sfp-label">Email addresses</label>
                <textarea name="emails" rows="6" class="sfp-input" placeholder="one@example.com&#10;two@example.com">{{ old('emails', implode("\n", $emails)) }}</textarea>
                <span style="color:#66736F;font-size:13px">One per line, or separated by commas. Up to 20.</span>
                @error('emails')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-form-actions">
                <button type="submit" class="sfp-btn-primary">Save</button>
                <a href="{{ $superAdminUrl->route('superAdmin.emailSettings.index') }}" class="sfp-btn-outline">Cancel</a>
            </div>
        </form>
    </div>
@endsection
