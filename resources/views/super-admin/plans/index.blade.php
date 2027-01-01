@extends('layouts.super-admin')

@section('title', 'Plans & pricing')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Plans &amp; pricing</h1>
            <p class="sfp-page-subtitle">Price changes apply to future payments only.</p>
        </div>
        <div>
            <a href="{{ $superAdminUrl->route('superAdmin.plans.create') }}" class="sfp-btn-pill-dark">+ Add plan</a>
        </div>
    </div>

    <div class="sfp-table-wrap">
        <div class="sfp-table-head-row" style="grid-template-columns: 1.5fr 1fr 1fr 1fr 1fr 1fr 2fr;">
            <div>Plan</div>
            <div>Monthly</div>
            <div>Annual</div>
            <div>Users / branches</div>
            <div>Tenants</div>
            <div>Status</div>
            <div></div>
        </div>

        @forelse ($plans as $plan)
            <div class="sfp-table-row" style="grid-template-columns: 1.5fr 1fr 1fr 1fr 1fr 1fr 2fr;">
                <div>{{ $plan->name }} <span style="color: #94A19D;">({{ $plan->slug }})</span></div>
                <div>{{ Format::money($plan->price_monthly) }}</div>
                <div>{{ $plan->price_yearly !== null ? '₹'.$plan->price_yearly : '—' }}</div>
                <div>{{ $plan->max_users }} / {{ $plan->max_branches }}</div>
                <div>{{ $tenantCounts[$plan->id] }}</div>
                <div>
                    @if ($plan->is_active)
                        <span class="sfp-pill sfp-pill-green">Active</span>
                    @else
                        <span class="sfp-pill sfp-pill-neutral">Disabled</span>
                    @endif
                </div>
                <div style="display: flex; gap: 12px; align-items: center;">
                    <a href="{{ $superAdminUrl->route('superAdmin.plans.edit', $plan) }}" class="sfp-btn-outline">Edit</a>
                    <form action="{{ $superAdminUrl->route('superAdmin.plans.toggle', $plan) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <button type="submit" class="sfp-btn-outline">{{ $plan->is_active ? 'Disable' : 'Enable' }}</button>
                    </form>
                    <form action="{{ $superAdminUrl->route('superAdmin.plans.destroy', $plan) }}" method="POST" onsubmit="return confirm('Delete this plan?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="sfp-btn-link-danger">Delete</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="sfp-table-row" style="grid-template-columns: 1fr;">
                <div style="color: #94A19D;">No plans yet.</div>
            </div>
        @endforelse
    </div>
@endsection
