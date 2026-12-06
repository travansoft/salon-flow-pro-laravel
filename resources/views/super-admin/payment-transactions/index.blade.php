@extends('layouts.super-admin')

@section('title', 'Online payments')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Online payments</h1>
            <p class="sfp-page-subtitle">{{ $totals['success_count'] }} successful of {{ $totals['count'] }} attempts &middot; collected &#8377;{{ number_format($totals['success_amount'], 2) }} &middot; refunded &#8377;{{ number_format($totals['refunded_amount'], 2) }}</p>
        </div>
    </div>

    <form method="GET" action="{{ $superAdminUrl->route('superAdmin.paymentTransactions.index') }}" style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 16px; align-items: flex-end;">
        <div class="sfp-field" style="margin: 0;">
            <label class="sfp-label">Search</label>
            <input type="text" name="search" class="sfp-input" value="{{ $filters['search'] }}" placeholder="Order, txn id, salon">
        </div>
        <div class="sfp-field" style="margin: 0;">
            <label class="sfp-label">Status</label>
            <select name="status" class="sfp-select">
                <option value="">All</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="sfp-field" style="margin: 0;">
            <label class="sfp-label">Gateway</label>
            <select name="gateway" class="sfp-select">
                <option value="">All</option>
                @foreach($gateways as $driver)
                    <option value="{{ $driver->code() }}" @selected($filters['gateway'] === $driver->code())>{{ $driver->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="sfp-field" style="margin: 0;">
            <label class="sfp-label">From</label>
            <input type="date" name="from" class="sfp-input" value="{{ $filters['from'] }}">
        </div>
        <div class="sfp-field" style="margin: 0;">
            <label class="sfp-label">To</label>
            <input type="date" name="to" class="sfp-input" value="{{ $filters['to'] }}">
        </div>
        <button type="submit" class="sfp-btn-primary">Filter</button>
        <a href="{{ $superAdminUrl->route('superAdmin.paymentTransactions.index') }}" class="sfp-btn-outline">Reset</a>
    </form>

    <div class="sfp-table-wrap">
        <div class="sfp-table-head-row" style="grid-template-columns: 1.5fr 1.8fr 1fr 1fr 1fr 1.2fr 1.2fr;">
            <div>Date</div>
            <div>Salon / order</div>
            <div>Amount</div>
            <div>Gateway</div>
            <div>Mode</div>
            <div>Status</div>
            <div></div>
        </div>

        @forelse($transactions as $transaction)
            <div class="sfp-table-row" style="grid-template-columns: 1.5fr 1.8fr 1fr 1fr 1fr 1.2fr 1.2fr;">
                <div>{{ $transaction->created_at->format('d M Y, H:i') }}</div>
                <div>
                    {{ $transaction->tenant->name }}<br>
                    <small class="sfp-mono">{{ $transaction->order_id }}</small>
                </div>
                <div>
                    &#8377;{{ number_format($transaction->amount, 2) }}
                    @if((float) $transaction->refunded_amount > 0)
                        <br><small class="text-muted">Refunded &#8377;{{ number_format($transaction->refunded_amount, 2) }}</small>
                    @endif
                </div>
                <div>{{ ucfirst($transaction->gateway) }}</div>
                <div>{{ $transaction->payment_mode ?? '—' }}</div>
                <div><span class="sfp-pill {{ $transaction->status->pill() }}">{{ $transaction->status->label() }}</span></div>
                <div style="display: flex; gap: 8px;">
                    <a href="{{ $superAdminUrl->route('superAdmin.paymentTransactions.show', $transaction) }}" class="sfp-btn-outline">View</a>
                    @if(! $transaction->isSuccessful())
                        <form action="{{ $superAdminUrl->route('superAdmin.paymentTransactions.refresh', $transaction) }}" method="POST">
                            @csrf
                            <button type="submit" class="sfp-btn-outline" title="Re-check status with the gateway"><i class="bi bi-arrow-clockwise"></i></button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="sfp-table-row" style="grid-template-columns: 1fr;">
                <div style="color: #94A19D;">No online payments match these filters.</div>
            </div>
        @endforelse
    </div>

    <div style="margin-top: 16px;">{{ $transactions->links() }}</div>
@endsection
