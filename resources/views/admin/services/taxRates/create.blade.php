@extends('layouts.admin')

@section('title', 'Add GST rate')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Add GST rate</h1>
            <p class="sfp-page-subtitle">{{ $service->name }} &middot; current rate {{ $currentRate }}%</p>
        </div>
        <a href="{{ $tenantUrl->route('services.show', $service) }}" class="sfp-btn-outline">Back</a>
    </div>

    <div class="sfp-card" style="max-width:560px">
        <form action="{{ $tenantUrl->route('services.taxRates.store', $service) }}" method="POST">
            @csrf

            <div class="sfp-field">
                <label class="sfp-label" for="tax-rate">GST rate (%)</label>
                <input type="number" step="0.01" min="0" max="100" name="tax_rate" id="tax-rate" class="sfp-input" value="{{ old('tax_rate') }}" required>
                @error('tax_rate')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-field">
                <label class="sfp-label" for="effective-from">Applies to bills dated from</label>
                <input type="date" name="effective_from" id="effective-from" class="sfp-input" value="{{ old('effective_from', now()->toDateString()) }}" required>
                @error('effective_from')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <p style="font-size:12.5px;color:#66736F">Bills already issued keep the rate they were issued with.</p>

            <button type="submit" class="sfp-btn-primary">Save rate</button>
        </form>
    </div>
@endsection
