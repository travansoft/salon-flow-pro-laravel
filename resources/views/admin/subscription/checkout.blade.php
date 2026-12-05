@extends('layouts.admin')

@section('title', 'Complete payment')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Complete your payment</h1>
            <p class="sfp-page-subtitle">Order {{ $transaction->order_id }} &middot; &#8377;{{ number_format($transaction->amount, 2) }}</p>
        </div>
    </div>

    <form id="return-form" action="{{ $tenantUrl->route('subscription.transactions.refresh', ['transactionId' => $transaction->id]) }}" method="POST">
        @csrf
    </form>

    @include($session->view, $session->data)
@endsection
