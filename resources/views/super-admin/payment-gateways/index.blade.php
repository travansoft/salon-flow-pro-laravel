@extends('layouts.super-admin')

@section('title', 'Payment gateways')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Payment gateways</h1>
            <p class="sfp-page-subtitle">Tenants can pay online through every gateway that is switched on. Each gateway is controlled separately.</p>
        </div>
    </div>

    <div class="sfp-table-wrap">
        <div class="sfp-table-head-row" style="grid-template-columns: 1.5fr 1fr 1fr 1fr 2fr;">
            <div>Gateway</div>
            <div>Mode</div>
            <div>Credentials</div>
            <div>Status</div>
            <div></div>
        </div>

        @foreach($gateways as $row)
            <div class="sfp-table-row" style="grid-template-columns: 1.5fr 1fr 1fr 1fr 2fr;">
                <div><strong>{{ $row['gateway']->name }}</strong></div>
                <div>
                    <span class="sfp-pill {{ $row['gateway']->isLive() ? 'sfp-pill-green' : 'sfp-pill-amber' }}">{{ $row['gateway']->isLive() ? 'Live' : 'Test' }}</span>
                </div>
                <div>{{ $row['configured'] ? 'Configured' : 'Not set' }}</div>
                <div>
                    <span class="sfp-pill {{ $row['gateway']->is_enabled ? 'sfp-pill-green' : 'sfp-pill-red' }}">{{ $row['gateway']->is_enabled ? 'On' : 'Off' }}</span>
                </div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <a href="{{ $superAdminUrl->route('superAdmin.paymentGateways.edit', ['gateway' => $row['gateway']->code]) }}" class="sfp-btn-outline">Configure</a>

                    <form action="{{ $superAdminUrl->route('superAdmin.paymentGateways.toggle', ['gateway' => $row['gateway']->code]) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="enabled" value="{{ $row['gateway']->is_enabled ? 0 : 1 }}">
                        <button type="submit" class="{{ $row['gateway']->is_enabled ? 'sfp-btn-outline' : 'sfp-btn-primary' }}">{{ $row['gateway']->is_enabled ? 'Turn off' : 'Turn on' }}</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@endsection
