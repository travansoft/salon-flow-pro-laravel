@extends('layouts.super-admin')

@section('title', 'Payment request')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Payment request #{{ $paymentRequest->id }}</h1>
            <p class="sfp-page-subtitle">{{ $paymentRequest->tenant->name }}</p>
        </div>
        <div>
            <a href="{{ $superAdminUrl->route('superAdmin.paymentRequests.index') }}" class="sfp-btn-outline">Back to queue</a>
        </div>
    </div>

    <div class="sfp-card">
        <div class="sfp-card-title">Details</div>
        <p><strong>Status:</strong> {{ ucfirst($paymentRequest->status) }}</p>
        <p><strong>Tenant:</strong>
            <a href="{{ $superAdminUrl->route('superAdmin.tenants.show', $paymentRequest->tenant) }}">{{ $paymentRequest->tenant->name }}</a>
        </p>
        <p><strong>Plan:</strong> {{ $paymentRequest->plan?->name ?? '—' }}</p>
        <p><strong>Amount:</strong> &#8377;{{ $paymentRequest->amount }}</p>
        <p><strong>Period:</strong> {{ $paymentRequest->months }} {{ $paymentRequest->months === 1 ? 'month' : 'months' }}{{ $paymentRequest->months === 12 ? ' / yearly' : '' }}</p>
        <p><strong>Mode:</strong> {{ strtoupper($paymentRequest->mode) }}</p>
        <p><strong>UTR / reference:</strong> {{ $paymentRequest->utr }}</p>
        <p><strong>Paid on:</strong> {{ $paymentRequest->paid_on->format('d M Y') }}</p>
        <p><strong>Receipt:</strong>
            @if ($hasReceipt)
                <a href="{{ $superAdminUrl->route('superAdmin.paymentRequests.receipt', $paymentRequest) }}" target="_blank" rel="noopener">View receipt</a>
            @else
                None uploaded
            @endif
        </p>
        @if ($paymentRequest->status === 'rejected')
            <p><strong>Reject reason:</strong> {{ $paymentRequest->reject_reason }}</p>
        @endif
    </div>

    @if ($paymentRequest->status === 'pending')
        <div class="sfp-card">
            <div class="sfp-card-title">Review</div>
            <div style="display: flex; gap: 24px; align-items: flex-start; flex-wrap: wrap;">
                <form action="{{ $superAdminUrl->route('superAdmin.paymentRequests.approve', $paymentRequest) }}" method="POST">
                    @csrf
                    <button type="submit" class="sfp-btn-primary">Approve and extend validity</button>
                </form>

                <form action="{{ $superAdminUrl->route('superAdmin.paymentRequests.reject', $paymentRequest) }}" method="POST" style="flex: 1; min-width: 280px;">
                    @csrf
                    <div class="sfp-field">
                        <label class="sfp-label">Reject reason *</label>
                        <input type="text" name="reason" class="sfp-input" value="{{ old('reason') }}">
                        @error('reason')
                            <span class="sfp-invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                    <button type="submit" class="sfp-btn-outline">Reject</button>
                </form>
            </div>
        </div>
    @endif
@endsection
