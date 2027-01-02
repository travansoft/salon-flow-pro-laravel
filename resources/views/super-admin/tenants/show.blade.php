@extends('layouts.super-admin')

@section('title', $tenant->name)

@section('content')
    <div class="sfp-page-header">
        <div style="display: flex; align-items: center; gap: 14px;">
            <div class="sfp-avatar-chip" style="width: 48px; height: 48px; font-size: 20px;">{{ strtoupper(substr($tenant->name, 0, 1)) }}</div>
            <div>
                <h1 class="sfp-page-title">{{ $tenant->name }}</h1>
                <p class="sfp-page-subtitle">
                    {{ $tenant->subdomain }} &middot; {{ $tenant->slug }}
                    <span class="sfp-pill {{ $tenant->is_active ? 'sfp-pill-green' : 'sfp-pill-neutral' }}">{{ $tenant->is_active ? 'Active' : 'Inactive' }}</span>
                    <span class="sfp-pill {{ $tenant->subscription_status->pill() }}">{{ $tenant->subscription_status->label() }}</span>
                    @include('super-admin.tenants._launchOfferPill')
                </p>
            </div>
        </div>
        <div class="sfp-card-actions">
            <a href="{{ $superAdminUrl->route('superAdmin.tenants.index') }}" class="sfp-btn-outline">&larr; All tenants</a>
            <a href="{{ $superAdminUrl->route('superAdmin.tenants.users.index', $tenant) }}" class="sfp-btn-outline">Manage users</a>
            <a href="{{ $superAdminUrl->route('superAdmin.tenants.edit', $tenant) }}" class="sfp-btn-pill-dark">Edit details</a>
        </div>
    </div>

    <div class="sfp-kpi-grid">
        <div class="sfp-card">
            <div class="sfp-label">Plan</div>
            <div class="sfp-heading sfp-kpi-value" style="font-size: 24px;">{{ $tenant->plan?->name ?? '—' }}</div>
            <div class="sfp-kpi-note">{{ $tenant->custom_price !== null ? 'Custom '.Format::money($tenant->custom_price).'/month' : 'Standard pricing' }} &middot; billed {{ $tenant->billing_period ?? 'monthly' }}</div>
        </div>

        <div class="sfp-card">
            <div class="sfp-label">Valid until</div>
            <div class="sfp-heading sfp-kpi-value" style="font-size: 24px;">{{ $validUntil?->format('d M Y') ?? 'No expiry' }}</div>
            <div class="sfp-kpi-note">{{ $validUntil ? "{$daysLeft} ".Str::plural('day', $daysLeft).' left' : 'Never expires' }}</div>
        </div>

        <div class="sfp-card">
            <div class="sfp-label">Users</div>
            <div class="sfp-heading sfp-kpi-value">{{ $activeUserCount }} <span style="font-size: 16px; color: #94A19D;">of {{ $tenant->userLimit() }}</span></div>
            <div class="sfp-kpi-note">Active users of limit</div>
        </div>

        <div class="sfp-card">
            <div class="sfp-label">Branches</div>
            <div class="sfp-heading sfp-kpi-value">{{ $activeBranchCount }} <span style="font-size: 16px; color: #94A19D;">of {{ $tenant->branchLimit() }}</span></div>
            <div class="sfp-kpi-note">Active branches of limit</div>
        </div>
    </div>

    <div class="sfp-stack">
        <div class="sfp-card">
            <div class="sfp-card-head">
                <div class="sfp-card-title">Salon details</div>
                <div class="sfp-card-actions">
                    <a href="{{ $superAdminUrl->route('superAdmin.tenants.edit', $tenant) }}" class="sfp-btn-outline">Edit</a>
                </div>
            </div>
            <div class="sfp-info-grid">
                @foreach ([
                    'Legal name' => $tenant->legal_name,
                    'Owner email' => $tenant->owner_email,
                    'Phone' => $tenant->phone,
                    'Address' => $tenant->address,
                    'Custom domain' => $tenant->custom_domain,
                    'GSTIN' => $tenant->gst_number,
                    'GST state code' => $tenant->gst_state_code,
                    'Default GST rate' => $tenant->default_gst_rate !== null ? "{$tenant->default_gst_rate}%" : null,
                    'Prices' => $tenant->gst_inclusive ? 'GST inclusive' : 'GST exclusive',
                    'Staff availability check' => $tenant->check_staff_availability ? 'On' : 'Off',
                    'Signed up' => $tenant->created_at?->format(Format::DateTimeFormat),
                    'Signup choice' => $tenant->signup_mode === null ? null : ($tenant->signup_mode === 'pay_now' ? 'Pay now' : 'Free trial'),
                ] as $label => $value)
                    <div>
                        <div class="sfp-info-label">{{ $label }}</div>
                        <div class="sfp-info-value">{{ $value ?? '—' }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        @include('super-admin.tenants._subscription')
    </div>
@endsection

@section('scripts')
    @if (old('_modal'))
        <script>
            document.getElementById(@json(old('_modal')))?.classList.add('show');
        </script>
    @endif
@endsection
