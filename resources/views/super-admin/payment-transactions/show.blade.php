@extends('layouts.super-admin')

@section('title', 'Online payment')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Order {{ $transaction->order_id }}</h1>
            <p class="sfp-page-subtitle">{{ $transaction->tenant->name }}</p>
        </div>
        <div style="display: flex; gap: 8px;">
            <form action="{{ $superAdminUrl->route('superAdmin.paymentTransactions.refresh', $transaction) }}" method="POST">
                @csrf
                <button type="submit" class="sfp-btn-primary"><i class="bi bi-arrow-clockwise"></i> Refresh status</button>
            </form>
            <a href="{{ $superAdminUrl->route('superAdmin.paymentTransactions.index') }}" class="sfp-btn-outline">Back to list</a>
        </div>
    </div>

    <div class="sfp-card">
        <div class="sfp-card-title">Details</div>
        <p><strong>Status:</strong> <span class="sfp-pill {{ $transaction->status->pill() }}">{{ $transaction->status->label() }}</span></p>
        <p><strong>Salon:</strong> <a href="{{ $superAdminUrl->route('superAdmin.tenants.show', $transaction->tenant) }}">{{ $transaction->tenant->name }}</a></p>
        <p><strong>Plan:</strong> {{ $transaction->plan?->name ?? '—' }} ({{ $transaction->months }} {{ $transaction->months === 1 ? 'month' : 'months' }}, {{ $transaction->period }})</p>
        <p><strong>Amount:</strong> &#8377;{{ number_format($transaction->amount, 2) }} (GST &#8377;{{ number_format($transaction->gst_amount, 2) }})</p>
        <p><strong>Refunded:</strong> &#8377;{{ number_format($transaction->refunded_amount, 2) }}</p>
        <p><strong>Gateway:</strong> {{ ucfirst($transaction->gateway) }}</p>
        <p><strong>Gateway transaction id:</strong> <span class="sfp-mono">{{ $transaction->gateway_txn_id ?? '—' }}</span></p>
        <p><strong>Bank transaction id:</strong> <span class="sfp-mono">{{ $transaction->bank_txn_id ?? '—' }}</span></p>
        <p><strong>Payment mode:</strong> {{ $transaction->payment_mode ?? '—' }}</p>
        <p><strong>Gateway response:</strong> {{ $transaction->response_code ?? '—' }} {{ $transaction->response_message }}</p>
        <p><strong>Started:</strong> {{ $transaction->created_at->format('d M Y, H:i') }}</p>
        <p><strong>Paid:</strong> {{ $transaction->paid_at?->format('d M Y, H:i') ?? '—' }}</p>
        <p><strong>Last checked:</strong> {{ $transaction->last_checked_at?->format('d M Y, H:i') ?? 'Never' }}</p>
    </div>

    @if($transaction->isSuccessful())
        <div class="sfp-card">
            <div class="sfp-card-title">Refund</div>
            @if($transaction->refundable_amount > 0)
                <form action="{{ $superAdminUrl->route('superAdmin.paymentTransactions.refund', $transaction) }}" method="POST" style="max-width: 460px;">
                    @csrf
                    <div class="sfp-field">
                        <label class="sfp-label">Amount (max &#8377;{{ number_format($transaction->refundable_amount, 2) }}) *</label>
                        <input type="number" step="0.01" min="0.01" max="{{ $transaction->refundable_amount }}" name="amount" class="sfp-input" value="{{ old('amount', $transaction->refundable_amount) }}">
                        @error('amount')
                            <span class="sfp-invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="sfp-field">
                        <label class="sfp-label">Reason</label>
                        <input type="text" name="reason" maxlength="200" class="sfp-input" value="{{ old('reason') }}">
                        @error('reason')
                            <span class="sfp-invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                    <button type="submit" class="sfp-btn-outline" onclick="return confirm('Send this refund to the gateway?')">Refund</button>
                    <p style="margin: 10px 0 0; color: #66736F; font-size: 13px;">A refund returns money to the customer. It does not change the salon's validity; adjust that on the salon page if needed.</p>
                </form>
            @else
                <p style="color: #66736F;">This payment has been fully refunded.</p>
            @endif
        </div>
    @endif

    @if($transaction->refunds->isNotEmpty())
        <h2 class="sfp-card-title" style="margin-top: 24px;">Refunds</h2>
        <div class="sfp-table-wrap">
            <div class="sfp-table-head-row" style="grid-template-columns: 1.5fr 1.5fr 1fr 1fr 2fr;">
                <div>Requested</div>
                <div>Reference</div>
                <div>Amount</div>
                <div>Status</div>
                <div>Reason / response</div>
            </div>
            @foreach($transaction->refunds as $refund)
                <div class="sfp-table-row" style="grid-template-columns: 1.5fr 1.5fr 1fr 1fr 2fr;">
                    <div>{{ $refund->created_at->format('d M Y, H:i') }}</div>
                    <div class="sfp-mono" style="font-size: 12.5px;">{{ $refund->ref_id }}</div>
                    <div>&#8377;{{ number_format($refund->amount, 2) }}</div>
                    <div><span class="sfp-pill {{ $refund->status->pill() }}">{{ $refund->status->label() }}</span></div>
                    <div style="font-size: 13px;">{{ $refund->reason }}{{ $refund->response_message ? ' — '.$refund->response_message : '' }}</div>
                </div>
            @endforeach
        </div>
    @endif

    @if($transaction->raw_response)
        <div class="sfp-card" style="margin-top: 24px;">
            <div class="sfp-card-title">Last gateway response</div>
            <pre class="sfp-mono" style="white-space: pre-wrap; font-size: 12.5px; margin: 0;">{{ json_encode($transaction->raw_response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
        </div>
    @endif
@endsection
