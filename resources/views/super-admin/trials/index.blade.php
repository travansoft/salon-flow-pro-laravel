@extends('layouts.super-admin')

@section('title', 'Trials')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Trials</h1>
            <p class="sfp-page-subtitle">Salons on a free trial, or whose trial has ended without a payment.</p>
        </div>
    </div>

    <form action="{{ $superAdminUrl->route('superAdmin.trials.index') }}" method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 16px;">
        <input type="text" name="search" class="sfp-input" style="max-width: 360px;" placeholder="Search by name, slug or subdomain" value="{{ $search }}">
        <button type="submit" class="sfp-btn-outline">Search</button>
    </form>

    <div class="sfp-table-wrap">
        <div class="sfp-table-head-row" style="grid-template-columns: 2fr 1.2fr 1.2fr 1fr;">
            <div>Name</div>
            <div>Salon ID</div>
            <div>Trial ends</div>
            <div></div>
        </div>

        @forelse ($tenants as $tenant)
            <div class="sfp-table-row" style="grid-template-columns: 2fr 1.2fr 1.2fr 1fr;">
                <div>{{ $tenant->name }}</div>
                <div>{{ $tenant->slug }}</div>
                <div>
                    {{ $tenant->trial_ends_at->format('d M Y') }}
                    @if ($tenant->trial_ends_at->isPast())
                        <span class="sfp-pill sfp-pill-red">Ended</span>
                    @endif
                </div>
                <div><a href="{{ $superAdminUrl->route('superAdmin.trials.show', $tenant) }}" class="sfp-btn-outline">View</a></div>
            </div>
        @empty
            <p class="sfp-empty-note">No trial salons found.</p>
        @endforelse
    </div>
@endsection
