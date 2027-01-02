@extends('layouts.super-admin')

@section('title', 'Change owner email')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Change owner email &mdash; {{ $tenant->name }}</h1>
            <p class="sfp-page-subtitle">Check who is asking before you change anything. Both addresses are told.</p>
        </div>
    </div>

    <div class="sfp-card">
        <div class="sfp-card-title">On record</div>
        <p><strong>Owner:</strong> {{ $owner->name }} ({{ $owner->username }})</p>
        <p><strong>Current email:</strong> {{ $owner->email ?? '—' }}</p>
        <p><strong>Salon phone to call:</strong> {{ $tenant->phone ?? '—' }}</p>
        <p><strong>GSTIN:</strong> {{ $tenant->gst_number ?? '—' }}</p>
        <p><strong>Recent payment references:</strong> {{ $paymentReferences->isEmpty() ? '—' : $paymentReferences->implode(', ') }}</p>
    </div>

    <div class="sfp-card" style="margin-top:20px">
        <form action="{{ $superAdminUrl->route('superAdmin.tenants.users.ownerEmail.update', [$tenant, $owner]) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="sfp-field">
                <label class="sfp-label">New email *</label>
                <input type="email" name="email" class="sfp-input" value="{{ old('email') }}">
                @error('email')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-field">
                <div class="form-check">
                    <input type="checkbox" name="phone_checked" value="1" id="phone_checked" class="form-check-input" @checked(old('phone_checked'))>
                    <label class="form-check-label" for="phone_checked">I called the salon phone on record and the owner asked for this *</label>
                </div>
                @error('phone_checked')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-split-2">
                <div class="sfp-field">
                    <label class="sfp-label">Second check *</label>
                    <select name="second_check_type" class="sfp-select">
                        <option value="payment_reference" @selected(old('second_check_type') === 'payment_reference')>Last payment reference</option>
                        <option value="gstin" @selected(old('second_check_type') === 'gstin')>GSTIN</option>
                    </select>
                    @error('second_check_type')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                <div class="sfp-field">
                    <label class="sfp-label">What the owner told you *</label>
                    <input type="text" name="second_check_value" class="sfp-input" value="{{ old('second_check_value') }}">
                    @error('second_check_value')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="sfp-field">
                <label class="sfp-label">Note *</label>
                <textarea name="note" rows="3" class="sfp-input">{{ old('note') }}</textarea>
                @error('note')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-form-actions">
                <button type="submit" class="sfp-btn-primary">Change email</button>
                <a href="{{ $superAdminUrl->route('superAdmin.tenants.users.edit', [$tenant, $owner]) }}" class="sfp-btn-outline">Cancel</a>
            </div>
        </form>
    </div>

    @if($changes->isNotEmpty())
        <div class="sfp-card" style="margin-top:20px">
            <div class="sfp-card-title">Earlier changes</div>
            @foreach($changes as $change)
                <p>{{ $change->created_at->format('d M Y, H:i') }} &middot; {{ $change->platform_admin_name }} &middot; {{ $change->old_email ?? '—' }} &rarr; {{ $change->new_email }}<br>{{ $change->note }}</p>
            @endforeach
        </div>
    @endif
@endsection
