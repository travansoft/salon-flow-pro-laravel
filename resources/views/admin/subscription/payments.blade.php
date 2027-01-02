@extends('layouts.admin')

@section('title', 'Payment history')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Payment history</h1>
            <p class="sfp-page-subtitle">Confirmed payments and the validity period each one covers.</p>
        </div>
        <a href="{{ $tenantUrl->route('subscription.show') }}" class="sfp-btn-outline"><i class="bi bi-arrow-left"></i> Back to subscription</a>
    </div>

    <div class="sfp-table-wrap">
        <div class="sfp-table-head-row" style="grid-template-columns:1fr 1fr 1fr 1.5fr 1.5fr">
            <span>Recorded</span>
            <span>Amount</span>
            <span>Method</span>
            <span>Reference</span>
            <span>Period</span>
        </div>
        @forelse($payments as $payment)
            <div class="sfp-table-row" style="grid-template-columns:1fr 1fr 1fr 1.5fr 1.5fr">
                <span style="font-size:13.5px">{{ $payment->created_at->format('d M Y') }}</span>
                <span style="font-size:13.5px">{{ Format::money($payment->amount) }}</span>
                <span style="font-size:13.5px">{{ Format::paymentMethod($payment->method) }}</span>
                <span class="sfp-mono" style="font-size:13px">{{ $payment->reference ?? '—' }}</span>
                <span style="font-size:13px">{{ $payment->period_start?->format('d M Y') }} to {{ $payment->period_end?->format('d M Y') }}</span>
            </div>
        @empty
            <div class="sfp-table-row" style="grid-template-columns:1fr">
                <span style="color:#94A19D;font-size:13.5px">No confirmed payments yet.</span>
            </div>
        @endforelse
    </div>
@endsection
