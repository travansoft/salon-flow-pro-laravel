@extends('layouts.super-admin')

@section('title', 'Subscription & payment settings')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Edit trial settings</h1>
            <p class="sfp-page-subtitle">How long new salons get to try the product. Online payment gateways are managed under Payment gateways.</p>
        </div>
    </div>

    <div class="sfp-card">
        <form action="{{ $superAdminUrl->route('superAdmin.subscriptionSettings.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="sfp-card-title">Trial offer</div>
            <div class="sfp-split-2">
                <div class="sfp-field">
                    <label class="sfp-label">Default trial days (0 to 365) *</label>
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

            <div class="sfp-split-2">
                <div class="sfp-field">
                    <label class="sfp-label">Launch offer *</label>
                    <select name="launch_offer_enabled" class="sfp-select">
                        <option value="0" @selected(! old('launch_offer_enabled', $settings['launch_offer_enabled']))>Off</option>
                        <option value="1" @selected(old('launch_offer_enabled', $settings['launch_offer_enabled']))>On</option>
                    </select>
                    <span style="color: #66736F; font-size: 13px;">Salons that signed up before the offer was first switched on do not qualify.</span>
                    @error('launch_offer_enabled')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="sfp-field">
                    <label class="sfp-label">Launch offer days (1 to 365) *</label>
                    <input type="number" min="1" max="365" name="launch_offer_days" class="sfp-input" value="{{ old('launch_offer_days', $settings['launch_offer_days']) }}">
                    @error('launch_offer_days')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="sfp-field">
                    <label class="sfp-label">Launch offer limit (salons) *</label>
                    <input type="number" min="1" max="10000" name="launch_offer_limit" class="sfp-input" value="{{ old('launch_offer_limit', $settings['launch_offer_limit']) }}">
                    @error('launch_offer_limit')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="sfp-form-actions">
                <button type="submit" class="sfp-btn-primary">Save</button>
                <a href="{{ $superAdminUrl->route('superAdmin.subscriptionSettings.show') }}" class="sfp-btn-outline">Cancel</a>
            </div>
        </form>
    </div>
@endsection
