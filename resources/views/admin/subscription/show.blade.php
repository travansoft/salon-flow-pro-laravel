@extends('layouts.admin')

@section('title', 'Subscription')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Subscription</h1>
            <p class="sfp-page-subtitle">Your plan, validity and payments. Choose a plan and pay online to renew instantly.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a href="{{ $tenantUrl->route('subscription.transactions.index') }}" class="sfp-btn-outline"><i class="bi bi-credit-card"></i> Online transactions</a>
            <a href="{{ $tenantUrl->route('subscription.payments.index') }}" class="sfp-btn-outline"><i class="bi bi-receipt"></i> Payment history</a>
        </div>
    </div>

    @if($unconfirmed)
        <div class="sfp-alert-success" style="background:#FFF6E0;color:#7A5200">We could not confirm your payment yet. It will be updated shortly; check the <a href="{{ $tenantUrl->route('subscription.transactions.index') }}">Online transactions</a> page in a moment.</div>
    @endif

    @if($returned_transaction)
        @if($returned_transaction->status === \App\Enums\GatewayTransactionStatus::Success)
            <div class="sfp-alert-success">Payment of &#8377;{{ number_format($returned_transaction->amount, 2) }} received. Your validity has been extended. Order {{ $returned_transaction->order_id }}.</div>
        @elseif($returned_transaction->status === \App\Enums\GatewayTransactionStatus::Failed)
            <div class="sfp-alert-error">Payment failed{{ $returned_transaction->response_message ? ': '.$returned_transaction->response_message : '' }}. Nothing was charged to you for order {{ $returned_transaction->order_id }}; please try again.</div>
        @else
            <div class="sfp-alert-success" style="background:#FFF6E0;color:#7A5200">Your payment (order {{ $returned_transaction->order_id }}) is still being confirmed. Check its status on the <a href="{{ $tenantUrl->route('subscription.transactions.index') }}">Online transactions</a> page in a moment.</div>
        @endif
    @endif

    <div class="sub-stats">
        <div class="sub-stat">
            <div class="sub-stat-label">Current plan</div>
            <div class="sub-stat-value">{{ $summary['plan']['name'] ?? 'No plan' }}</div>
        </div>
        <div class="sub-stat">
            <div class="sub-stat-label">Status</div>
            <div class="sub-stat-value">
                @if($summary['locked'])
                    <span class="sfp-pill sfp-pill-red">Expired</span>
                @else
                    <span class="sfp-pill sfp-pill-green">{{ $tenant->subscription_status->label() }}</span>
                @endif
            </div>
        </div>
        <div class="sub-stat">
            <div class="sub-stat-label">Valid until</div>
            <div class="sub-stat-value">{{ $valid_until ? $valid_until->format('d M Y') : 'No expiry' }}</div>
        </div>
        <div class="sub-stat">
            <div class="sub-stat-label">Days left</div>
            <div class="sub-stat-value">
                @if($summary['days_left'] !== null && ! $summary['locked'])
                    {{ $summary['days_left'] }} {{ $summary['days_left'] === 1 ? 'day' : 'days' }}
                @else
                    &mdash;
                @endif
            </div>
        </div>
    </div>

    <div class="sfp-card">
        <h2 class="sfp-card-title">{{ $summary['locked'] ? 'Renew your subscription' : 'Renew or change your plan' }}</h2>
        <p style="color:#66736F;margin:0 0 14px">
            @if($summary['locked'])
                Your subscription has expired. Renew to make changes again; your data is still available to view.
            @elseif($tenant->subscription_status === \App\Enums\SubscriptionStatus::Trialing)
                You are on a free trial. Buy a plan to keep using the salon after it ends.
            @else
                Renew before it expires to keep your salon running, or switch to a different plan.
            @endif
        </p>
        @can('subscription.manage')
            <a href="{{ $tenantUrl->route('subscription.plans') }}" class="sfp-btn-primary">
                <i class="bi bi-arrow-repeat"></i>
                {{ $summary['locked'] || $tenant->subscription_status === \App\Enums\SubscriptionStatus::Active ? 'Renew subscription' : 'Buy subscription' }}
            </a>
        @endcan
    </div>
@endsection
