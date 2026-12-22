@extends('layouts.admin')

@section('title', 'Assign Membership')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Assign membership</h1>
            <p class="sfp-page-subtitle">Pick the client's plan. Add a payment method to bill the fee now.</p>
        </div>
    </div>

    <div class="sfp-card">
        <form action="{{ $tenantUrl->route('memberships.store') }}" method="POST">
            @csrf

            <div class="sfp-field">
                <label class="sfp-label">Client</label>
                <select name="client_id" class="sfp-select">
                    <option value="">Select client…</option>
                    @foreach ($clients as $client)
                        <option value="{{ $client->id }}" @selected(old('client_id', $selectedClientId) == $client->id)>{{ $client->name }} ({{ $client->phone }})</option>
                    @endforeach
                </select>
                @error('client_id')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-field">
                <label class="sfp-label">Plan</label>
                <select name="plan_id" class="sfp-select">
                    <option value="">Select plan…</option>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->id }}" @selected(old('plan_id') == $plan->id)>{{ $plan->name }} — ₹{{ number_format((float) $plan->fee, 2) }} / {{ $plan->duration_years }} yr</option>
                    @endforeach
                </select>
                @error('plan_id')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-field">
                <label class="sfp-label">Starts on (optional)</label>
                <input type="date" name="starts_on" class="sfp-input" value="{{ old('starts_on') }}">
                @error('starts_on')
                    <span class="sfp-invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="sfp-split-2">
                <div class="sfp-field">
                    <label class="sfp-label">Bill the fee now with</label>
                    <select name="payment_method" class="sfp-select">
                        <option value="">Do not bill</option>
                        @foreach (['cash' => 'Cash', 'card' => 'Card', 'upi' => 'UPI'] as $method => $label)
                            <option value="{{ $method }}" @selected(old('payment_method') === $method)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('payment_method')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="sfp-field">
                    <label class="sfp-label">Staff credited for the sale</label>
                    <select name="staff_profile_id" class="sfp-select">
                        <option value="">Select staff…</option>
                        @foreach ($staff->where('is_owner', false) as $member)
                            <option value="{{ $member->id }}" @selected(old('staff_profile_id') == $member->id)>{{ $member->name }}</option>
                        @endforeach
                        @if ($staff->where('is_owner', true)->isNotEmpty())
                            <optgroup label="Owner">
                                @foreach ($staff->where('is_owner', true) as $member)
                                    <option value="{{ $member->id }}" @selected(old('staff_profile_id') == $member->id)>{{ $member->name }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                    @error('staff_profile_id')
                        <span class="sfp-invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="sfp-form-actions">
                <button type="submit" class="sfp-btn-primary">Assign</button>
                <a href="{{ $tenantUrl->route('memberships.index') }}" class="sfp-btn-outline">Cancel</a>
            </div>
        </form>
    </div>
@endsection
