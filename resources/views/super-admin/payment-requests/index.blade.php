@extends('layouts.super-admin')

@section('title', 'Payment requests')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Payment requests</h1>
            <p class="sfp-page-subtitle">{{ $pendingCount }} pending review.</p>
        </div>
    </div>

    <div style="display: flex; gap: 12px; margin-bottom: 16px;">
        @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
            <a href="{{ $superAdminUrl->route('superAdmin.paymentRequests.index') }}?status={{ $key }}" class="{{ $status === $key ? 'sfp-btn-pill-dark' : 'sfp-btn-outline' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="sfp-table-wrap">
        <div class="sfp-table-head-row" style="grid-template-columns: 2fr 1fr 1fr 1fr 1.5fr 1fr;">
            <div>Tenant</div>
            <div>Amount</div>
            <div>Mode</div>
            <div>Months</div>
            <div>Submitted</div>
            <div></div>
        </div>

        @forelse ($paymentRequests as $paymentRequest)
            <div class="sfp-table-row" style="grid-template-columns: 2fr 1fr 1fr 1fr 1.5fr 1fr;">
                <div>{{ $paymentRequest->tenant->name }}</div>
                <div>&#8377;{{ $paymentRequest->amount }}</div>
                <div>{{ strtoupper($paymentRequest->mode) }}</div>
                <div>{{ $paymentRequest->months }}{{ $paymentRequest->months === 12 ? ' (yearly)' : '' }}</div>
                <div>{{ $paymentRequest->created_at->format('d M Y, H:i') }}</div>
                <div>
                    <a href="{{ $superAdminUrl->route('superAdmin.paymentRequests.show', $paymentRequest) }}" class="sfp-btn-outline">Review</a>
                </div>
            </div>
        @empty
            <div class="sfp-table-row" style="grid-template-columns: 1fr;">
                <div style="color: #94A19D;">No payment requests.</div>
            </div>
        @endforelse
    </div>

    <div style="margin-top: 16px;">
        {{ $paymentRequests->links() }}
    </div>
@endsection
