@extends('layouts.admin')

@section('title', 'Online transactions')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Online transactions</h1>
            <p class="sfp-page-subtitle">Every online payment attempt made for your salon, with its current status.</p>
        </div>
        <a href="{{ $tenantUrl->route('subscription.show') }}" class="sfp-btn-outline"><i class="bi bi-arrow-left"></i> Back to subscription</a>
    </div>

    <div class="sfp-table-wrap">
        <div class="sfp-table-head-row" style="grid-template-columns:1.2fr 1.6fr 1fr 1fr 1fr 1.2fr">
            <span>Date</span>
            <span>Order</span>
            <span>Amount</span>
            <span>Mode</span>
            <span>Status</span>
            <span></span>
        </div>
        @forelse($transactions as $transaction)
            <div class="sfp-table-row" style="grid-template-columns:1.2fr 1.6fr 1fr 1fr 1fr 1.2fr">
                <span style="font-size:13.5px">{{ $transaction->created_at->format(Format::DateTimeFormat) }}</span>
                <span class="sfp-mono" style="font-size:12.5px">{{ $transaction->order_id }}</span>
                <span style="font-size:13.5px">{{ Format::money($transaction->amount) }}<br><small class="text-muted">{{ $transaction->plan?->name }} / {{ $transaction->months }} {{ $transaction->months === 1 ? 'month' : 'months' }}</small></span>
                <span style="font-size:13.5px">{{ $transaction->payment_mode ?? '—' }}</span>
                <span>
                    <span class="sfp-pill {{ $transaction->status->pill() }}">{{ $transaction->status->label() }}</span>
                    @if((float) $transaction->refunded_amount > 0)
                        <br><small class="text-muted">Refunded {{ Format::money($transaction->refunded_amount) }}</small>
                    @endif
                </span>
                <span>
                    @can('subscription.manage')
                        @if(! $transaction->isSuccessful())
                            <form action="{{ $tenantUrl->route('subscription.transactions.refresh', ['transactionId' => $transaction->id]) }}" method="POST">
                                @csrf
                                <input type="hidden" name="from" value="transactions">
                                <button type="submit" class="sfp-btn-outline">Check status</button>
                            </form>
                        @endif
                    @endcan
                </span>
            </div>
        @empty
            <div class="sfp-table-row" style="grid-template-columns:1fr">
                <span style="color:#94A19D;font-size:13.5px">No online payments yet.</span>
            </div>
        @endforelse
    </div>
@endsection
