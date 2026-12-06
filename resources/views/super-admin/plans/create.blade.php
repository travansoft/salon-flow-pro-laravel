@extends('layouts.super-admin')

@section('title', 'Add plan')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Add plan</h1>
        </div>
    </div>

    <div class="sfp-card">
        <form action="{{ $superAdminUrl->route('superAdmin.plans.store') }}" method="POST">
            @csrf
            @include('super-admin.plans._form')
        </form>
    </div>
@endsection
