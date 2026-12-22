@extends('layouts.admin')

@section('title', 'Memberships')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Memberships</h1>
            <p class="sfp-page-subtitle">Clients with a membership and when it ends.</p>
        </div>
        <div style="display:flex;gap:9px;flex-wrap:wrap">
            <a href="{{ $tenantUrl->route('membershipPlans.index') }}" class="sfp-btn-outline">Plans</a>
            @can('memberships.create')
                <a href="{{ $tenantUrl->route('memberships.create') }}" class="sfp-btn-pill-dark">+ Assign membership</a>
            @endcan
        </div>
    </div>

    @can('memberships.edit')
        <form method="POST" action="{{ $tenantUrl->route('memberships.updateSettings') }}" class="sfp-card" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-bottom:18px">
            @csrf
            @method('PUT')
            <label class="sfp-label" style="margin:0">Show memberships expiring within</label>
            <input type="number" min="1" max="365" name="membership_expiry_alert_days" value="{{ old('membership_expiry_alert_days', $expiryAlertDays) }}" class="sfp-input" style="width:90px;margin:0">
            <span style="font-size:13.5px;color:#66736F">days on the dashboard</span>
            <button type="submit" class="sfp-btn-outline">Save</button>
            @error('membership_expiry_alert_days')
                <span class="sfp-invalid-feedback">{{ $message }}</span>
            @enderror
        </form>
    @endcan

    <div class="sfp-table-wrap">
        <div class="sfp-table-head-row" style="grid-template-columns:1.4fr 1fr 1.2fr 120px 120px 110px">
            <span>Client</span>
            <span>Phone</span>
            <span>Plan</span>
            <span>Starts</span>
            <span>Ends</span>
            <span>Status</span>
        </div>

        @forelse ($memberships as $membership)
            @php($status = $membershipService->status($membership))
            <div class="sfp-table-row" style="grid-template-columns:1.4fr 1fr 1.2fr 120px 120px 110px">
                <span style="font-size:15px;font-weight:500">{{ $membership->client?->name }}</span>
                <span style="font-size:14px;color:#66736F">{{ $membership->client?->phone }}</span>
                <span>{{ $membership->plan?->name }}</span>
                <span class="sfp-mono" style="font-size:13px">{{ $membership->starts_on->format('d M Y') }}</span>
                <span class="sfp-mono" style="font-size:13px">{{ $membership->ends_on->format('d M Y') }}</span>
                <span class="sfp-pill {{ $status === 'active' ? 'sfp-pill-green' : ($status === 'upcoming' ? 'sfp-pill-blue' : 'sfp-pill-red') }}">{{ ucfirst($status) }}</span>
            </div>
        @empty
            <div class="sfp-table-row" style="grid-template-columns:1fr">
                <p style="color:#66736F;margin:0">No memberships assigned yet.</p>
            </div>
        @endforelse
    </div>
@endsection
