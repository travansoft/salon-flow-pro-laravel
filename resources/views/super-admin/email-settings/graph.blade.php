@extends('layouts.super-admin')

@section('title', 'Edit Microsoft 365 settings')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Microsoft 365 (Graph) settings</h1>
            <p class="sfp-page-subtitle">Saving here does not change which mailer is active. Mail is sent as the From address, which must be the shared mailbox.</p>
        </div>
    </div>

    <div class="sfp-card">
        <form action="{{ $superAdminUrl->route('superAdmin.emailSettings.graph.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="sfp-split-2">
                <div class="sfp-field">
                    <label class="sfp-label">Directory (tenant) ID *</label>
                    <input type="text" name="tenant_id" class="sfp-input" value="{{ old('tenant_id', $settings['graph_tenant_id']) }}" autocomplete="off">
                    @error('tenant_id')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="sfp-field">
                    <label class="sfp-label">Application (client) ID *</label>
                    <input type="text" name="client_id" class="sfp-input" value="{{ old('client_id', $settings['graph_client_id']) }}" autocomplete="off">
                    @error('client_id')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="sfp-field">
                <label class="sfp-label">Client secret {{ $settings['graph_secret_saved'] ? '' : '*' }}</label>
                <input type="password" name="client_secret" class="sfp-input" value="" autocomplete="new-password" placeholder="{{ $settings['graph_secret_saved'] ? 'Secret saved (leave blank to keep it)' : '' }}">
                @error('client_secret')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-form-actions">
                <button type="submit" class="sfp-btn-primary">Save Microsoft 365 settings</button>
                <a href="{{ $superAdminUrl->route('superAdmin.emailSettings.index') }}" class="sfp-btn-outline">Cancel</a>
            </div>
        </form>
    </div>
@endsection
