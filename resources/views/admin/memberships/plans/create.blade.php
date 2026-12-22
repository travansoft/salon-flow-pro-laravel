@extends('layouts.admin')

@section('title', 'Add Membership Plan')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Add membership plan</h1>
            <p class="sfp-page-subtitle">Set the fee, duration and the discount members receive when billed.</p>
        </div>
    </div>

    <div class="sfp-card">
        <form action="{{ $tenantUrl->route('membershipPlans.store') }}" method="POST">
            @csrf
            @include('admin.memberships.plans._form')

            <div class="sfp-form-actions">
                <button type="submit" class="sfp-btn-primary">Save</button>
                <a href="{{ $tenantUrl->route('membershipPlans.index') }}" class="sfp-btn-outline">Cancel</a>
            </div>
        </form>
    </div>
@endsection
