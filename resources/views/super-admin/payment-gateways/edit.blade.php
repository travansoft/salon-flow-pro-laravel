@extends('layouts.super-admin')

@section('title', $driver->label().' settings')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">{{ $driver->label() }} settings</h1>
            <p class="sfp-page-subtitle">Merchant credentials from your {{ $driver->label() }} dashboard. Secrets are stored encrypted.</p>
        </div>
        <div>
            <a href="{{ $superAdminUrl->route('superAdmin.paymentGateways.index') }}" class="sfp-btn-outline">Back to gateways</a>
        </div>
    </div>

    <div class="sfp-card">
        <form action="{{ $superAdminUrl->route('superAdmin.paymentGateways.update', ['gateway' => $gateway->code]) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="sfp-field">
                <label class="sfp-label">Mode *</label>
                <select name="mode" class="sfp-select">
                    <option value="test" @selected(old('mode', $gateway->mode) === 'test')>Test (staging)</option>
                    <option value="live" @selected(old('mode', $gateway->mode) === 'live')>Live (production)</option>
                </select>
                @error('mode')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            @foreach($driver->credentialFields() as $field)
                <div class="sfp-field">
                    <label class="sfp-label">{{ $field['label'] }}{{ $field['required'] ? ' *' : '' }}</label>
                    @if($field['secret'])
                        <input type="password" name="{{ $field['key'] }}" class="sfp-input" autocomplete="new-password" placeholder="{{ $gateway->credential($field['key']) ? 'Saved — leave blank to keep' : '' }}">
                    @else
                        <input type="text" name="{{ $field['key'] }}" class="sfp-input" value="{{ old($field['key'], $gateway->credential($field['key'])) }}">
                    @endif
                    @if($field['help'])
                        <span style="color: #66736F; font-size: 13px;">{{ $field['help'] }}</span>
                    @endif
                    @error($field['key'])
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            @endforeach

            <div class="sfp-field">
                <label class="sfp-label">Webhook URL</label>
                <input type="text" class="sfp-input sfp-mono" value="{{ $webhook_url }}" readonly onclick="this.select()">
                <span style="color: #66736F; font-size: 13px;">Add this as the payment notification (webhook) URL in the {{ $driver->label() }} dashboard. Notifications are verified by signature and re-checked against the gateway before a payment is credited.</span>
            </div>

            <div class="sfp-form-actions">
                <button type="submit" class="sfp-btn-primary">Save</button>
            </div>
        </form>
    </div>
@endsection
