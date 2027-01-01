@extends('layouts.super-admin')

@section('title', 'Tenants')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Tenants</h1>
            <p class="sfp-page-subtitle">Every salon studio on the platform.</p>
            <p class="sfp-page-subtitle">Launch offer ({{ $launchOffer['enabled'] ? 'on' : 'off' }}): {{ $launchOffer['used'] }} of {{ $launchOffer['limit'] }} places used, {{ $launchOffer['left'] }} left.</p>
        </div>
        <div>
            <a href="{{ $superAdminUrl->route('superAdmin.tenants.create') }}" class="sfp-btn-pill-dark">+ Add tenant</a>
        </div>
    </div>

    <form action="{{ $superAdminUrl->route('superAdmin.tenants.index') }}" method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 16px;">
        <input type="text" name="search" class="sfp-input" style="max-width: 360px;" placeholder="Search by name, slug or subdomain" value="{{ $search }}">
        <select name="subscription" class="sfp-select" style="max-width: 220px;" onchange="this.form.submit()">
            <option value="">All subscriptions</option>
            <option value="expiring" @selected($filter === 'expiring')>Expiring in 7 days</option>
            <option value="locked" @selected($filter === 'locked')>Locked</option>
            <option value="trialing" @selected($filter === 'trialing')>Free trial</option>
            <option value="active" @selected($filter === 'active')>Active</option>
            <option value="past_due" @selected($filter === 'past_due')>Past due</option>
            <option value="canceled" @selected($filter === 'canceled')>Canceled</option>
            <option value="pending_verification" @selected($filter === 'pending_verification')>Pending verification</option>
        </select>
        <select name="source" class="sfp-select" style="max-width: 200px;">
            <option value="">All sources</option>
            <option value="(direct)" @selected(($activeFilters['source'] ?? '') === '(direct)')>Direct (no source)</option>
            @foreach($sources as $source)
                <option value="{{ $source }}" @selected(($activeFilters['source'] ?? '') === $source)>{{ $source }}</option>
            @endforeach
        </select>
        <input type="date" name="from" class="sfp-input" style="max-width: 170px;" aria-label="Signed up from" value="{{ $activeFilters['from'] ?? '' }}">
        <input type="date" name="to" class="sfp-input" style="max-width: 170px;" aria-label="Signed up to" value="{{ $activeFilters['to'] ?? '' }}">
        <button type="submit" class="sfp-btn-outline">Filter</button>
    </form>

    @if (count($activeFilters) > 0)
        <div style="margin-bottom: 12px; font-size: 13px; color: #66736F;">
            Drill-down filters:
            @foreach ($activeFilters as $key => $value)
                <span class="sfp-pill sfp-pill-purple">{{ str_replace('_', ' ', $key) }}: {{ $value }}</span>
            @endforeach
            <a href="{{ $superAdminUrl->route('superAdmin.tenants.index') }}" class="sfp-action-link">Clear</a>
        </div>
    @endif

    <div class="sfp-table-wrap">
        <div class="sfp-table-head-row" style="grid-template-columns: 2fr 1.2fr 1fr 1.2fr 1.2fr 1.2fr 1.5fr;">
            <div>Name</div>
            <div>Subdomain</div>
            <div>Status</div>
            <div>Subscription</div>
            <div>Valid until</div>
            <div>Source</div>
            <div></div>
        </div>

        @foreach ($tenants as $tenant)
            <div class="sfp-table-row" style="grid-template-columns: 2fr 1.2fr 1fr 1.2fr 1.2fr 1.2fr 1.5fr;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div class="sfp-avatar-chip">{{ strtoupper(substr($tenant->name, 0, 1)) }}</div>
                    <span>{{ $tenant->name }}</span>
                    @include('super-admin.tenants._launchOfferPill')
                </div>
                <div>{{ $tenant->subdomain }}</div>
                <div>
                    @if ($tenant->is_active)
                        <span class="sfp-pill sfp-pill-green">Active</span>
                    @else
                        <span class="sfp-pill sfp-pill-neutral">Inactive</span>
                    @endif
                </div>
                <div>
                    <span class="sfp-pill {{ $tenant->subscription_status->value === 'locked' ? 'sfp-pill-red' : 'sfp-pill-blue' }}">{{ $tenant->subscription_status->label() }}</span>
                    @if ($tenant->plan)
                        <div style="color: #66736F; font-size: 12px;">{{ $tenant->plan->name }}</div>
                    @endif
                </div>
                <div>{{ $validUntil[$tenant->id]?->format('d M Y') ?? '—' }}</div>
                <div>
                    {{ $tenant->utm_source ?? '—' }}
                    @if($tenant->utm_campaign)
                        <div style="color: #66736F; font-size: 12px;">{{ $tenant->utm_campaign }}</div>
                    @endif
                </div>
                <div style="display: flex; gap: 12px; align-items: center;">
                    <a href="{{ $superAdminUrl->route('superAdmin.tenants.show', $tenant) }}" class="sfp-btn-outline">View</a>
                    <a href="{{ $superAdminUrl->route('superAdmin.tenants.edit', $tenant) }}" class="sfp-btn-outline">Edit</a>
                    <form action="{{ $superAdminUrl->route('superAdmin.tenants.destroy', $tenant) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="sfp-btn-link-danger">{{ $tenant->is_active ? 'Deactivate' : 'Activate' }}</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@endsection
