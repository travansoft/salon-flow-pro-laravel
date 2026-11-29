@extends('layouts.super-admin')

@section('title', 'Subscription & payment settings')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Subscription &amp; payment settings</h1>
            <p class="sfp-page-subtitle">Trial length and the payment details tenants see on their Subscription page.</p>
        </div>
    </div>

    <div class="sfp-card">
        <form action="{{ $superAdminUrl->route('superAdmin.subscriptionSettings.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="sfp-card-title">Free trial</div>
            <div class="sfp-split-2">
                <div class="sfp-field">
                    <label class="sfp-label">Trial days (0 to 365) *</label>
                    <input type="number" min="0" max="365" name="trial_days" class="sfp-input" value="{{ old('trial_days', $settings['trial_days']) }}">
                    <span style="color: #66736F; font-size: 13px;">0 disables the trial. Applies to future signups only.</span>
                    @error('trial_days')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="sfp-field">
                    <label class="sfp-label">Default plan for new trials *</label>
                    <select name="trial_plan_slug" class="sfp-select">
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->slug }}" @selected(old('trial_plan_slug', $settings['trial_plan_slug']) === $plan->slug)>{{ $plan->name }}</option>
                        @endforeach
                    </select>
                    @error('trial_plan_slug')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="sfp-card-title" style="margin-top: 24px;">UPI</div>
            <div class="sfp-field form-check">
                <input type="hidden" name="upi_enabled" value="0">
                <input type="checkbox" name="upi_enabled" value="1" class="form-check-input" @checked(old('upi_enabled', $settings['payment_upi_enabled']) === '1')>
                <label class="form-check-label sfp-label" style="display: inline; text-transform: none; letter-spacing: normal;">Accept UPI payments</label>
            </div>

            <div class="sfp-split-2">
                <div class="sfp-field">
                    <label class="sfp-label">UPI ID</label>
                    <input type="text" name="upi_id" class="sfp-input" value="{{ old('upi_id', $settings['payment_upi_id']) }}" placeholder="name@bank">
                    @error('upi_id')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="sfp-field">
                    <label class="sfp-label">UPI QR image (JPG or PNG, up to 1MB)</label>
                    <input type="file" name="upi_qr" class="sfp-input" accept=".jpg,.jpeg,.png">
                    @error('upi_qr')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                    @if ($qrUrl)
                        <div style="margin-top: 8px;">
                            <img src="{{ $qrUrl }}" alt="UPI QR" style="max-width: 140px;">
                            <div class="form-check">
                                <input type="checkbox" name="remove_upi_qr" value="1" class="form-check-input">
                                <label class="form-check-label">Remove QR image</label>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="sfp-card-title" style="margin-top: 24px;">Bank transfer</div>
            <div class="sfp-field form-check">
                <input type="hidden" name="bank_enabled" value="0">
                <input type="checkbox" name="bank_enabled" value="1" class="form-check-input" @checked(old('bank_enabled', $settings['payment_bank_enabled']) === '1')>
                <label class="form-check-label sfp-label" style="display: inline; text-transform: none; letter-spacing: normal;">Accept bank transfers (NEFT / IMPS / RTGS)</label>
            </div>

            <div class="sfp-split-2">
                <div class="sfp-field">
                    <label class="sfp-label">Account holder</label>
                    <input type="text" name="bank_holder" class="sfp-input" value="{{ old('bank_holder', $settings['payment_bank_holder']) }}">
                    @error('bank_holder')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="sfp-field">
                    <label class="sfp-label">Account number</label>
                    <input type="text" name="bank_account_number" class="sfp-input" value="{{ old('bank_account_number', $settings['payment_bank_account_number']) }}">
                    @error('bank_account_number')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="sfp-split-2">
                <div class="sfp-field">
                    <label class="sfp-label">IFSC</label>
                    <input type="text" name="bank_ifsc" class="sfp-input" value="{{ old('bank_ifsc', $settings['payment_bank_ifsc']) }}">
                    @error('bank_ifsc')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="sfp-field">
                    <label class="sfp-label">Bank name</label>
                    <input type="text" name="bank_name" class="sfp-input" value="{{ old('bank_name', $settings['payment_bank_name']) }}">
                    @error('bank_name')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="sfp-split-2">
                <div class="sfp-field">
                    <label class="sfp-label">Branch</label>
                    <input type="text" name="bank_branch" class="sfp-input" value="{{ old('bank_branch', $settings['payment_bank_branch']) }}">
                    @error('bank_branch')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="sfp-field">
                    <label class="sfp-label">Account type</label>
                    <input type="text" name="bank_account_type" class="sfp-input" value="{{ old('bank_account_type', $settings['payment_bank_account_type']) }}" placeholder="Current / Savings">
                    @error('bank_account_type')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="sfp-field">
                <label class="sfp-label">Note shown to tenants</label>
                <textarea name="payment_note" rows="3" class="sfp-textarea">{{ old('payment_note', $settings['payment_note']) }}</textarea>
                @error('payment_note')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-form-actions">
                <button type="submit" class="sfp-btn-primary">Save</button>
            </div>
        </form>
    </div>
@endsection
