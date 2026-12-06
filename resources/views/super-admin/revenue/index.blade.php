@extends('layouts.super-admin')

@section('title', 'Revenue')

@section('content')
    <div class="sfp-page-header">
        <div>
            <h1 class="sfp-page-title">Revenue &mdash; {{ $month->format('F Y') }}</h1>
            <p class="sfp-page-subtitle">&#8377;{{ number_format($total, 2) }} collected from subscription payments.</p>
        </div>
        <div class="sfp-period-tabs">
            <a href="{{ $superAdminUrl->route('superAdmin.revenue.index', ['month' => $previousMonth]) }}" class="sfp-period-tab">&larr; Previous</a>
            @if ($nextMonth)
                <a href="{{ $superAdminUrl->route('superAdmin.revenue.index', ['month' => $nextMonth]) }}" class="sfp-period-tab">Next &rarr;</a>
            @endif
            <a href="{{ $superAdminUrl->route('superAdmin.dashboard') }}" class="sfp-period-tab">Dashboard</a>
        </div>
    </div>

    <div class="sfp-grid-auto">
        <div class="sfp-card">
            <div class="sfp-card-title">By plan</div>
            @forelse ($byPlan as $row)
                <a class="sfp-list-row" href="{{ $superAdminUrl->route('superAdmin.revenue.index', ['month' => $month->format('Y-m'), 'plan' => $row['plan_id']]) }}">
                    <span>{{ $row['name'] }} <span class="sfp-list-sub">{{ $row['payments'] }} {{ Str::plural('payment', $row['payments']) }}</span></span>
                    <span class="sfp-mono">&#8377;{{ number_format($row['amount'], 2) }}</span>
                </a>
            @empty
                <p class="sfp-empty-note">No payments this month.</p>
            @endforelse
        </div>

        <div class="sfp-card">
            <div class="sfp-card-title">By method</div>
            @forelse ($byMethod as $methodName => $row)
                <a class="sfp-list-row" href="{{ $superAdminUrl->route('superAdmin.revenue.index', ['month' => $month->format('Y-m'), 'method' => $methodName]) }}">
                    <span style="text-transform: capitalize;">{{ $methodName }} <span class="sfp-list-sub">{{ $row['payments'] }}</span></span>
                    <span class="sfp-mono">&#8377;{{ number_format($row['amount'], 2) }}</span>
                </a>
            @empty
                <p class="sfp-empty-note">No payments this month.</p>
            @endforelse
        </div>
    </div>

    @if ($planId || $method)
        <div style="margin-bottom: 12px; font-size: 13px; color: #66736F;">
            Showing filtered payments.
            <a href="{{ $superAdminUrl->route('superAdmin.revenue.index', ['month' => $month->format('Y-m')]) }}" class="sfp-action-link">Clear filter</a>
        </div>
    @endif

    <div class="sfp-table-wrap">
        <div class="sfp-table-head-row" style="grid-template-columns: 1.2fr 2fr 1.2fr 1fr 1.2fr 1.4fr;">
            <div>Date</div>
            <div>Tenant</div>
            <div>Plan</div>
            <div>Method</div>
            <div>Amount</div>
            <div>Period covered</div>
        </div>

        @forelse ($payments as $payment)
            <div class="sfp-table-row" style="grid-template-columns: 1.2fr 2fr 1.2fr 1fr 1.2fr 1.4fr;">
                <div>{{ $payment->created_at->format('d M Y') }}</div>
                <div>
                    @if ($payment->tenant)
                        <a href="{{ $superAdminUrl->route('superAdmin.tenants.show', $payment->tenant) }}">{{ $payment->tenant->name }}</a>
                    @else
                        &mdash;
                    @endif
                </div>
                <div>{{ $payment->plan?->name ?? '—' }}</div>
                <div style="text-transform: capitalize;">{{ $payment->method }}</div>
                <div class="sfp-mono">&#8377;{{ number_format((float) $payment->amount, 2) }}</div>
                <div class="sfp-list-sub">{{ $payment->period_start->format('d M') }} &ndash; {{ $payment->period_end->format('d M Y') }}</div>
            </div>
        @empty
            <div class="sfp-table-row"><p class="sfp-empty-note">No payments match.</p></div>
        @endforelse
    </div>

    <div style="margin-top: 16px;">{{ $payments->links() }}</div>
@endsection
