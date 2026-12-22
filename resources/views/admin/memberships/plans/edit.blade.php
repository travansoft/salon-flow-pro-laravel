@extends('layouts.admin')

@section('title', 'Edit Membership Plan')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Edit membership plan</h1>
            <p class="sfp-page-subtitle">Changes apply to future bills of existing members.</p>
        </div>
    </div>

    <div class="sfp-card">
        <form action="{{ $tenantUrl->route('membershipPlans.update', $plan) }}" method="POST">
            @csrf
            @method('PUT')
            @include('admin.memberships.plans._form')

            <div class="sfp-form-actions">
                <button type="submit" class="sfp-btn-primary">Save</button>
                <a href="{{ $tenantUrl->route('membershipPlans.index') }}" class="sfp-btn-outline">Cancel</a>
            </div>
        </form>
    </div>
@endsection
