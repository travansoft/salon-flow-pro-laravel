@extends('layouts.admin')

@section('title', 'Membership Plans')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Membership plans</h1>
            <p class="sfp-page-subtitle">Plans you sell to clients for a member discount.</p>
        </div>
        <div style="display:flex;gap:9px">
            <a href="{{ $tenantUrl->route('memberships.index') }}" class="sfp-btn-outline">Members</a>
            @can('memberships.create')
                <a href="{{ $tenantUrl->route('membershipPlans.create') }}" class="sfp-btn-pill-dark">+ Add plan</a>
            @endcan
        </div>
    </div>

    <div class="sfp-table-wrap">
        <div class="sfp-table-head-row" style="grid-template-columns:1.4fr 100px 100px 100px 1.2fr 160px">
            <span>Plan</span>
            <span>Fee</span>
            <span>Years</span>
            <span>Discount</span>
            <span>Rules</span>
            <span></span>
        </div>

        @forelse ($plans as $plan)
            <div class="sfp-table-row" style="grid-template-columns:1.4fr 100px 100px 100px 1.2fr 160px">
                <span style="font-size:15px;font-weight:500">
                    {{ $plan->name }}
                    @unless ($plan->active)
                        <span class="sfp-pill sfp-pill-amber">Inactive</span>
                    @endunless
                </span>
                <span class="sfp-mono">₹{{ number_format((float) $plan->fee, 2) }}</span>
                <span>{{ $plan->duration_years }}</span>
                <span>{{ rtrim(rtrim((string) $plan->discount_percent, '0'), '.') }}%</span>
                <span style="font-size:13px;color:#66736F">
                    {{ $plan->applies_to_products ? 'Services & products' : 'Services only' }}
                    &middot; {{ $plan->stackable ? 'Stacks with discount' : 'No stacking' }}
                </span>
                <div style="text-align:right;display:flex;gap:6px;justify-content:flex-end">
                    @can('memberships.edit')
                        <a href="{{ $tenantUrl->route('membershipPlans.edit', $plan) }}" class="sfp-btn-outline">Edit</a>
                    @endcan
                    @can('memberships.delete')
                        <form method="POST" action="{{ $tenantUrl->route('membershipPlans.destroy', $plan) }}" style="margin:0" onsubmit="return confirm('Remove this plan? Existing memberships keep working.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="sfp-btn-outline">Remove</button>
                        </form>
                    @endcan
                </div>
            </div>
        @empty
            <div class="sfp-table-row" style="grid-template-columns:1fr">
                <p style="color:#66736F;margin:0">No plans yet.</p>
            </div>
        @endforelse
    </div>
@endsection
