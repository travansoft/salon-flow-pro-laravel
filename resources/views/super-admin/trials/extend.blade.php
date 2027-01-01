@extends('layouts.super-admin')

@section('title', 'Extend trial')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Extend trial</h1>
            <p class="sfp-page-subtitle">{{ $tenant->name }} &middot; trial ends {{ $tenant->trial_ends_at->format('d M Y') }}</p>
        </div>
    </div>

    <div class="sfp-card">
        <form action="{{ $superAdminUrl->route('superAdmin.trials.extend.store', $tenant) }}" method="POST">
            @csrf
            <div class="sfp-field">
                <label class="sfp-label">Days to add *</label>
                <input type="number" min="1" max="365" name="days" class="sfp-input" value="{{ old('days') }}">
                <span style="color: #66736F; font-size: 13px;">Added to the current end date, or to today if the trial has ended.</span>
                @error('days')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
            <div class="sfp-field">
                <label class="sfp-label">Reason *</label>
                <input type="text" name="reason" maxlength="500" class="sfp-input" value="{{ old('reason') }}">
                @error('reason')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
            <div class="sfp-form-actions">
                <button type="submit" class="sfp-btn-primary">Extend trial</button>
                <a href="{{ $superAdminUrl->route('superAdmin.trials.show', $tenant) }}" class="sfp-btn-outline">Cancel</a>
            </div>
        </form>
    </div>
@endsection
