@extends('layouts.super-admin')

@section('title', 'Edit plan')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Edit plan</h1>
            <p class="sfp-page-subtitle">{{ $plan->name }} &middot; price changes apply to future payments only.</p>
        </div>
    </div>

    <div class="sfp-card">
        <form action="{{ $superAdminUrl->route('superAdmin.plans.update', $plan) }}" method="POST">
            @csrf
            @method('PUT')
            @include('super-admin.plans._form')
        </form>
    </div>
@endsection
